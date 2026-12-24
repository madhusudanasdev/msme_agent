<?php

namespace App\Services;

use App\Models\BusinessProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SchemeIndex
{
    public const SECTIONS = ['Benefits' => 'benefits', 'Eligibility' => 'eligibility', 'How to apply' => 'apply'];

    public static function metadataRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'jurisdiction' => ['required', Rule::in(['central', 'state'])],
            'state' => ['nullable', 'required_if:jurisdiction,state', 'prohibited_if:jurisdiction,central', Rule::in(BusinessProfile::STATES)],
            'source_url' => ['required', 'string', 'max:1000', 'url:https', 'regex:~\Ahttps://(?:[a-z0-9-]+\.)+(?:gov|nic)\.in(?:/[^\s\\\\]*)?\z~i'],
            'last_reviewed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today('Asia/Kolkata')->toDateString()],
        ];
    }

    public function publish(
        array $metadata,
        string $text,
        array $pageNumbers = [],
        array $extractedPages = [],
        ?string $expectedHash = null,
    ): bool {
        $document = Validator::make($metadata, self::metadataRules() + [
            'slug' => ['required', 'string', 'max:80', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
            'source_status' => ['required', Rule::in(['active', 'inactive', 'fixture'])],
            'valid_through' => ['nullable', 'date_format:Y-m-d'],
            'revision' => ['required', 'string', 'max:64'],
            'sectors' => ['sometimes', 'array', 'list', 'min:1'],
            'sectors.*' => ['required', 'distinct', Rule::in(BusinessProfile::SECTORS)],
            'requires_udyam' => ['sometimes', 'boolean'],
        ])->validate();

        $headings = implode('|', array_keys(self::SECTIONS));
        $sections = preg_split('/^## ('.$headings.')[ \t]*\r?$/m', trim($text), -1, PREG_SPLIT_DELIM_CAPTURE);
        $passages = [];
        if (trim(array_shift($sections)) !== '') {
            throw ValidationException::withMessages(['reviewed_text' => 'Put a heading on the first line, for example “## Benefits”. Start the section text on the next line.']);
        }
        foreach (array_chunk($sections, 2) as [$heading, $body]) {
            $body = trim(str_replace("\r\n", "\n", $body));
            $error = match (true) {
                isset($passages[$heading]) => "Combine the two “## $heading” sections under one heading.",
                $body === '' => "Add text on the line below “## $heading”.",
                preg_match('/^## /m', $body) === 1 => "Check the heading inside “$heading”. Use only “## Benefits”, “## Eligibility” or “## How to apply”.",
                mb_strlen($body) > 2000 => "Shorten “$heading” to 2,000 characters or fewer. It currently has ".number_format(mb_strlen($body)).' characters.',
                default => null,
            };
            if ($error !== null) {
                throw ValidationException::withMessages(['reviewed_text' => $error]);
            }
            $section = self::SECTIONS[$heading];
            $passages[$heading] = [
                'stable_id' => $document['slug'].'.'.$section,
                'heading' => $heading,
                'text' => $body,
            ];
            $page = $pageNumbers[$section] ?? $this->inferPage($body, $extractedPages);
            if ($page !== null) {
                $passages[$heading]['page_number'] = (int) $page;
            }
        }
        if ($passages === [] || ($document['source_status'] === 'active' && ! isset($passages['Benefits']))) {
            throw ValidationException::withMessages(['reviewed_text' => 'Add “## Benefits” on its own line and describe the scheme benefits below it.']);
        }

        $document += ['state' => null, 'valid_through' => null, 'sectors' => null, 'requires_udyam' => false];
        $document['sectors'] = $document['sectors'] === null ? null : json_encode($document['sectors'], JSON_THROW_ON_ERROR);
        ksort($document);
        ksort($passages);
        $document['content_hash'] = hash('sha256', json_encode([$document, $passages], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($document, $passages, $expectedHash) {
            $documents = DB::table('scheme_documents');
            // The unique slug serializes concurrent imports of the same document, including first imports.
            $inserted = $documents->insertOrIgnore($document + ['created_at' => now(), 'updated_at' => now()]);
            $row = $documents->where('slug', $document['slug'])->lockForUpdate()->first();
            if ($expectedHash !== null && ($inserted || $row->content_hash !== $expectedHash)) {
                throw ValidationException::withMessages([
                    'reviewed_text' => 'The indexed document changed after this draft was uploaded. Upload a new revision using the current indexed document.',
                ]);
            }
            if (! $inserted && $row->content_hash === $document['content_hash']) {
                return false;
            }

            if (! $inserted) {
                DB::table('scheme_documents')->where('id', $row->id)->update($document + ['updated_at' => now()]);
            }
            DB::table('scheme_passages')->where('scheme_document_id', $row->id)->delete();
            DB::table('scheme_passages')->insert(array_map(
                fn (array $passage) => $passage + ['scheme_document_id' => $row->id, 'page_number' => null],
                array_values($passages),
            ));

            return true;
        }, 3);
    }

    private function inferPage(string $passage, array $pages): ?int
    {
        $normalize = fn (string $text): string => trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        $passage = $normalize($passage);
        $matches = [];

        foreach ($pages as $index => $text) {
            if (str_contains($normalize($text), $passage)) {
                $matches[] = $index + 1;
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }
}
