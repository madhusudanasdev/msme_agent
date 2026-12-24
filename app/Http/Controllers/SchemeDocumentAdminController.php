<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use App\Models\SchemePdfDraft;
use App\Services\SchemeIndex;
use App\Services\SchemePdfText;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SchemeDocumentAdminController extends Controller
{
    public function index(): View
    {
        return $this->screen();
    }

    public function preview(SchemePdfDraft $draft): View
    {
        return $this->screen($draft);
    }

    private function pdfLimitKb(): int
    {
        return min(config('schemes.pdf_max_kb'), intdiv(UploadedFile::getMaxFilesize(), 1024));
    }

    private function screen(?SchemePdfDraft $draft = null): View
    {
        return view('admin.scheme-documents', [
            'pdfLimitKb' => $this->pdfLimitKb(),
            'states' => BusinessProfile::STATES,
            'sections' => SchemeIndex::SECTIONS,
            'draft' => $draft,
            'documents' => DB::table('scheme_documents')->orderBy('name')->get(),
            'uploads' => SchemePdfDraft::query()->latest('id')->paginate(20),
        ]);
    }

    public function upload(Request $request, SchemePdfText $extractor): RedirectResponse
    {
        $data = $request->validate(SchemeIndex::metadataRules() + [
            'pdf' => ['bail', 'required', 'file', 'mimetypes:application/pdf', 'extensions:pdf', 'max:'.$this->pdfLimitKb()],
            'replacement_id' => ['nullable', 'integer', Rule::exists('scheme_documents', 'id')->whereNot('source_status', 'fixture')],
        ], [
            'pdf.max' => 'Choose a PDF of '.number_format($this->pdfLimitKb()).' KB or less.',
            'pdf.uploaded' => 'Upload failed. Choose a PDF of '.number_format($this->pdfLimitKb()).' KB or less and try again.',
        ]);
        $replacement = isset($data['replacement_id'])
            ? DB::table('scheme_documents')->where('id', $data['replacement_id'])->first()
            : null;
        if (isset($data['replacement_id']) && ($replacement === null || $replacement->source_status === 'fixture')) {
            throw ValidationException::withMessages(['replacement_id' => 'Choose an indexed document available for revision.']);
        }

        $disk = Storage::disk('local');
        $path = $data['pdf']->storeAs('scheme-pdfs', Str::uuid().'.pdf', ['disk' => 'local', 'visibility' => 'private']);
        if ($path === false) {
            throw ValidationException::withMessages(['pdf' => 'The original PDF could not be stored. Try uploading again.']);
        }

        try {
            $extraction = $extractor->extract($disk->path($path));
            $metadata = array_intersect_key($data, SchemeIndex::metadataRules()) + ['state' => null];
            $metadata['slug'] = $replacement->slug ?? 'pdf-'.Str::uuid();
            if ($replacement !== null) {
                $metadata['valid_through'] = $replacement->valid_through;
                $metadata['requires_udyam'] = (bool) $replacement->requires_udyam;
                if ($replacement->sectors !== null) {
                    $metadata['sectors'] = json_decode($replacement->sectors, true, flags: JSON_THROW_ON_ERROR);
                }
            }
            $text = implode("\n\n", $extraction['pages']);
            $text = preg_replace_callback(
                '/^(?:##[ \t]+)?(Benefits|Eligibility|How to apply)[ \t]*:?[ \t]*$/mi',
                fn (array $match) => '## '.ucfirst(strtolower($match[1])),
                $text,
            );

            $draft = new SchemePdfDraft;
            $draft->forceFill([
                'scheme_document_id' => $replacement->id ?? null,
                'base_hash' => $replacement->content_hash ?? null,
                'metadata' => $metadata,
                'pdf_path' => $path,
                'extraction_status' => $extraction['status'],
                'extracted_pages' => $extraction['pages'],
                'reviewed_text' => mb_substr(trim($text), 0, 12000),
                'page_numbers' => [],
            ])->save();
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        return redirect()->route('admin.scheme-documents.preview', $draft);
    }

    public function download(SchemePdfDraft $draft): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($draft->pdf_path), 404);

        return $disk->download($draft->pdf_path, 'scheme-document.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, SchemePdfDraft $draft): RedirectResponse
    {
        return $this->review($request, $draft);
    }

    public function publish(Request $request, SchemePdfDraft $draft, SchemeIndex $index): RedirectResponse
    {
        try {
            return $this->review($request, $draft, $index);
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('admin.scheme-documents.preview', $draft)
                ->withInput()->withErrors(['reviewed_text' => 'Publishing failed. The searchable index was preserved. Try again.']);
        }
    }

    private function review(Request $request, SchemePdfDraft $draft, ?SchemeIndex $index = null): RedirectResponse
    {
        $pageLimit = count($draft->extracted_pages) ?: 1000000;
        $data = $request->validate(SchemeIndex::metadataRules() + [
            'edit_version' => ['required', 'integer', 'min:0'],
            'reviewed_text' => [$index === null ? 'nullable' : 'required', 'string', 'max:12000'],
            'page_numbers' => ['sometimes', 'array:benefits,eligibility,apply'],
            'page_numbers.*' => ['nullable', 'integer', 'min:1', 'max:'.$pageLimit],
        ]);
        $metadata = array_intersect_key($data, SchemeIndex::metadataRules()) + ['state' => null];

        DB::transaction(function () use ($draft, $data, $metadata, $index) {
            $locked = SchemePdfDraft::query()->lockForUpdate()->findOrFail($draft->id);
            abort_if($locked->published_at !== null, 409, 'This PDF revision is already published.');
            if ((int) $data['edit_version'] !== (int) $locked->edit_version) {
                throw ValidationException::withMessages(['reviewed_text' => 'This draft changed. Reload it and review the latest version before saving.']);
            }

            $locked->metadata = $metadata + $locked->metadata;
            $locked->reviewed_text = $data['reviewed_text'] ?? '';
            $locked->page_numbers = $data['page_numbers'] ?? [];
            $locked->edit_version++;

            if ($index !== null) {
                $revision = 'pdf-'.$locked->id;
                $index->publish(
                    $locked->metadata + ['source_status' => 'active', 'revision' => $revision],
                    $locked->reviewed_text,
                    $locked->page_numbers,
                    $locked->extracted_pages,
                    $locked->base_hash,
                );
                $locked->scheme_document_id = DB::table('scheme_documents')->where('slug', $locked->metadata['slug'])->value('id');
                $locked->published_revision = $revision;
                $locked->published_at = now();
            }
            $locked->save();
        }, 3);

        return redirect()->route('admin.scheme-documents.preview', $draft)
            ->with('status', $index === null ? 'Draft saved.' : 'PDF revision published.');
    }
}
