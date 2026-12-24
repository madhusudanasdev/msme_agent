<?php

namespace Tests\Feature;

use App\Models\SchemePdfDraft;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SchemePdfAdminTest extends TestCase
{
    use DatabaseTruncation;

    private const PAGE = '/admin/scheme-documents';

    protected function setUp(): void
    {
        parent::setUp();
        $this->beforeApplicationDestroyed(fn () => $this->truncateTablesForAllConnections());
        Storage::fake('local');
        config(['services.groq.key' => 'fake-key']);
        Http::preventStrayRequests();
    }

    public function test_guest_and_regular_users_cannot_manage_pdf_drafts(): void
    {
        Process::fake();
        $this->get(self::PAGE)->assertRedirect('/login');
        $this->post('/register', [
            'name' => 'Regular',
            'email' => 'regular@example.test',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
            'is_scheme_admin' => 1,
        ])->assertRedirect('/profile');
        $regular = User::where('email', 'regular@example.test')->firstOrFail();
        $this->assertFalse((bool) $regular->is_scheme_admin);
        $this->get(self::PAGE)->assertForbidden();
        $this->post(self::PAGE, $this->metadata('Forbidden') + ['pdf' => $this->pdf()])->assertForbidden();

        $draft = $this->actingAs($this->admin())->upload('Authorized');
        $this->actingAs($regular);
        $this->get($this->draftUrl($draft))->assertForbidden();
        $this->get($this->draftUrl($draft).'/pdf')->assertForbidden();
        $this->put($this->draftUrl($draft))->assertForbidden();
        $this->put($this->draftUrl($draft).'/publish')->assertForbidden();
        $this->assertDatabaseCount('scheme_documents', 0);
    }

    public function test_upload_validates_type_size_and_state(): void
    {
        Process::fake();
        $this->actingAs($this->admin());
        $this->get(self::PAGE)->assertOk()->assertSee('Upload scheme document')->assertSee('Andaman and Nicobar Islands');

        $this->from(self::PAGE)->post(self::PAGE, array_replace($this->metadata('Missing state', 'West Bengal'), [
            'state' => '',
            'pdf' => UploadedFile::fake()->create('file.txt', 1, 'text/plain'),
        ]))->assertSessionHasErrors(['state', 'pdf']);

        config(['schemes.pdf_max_kb' => 1]);
        $this->get(self::PAGE)->assertSee('data-max-bytes="1024"', false)->assertSee('Maximum 1 KB');
        $this->post(self::PAGE, $this->metadata('Oversize') + [
            'pdf' => $this->pdf()->size(2),
        ])->assertSessionHasErrors('pdf');
        $this->assertDatabaseCount('scheme_pdf_drafts', 0);
        Process::assertNothingRan();
    }

    public function test_real_text_pdf_is_private_and_searchable_only_after_review_and_publish(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $draft = $this->upload('Central PDF');
        $url = $this->draftUrl($draft);
        Storage::disk('local')->assertExists($draft->pdf_path);
        $this->assertMatchesRegularExpression('~^scheme-pdfs/[a-f0-9-]+\.pdf$~', $draft->pdf_path);
        $this->assertSame('private', Storage::disk('local')->getVisibility($draft->pdf_path));
        $this->get($url.'/pdf')->assertDownload('scheme-document.pdf');
        $this->get($url)->assertOk()->assertSee('Page 2')->assertSee('Manufacturing MSMEs need Udyam verification.');

        $review = $this->review($draft, "## Benefits\nManufacturing MSMEs can receive a toolkit grant.\n\n## Eligibility\nManufacturing MSMEs need Udyam verification.\n\n## How to apply\nAsk the district office about the application window.");
        $review['page_numbers'] = ['benefits' => 1];
        $this->put($url, $review)->assertRedirect($url);
        $this->assertSame($review['reviewed_text'], $draft->fresh()->reviewed_text);

        $owner = $this->owner('wb-owner', 'West Bengal');
        $this->actingAs($owner)->post('/schemes/search')->assertOk()
            ->assertSee('no supported matches')->assertSee('no reviewed state scheme documents for West Bengal');
        $this->assertDatabaseCount('scheme_passages', 0);

        $review['edit_version'] = 1;
        $this->actingAs($admin)->put($url.'/publish', $review)->assertRedirect($url)->assertSessionHas('status', 'PDF revision published.');
        $this->get($url)->assertOk()->assertSee('Published revision');
        $this->assertDatabaseHas('scheme_passages', ['stable_id' => $draft->metadata['slug'].'.benefits', 'page_number' => 1]);
        $this->assertDatabaseHas('scheme_passages', ['stable_id' => $draft->metadata['slug'].'.eligibility', 'page_number' => 2]);
        $this->assertDatabaseHas('scheme_passages', ['stable_id' => $draft->metadata['slug'].'.apply', 'page_number' => null]);
        $this->fakeGroundedMatches();
        $this->actingAs($owner)->post('/schemes/search')->assertOk()
            ->assertSee('toolkit grant')->assertSee('Official source, page 1')->assertSee('Official source, page 2')
            ->assertSee('https://example.gov.in/official.pdf#page=1')->assertSee('https://example.gov.in/official.pdf#page=2');
    }

    public function test_scanned_pdf_and_process_failure_allow_manual_text(): void
    {
        $this->actingAs($this->admin());
        $scan = $this->upload('Scanned PDF', pdf: $this->pdf(imageOnly: true));
        $this->get($this->draftUrl($scan))->assertOk()->assertSee('no selectable text');
        $this->assertSame('no_text', $scan->extraction_status);

        Process::fake(fn () => Process::result(exitCode: 1));
        $failed = $this->upload('Failed PDF');
        $this->get($this->draftUrl($failed))->assertOk()->assertSee('PDF text extraction failed');
        Process::assertRan(fn ($process) => is_array($process->command)
            && $process->command[0] === config('schemes.pdftotext') && $process->timeout === 15);
        foreach ([$scan, $failed] as $draft) {
            $this->put($this->draftUrl($draft).'/publish', $this->review($draft, "## Benefits\nMSMEs can apply for a toolkit grant."))
                ->assertRedirect($this->draftUrl($draft))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('scheme_passages', ['stable_id' => $draft->metadata['slug'].'.benefits', 'page_number' => null]);
        }
    }

    public function test_state_filtering_and_revision_cache_invalidation(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $central = $this->upload('Central scheme');
        $state = $this->upload('West Bengal scheme', 'West Bengal');
        foreach ([$central, $state] as $draft) {
            $this->put($this->draftUrl($draft).'/publish', $this->review($draft))->assertSessionHasNoErrors();
        }
        $this->fakeGroundedMatches();
        $wb = $this->owner('west-bengal', 'West Bengal');
        $up = $this->owner('uttar-pradesh', 'Uttar Pradesh');
        $this->actingAs($wb)->post('/schemes/search')->assertOk()->assertSee('Central scheme')
            ->assertSee('West Bengal scheme')->assertDontSee('no reviewed state scheme documents');
        $this->actingAs($up)->post('/schemes/search')->assertOk()->assertSee('Central scheme')
            ->assertDontSee('West Bengal scheme')->assertSee('no reviewed state scheme documents for Uttar Pradesh');
        $this->post('/schemes/search')->assertOk();
        Http::assertSentCount(2);

        $this->actingAs($admin);
        $revision = $this->upload('Central scheme revision', replacement: $central->fresh()->scheme_document_id);
        $this->put($this->draftUrl($revision).'/publish', $this->review($revision))->assertSessionHasNoErrors();
        $this->assertSame($central->fresh()->scheme_document_id, $revision->fresh()->scheme_document_id);
        $this->assertNotSame($central->fresh()->published_revision, $revision->fresh()->published_revision);
        $this->assertDatabaseCount('scheme_documents', 2);
        $this->actingAs($up)->post('/schemes/search')->assertOk()->assertSee('Central scheme revision');
        Http::assertSentCount(3);
    }

    public function test_failed_publish_preserves_old_revision_cache_and_new_draft(): void
    {
        $admin = $this->admin();
        $original = $this->actingAs($admin)->upload('Original scheme');
        $this->put($this->draftUrl($original).'/publish', $this->review($original))->assertSessionHasNoErrors();
        $owner = $this->owner('cache-owner', 'West Bengal');
        $this->fakeGroundedMatches();
        $this->actingAs($owner)->post('/schemes/search')->assertOk()->assertSee('Original scheme');

        $replacement = $this->actingAs($admin)->upload('Replacement scheme', replacement: $original->fresh()->scheme_document_id);
        $path = $this->draftUrl($replacement);
        $this->from($path)->put($path.'/publish', $this->review($replacement, 'Text without headings'))
            ->assertRedirect($path)->assertSessionHasErrors([
                'reviewed_text' => 'Put a heading on the first line, for example “## Benefits”. Start the section text on the next line.',
            ])->assertSessionHasInput('reviewed_text', 'Text without headings');
        $this->get($path)->assertSee('Show a formatting example')->assertSee('Put a heading on the first line');

        DB::listen(function ($query) {
            if (str_starts_with($query->sql, 'insert into `scheme_passages`')) {
                throw new QueryException('mysql', $query->sql, [], new RuntimeException('Simulated index write failure'));
            }
        });
        $this->put($path.'/publish', $this->review($replacement))->assertRedirect($path)->assertSessionHasErrors('reviewed_text');
        $this->assertNull($replacement->fresh()->published_at);
        $this->assertDatabaseHas('scheme_documents', ['name' => 'Original scheme', 'revision' => $original->fresh()->published_revision]);
        $this->assertDatabaseHas('scheme_passages', ['stable_id' => $original->metadata['slug'].'.benefits']);
        $this->actingAs($owner)->post('/schemes/search')->assertOk()->assertSee('Original scheme')->assertDontSee('Replacement scheme');
        Http::assertSentCount(1);
    }

    public function test_markdown_imports_use_the_shared_index_with_unknown_pages(): void
    {
        foreach (glob(database_path('schemes/*.md')) as $file) {
            $this->artisan('schemes:import', ['file' => $file])->assertSuccessful();
            $this->artisan('schemes:import', ['file' => $file])->expectsOutput('Document already indexed.')->assertSuccessful();
        }

        $this->assertDatabaseCount('scheme_documents', 3);
        $this->assertDatabaseCount('scheme_passages', 9);
        $this->assertSame(0, DB::table('scheme_passages')->whereNotNull('page_number')->count());
    }

    private function metadata(string $name, ?string $state = null): array
    {
        return [
            'name' => $name,
            'source_url' => 'https://example.gov.in/official.pdf',
            'last_reviewed_on' => today('Asia/Kolkata')->toDateString(),
            'jurisdiction' => $state === null ? 'central' : 'state',
            'state' => $state,
        ];
    }

    private function upload(string $name, ?string $state = null, ?UploadedFile $pdf = null, ?int $replacement = null): SchemePdfDraft
    {
        $response = $this->post(self::PAGE, $this->metadata($name, $state) + [
            'pdf' => $pdf ?? $this->pdf(),
            'replacement_id' => $replacement,
        ])->assertSessionHasNoErrors();
        $draft = SchemePdfDraft::latest('id')->firstOrFail();
        $response->assertRedirect($this->draftUrl($draft));

        return $draft;
    }

    private function draftUrl(SchemePdfDraft $draft): string
    {
        return self::PAGE.'/'.$draft->id;
    }

    private function review(SchemePdfDraft $draft, ?string $text = null): array
    {
        return $draft->metadata + ['edit_version' => $draft->edit_version, 'reviewed_text' => $text ?? $draft->reviewed_text];
    }

    private function admin(): User
    {
        $user = User::create(['name' => 'Scheme Admin', 'email' => 'pdf-admin@example.test', 'password' => 'unused-test-password']);
        $this->artisan('schemes:admin', ['email' => $user->email])->assertSuccessful();

        return $user->fresh();
    }

    private function owner(string $name, string $state): User
    {
        $user = User::create(['name' => $name, 'email' => "$name@example.test", 'password' => 'unused-test-password']);
        $user->businessProfile()->create(['business_name' => $name, 'state' => $state, 'sector' => 'Manufacturing', 'udyam_status' => 'Registered']);

        return $user;
    }

    private function fakeGroundedMatches(): void
    {
        Http::fake(['https://api.groq.com/openai/v1/chat/completions' => function (Request $request) {
            $passages = collect(json_decode($request['messages'][1]['content'], true, flags: JSON_THROW_ON_ERROR)['passages']);
            $matches = $passages->where('section', 'Benefits')->map(function ($benefit) use ($passages) {
                $eligibility = $passages->firstWhere('id', str_replace('.benefits', '.eligibility', $benefit['id']))['id'] ?? null;

                return [
                    'benefit_id' => $benefit['id'],
                    'eligibility_id' => $eligibility,
                    'supporting_ids' => array_values(array_filter([$benefit['id'], $eligibility])),
                    'fit' => 'This may fit if your business meets the conditions.',
                ];
            })->values()->all();

            return Http::response(['choices' => [['message' => ['content' => json_encode(['matches' => $matches])]]]]);
        }]);
    }

    private function pdf(bool $imageOnly = false): UploadedFile
    {
        $firstPage = $imageOnly
            ? "q\n30 0 0 30 0 0 cm\nBI /W 1 /H 1 /BPC 8 /CS /RGB ID \xff\xff\xff EI\nQ"
            : 'BT /F1 12 Tf 30 200 Td (Benefits) Tj 0 -20 Td (Manufacturing MSMEs can receive a grant.) Tj ET';
        $secondPage = $imageOnly ? '' : 'BT /F1 12 Tf 30 200 Td (Eligibility) Tj 0 -20 Td (Manufacturing MSMEs need Udyam verification.) Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R 5 0 R] /Count 2 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 400 250] /Resources << /Font << /F1 7 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($firstPage)." >>\nstream\n$firstPage\nendstream",
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 400 250] /Resources << /Font << /F1 7 0 R >> >> /Contents 6 0 R >>',
            '<< /Length '.strlen($secondPage)." >>\nstream\n$secondPage\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $xref = "0000000000 65535 f \n";
        foreach ($objects as $index => $object) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $id = $index + 1;
            $pdf .= "$id 0 obj\n$object\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 8\n{$xref}trailer\n<< /Size 8 /Root 1 0 R >>\nstartxref\n$xrefOffset\n%%EOF\n";

        return UploadedFile::fake()->createWithContent('official.pdf', $pdf);
    }
}
