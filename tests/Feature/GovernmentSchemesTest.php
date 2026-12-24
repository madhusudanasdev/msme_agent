<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GovernmentSchemesTest extends TestCase
{
    // InnoDB full-text search sees committed passages.
    use DatabaseTruncation;

    private const API = 'https://api.groq.com/openai/v1/chat/completions';

    protected function setUp(): void
    {
        parent::setUp();
        $this->beforeApplicationDestroyed(fn () => $this->truncateTablesForAllConnections());

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-28 12:00:00', 'Asia/Kolkata'));
        config(['services.groq.key' => 'fake-key']);
        Http::preventStrayRequests();
    }

    public function test_search_requires_authentication_csrf_and_a_saved_profile(): void
    {
        Http::fake();
        $this->get('/schemes')->assertRedirect('/login');
        $this->post('/schemes/search')->assertRedirect('/login');

        $this->actingAs($this->owner('no-profile', null))->post('/schemes/search')->assertOk()
            ->assertSee('Set up your business profile')->assertDontSee('Search government subsidies');
        $this->actingAs($this->owner('owner'));
        $this->app->instance('env', 'local');
        $this->post('/schemes/search')->assertStatus(419);
        Http::assertNothingSent();
    }

    public function test_opening_the_page_and_dashboard_makes_no_requests(): void
    {
        Http::fake();
        $this->actingAs($this->owner('owner'))->get('/schemes')->assertOk()
            ->assertSee('Search government subsidies')->assertDontSee('Potential match');
        $this->get('/dashboard')->assertOk()->assertSee('Open scheme finder');
        Http::assertNothingSent();
    }

    public function test_state_filtering_keeps_central_schemes_and_sends_only_saved_matching_fields(): void
    {
        $this->importStarterDocuments();
        $this->artisan('schemes:import', ['file' => base_path('tests/Fixtures/schemes/wb-banglashree.md')])->assertSuccessful();
        Http::fake([self::API => function (Request $request) {
            $payload = $this->payload($request);
            $this->assertArrayNotHasKey('tools', $request->data());
            $this->assertArrayNotHasKey('tool_choice', $request->data());
            $this->assertSame(['state', 'sector', 'udyam_status'], array_keys($payload['profile']));
            $this->assertSame('Manufacturing', $payload['profile']['sector']);
            $this->assertSame('Registered', $payload['profile']['udyam_status']);
            $this->assertStringNotContainsString('Private business', $request->body());
            $this->assertStringNotContainsString('123456789', $request->body());

            $stateScheme = $payload['profile']['state'] === 'West Bengal' ? 'wb-artisans-2024' : 'up-msme-policy-2022';
            $ids = array_column($payload['passages'], 'id');
            $this->assertEqualsCanonicalizing([
                'zed.benefits', 'zed.eligibility', 'zed.apply',
                "$stateScheme.benefits", "$stateScheme.eligibility", "$stateScheme.apply",
            ], $ids);

            return $this->response([$this->match('zed'), $this->match($stateScheme)]);
        }]);

        $up = $this->owner('up', ['state' => 'Uttar Pradesh']);
        $this->actingAs($this->owner('wb'))->post('/schemes/search', [
            'profile_id' => $up->businessProfile->id,
            'state' => 'Uttar Pradesh',
            'cash_received' => '123456789',
        ])->assertOk()->assertSee('West Bengal Artisans Financial Benefit Scheme 2024')
            ->assertSee('MSME Sustainable (ZED) Certification')->assertSee('₹15,000')
            ->assertSee('href="https://zed.msme.gov.in/subsidy-on-cost-of-certification"', false)
            ->assertSee('Last searched')->assertSee('<b>Example</b>')->assertDontSee('<b>Example</b>', false)
            ->assertDontSee('Uttar Pradesh MSME Promotion Policy');

        $this->actingAs($up)->post('/schemes/search')->assertOk()
            ->assertSee('Uttar Pradesh MSME Promotion Policy')->assertSee('MSME Sustainable (ZED) Certification')
            ->assertDontSee('West Bengal Artisans Financial Benefit Scheme');
        Http::assertSentCount(2);
    }

    public function test_missing_or_unsure_saved_fields_are_unknown(): void
    {
        $this->importStarterDocuments();
        Http::fake([self::API => function (Request $request) {
            $payload = $this->payload($request);
            $this->assertSame(['state' => 'Unknown', 'sector' => 'Unknown', 'udyam_status' => 'Unknown'], $payload['profile']);
            $this->assertEqualsCanonicalizing(['zed.benefits', 'zed.eligibility', 'zed.apply'], array_column($payload['passages'], 'id'));

            return $this->response([$this->match('zed')]);
        }]);
        $this->actingAs($this->owner('missing', ['state' => '', 'sector' => '', 'udyam_status' => 'Unsure']))
            ->post('/schemes/search')->assertOk()->assertSee('Potential match');
        Http::assertSentCount(1);
    }

    public function test_no_relevant_passages_skips_ai(): void
    {
        $this->importStarterDocuments();
        Http::fake();
        $this->actingAs($this->owner('other', ['state' => 'Kerala', 'sector' => 'Trading']))
            ->post('/schemes/search')->assertOk()->assertSee('The indexed sources have no supported matches');
        $this->actingAs($this->owner('unregistered', ['state' => 'Kerala', 'udyam_status' => 'Not registered']))
            ->post('/schemes/search')->assertOk()->assertSee('The indexed sources have no supported matches');

        // A reviewed, in-scope document still needs a full-text hit.
        $this->importModifiedZed(fn ($input) => preg_replace('/## Benefits[\s\S]*/', '## Benefits'."\nUnrelated words only.", $input));
        $this->actingAs($this->owner('no-evidence', ['state' => 'Kerala']))
            ->post('/schemes/search')->assertOk()->assertSee('The indexed sources have no supported matches');
        Http::assertNothingSent();
    }

    public function test_invented_and_cross_scheme_citations_are_discarded_and_uncached(): void
    {
        $this->importStarterDocuments();
        $invented = $this->match('zed');
        $invented['supporting_ids'][] = 'invented.passage';
        $crossScheme = $this->match('wb-artisans-2024');
        $crossScheme['supporting_ids'][] = 'zed.eligibility';
        Http::fake([self::API => Http::sequence()
            ->push($this->responseBody([$invented, $crossScheme]))
            ->push($this->responseBody([$this->match('zed')]))]);

        $this->actingAs($this->owner('owner'))->post('/schemes/search')->assertOk()
            ->assertSee('did not return a supported match')->assertSee('Sources to review')->assertDontSee('Potential match');
        $this->post('/schemes/search')->assertOk()->assertSee('Potential match');
        Http::assertSentCount(2);
    }

    public function test_rate_limit_and_connection_failure_show_retrieved_sources_and_are_uncached(): void
    {
        $this->importStarterDocuments();
        $attempt = 0;
        Http::fake([self::API => function () use (&$attempt) {
            return match (++$attempt) {
                1 => Http::response(['error' => 'Private provider message'], 429),
                2 => Http::failedConnection(),
                default => $this->response([$this->match('zed')]),
            };
        }]);
        $this->actingAs($this->owner('owner'));
        for ($i = 0; $i < 2; $i++) {
            $this->post('/schemes/search')->assertOk()->assertSee('The AI summary is unavailable')
                ->assertSee('Sources to review')->assertSee('MSME Sustainable (ZED) Certification')
                ->assertDontSee('Uttar Pradesh MSME Promotion Policy')->assertDontSee('Private provider message');
        }
        $this->post('/schemes/search')->assertOk()->assertSee('Potential match');
        $this->assertSame(3, $attempt);
    }

    public function test_cache_is_scoped_to_profile_and_matching_fields_and_expires_after_24_hours(): void
    {
        $this->importStarterDocuments();
        Http::fake([self::API => $this->response([$this->match('zed')])]);
        $owner = $this->owner('owner');
        $this->actingAs($owner)->post('/schemes/search')->assertOk()->assertSee('28 Nov 2026, 12:00');
        $this->travel(23)->hours();
        $this->post('/schemes/search')->assertOk()->assertSee('28 Nov 2026, 12:00');
        Http::assertSentCount(1);
        $this->travel(1)->hours();
        $this->post('/schemes/search')->assertOk()->assertSee('29 Nov 2026, 12:00');
        $owner->businessProfile()->update(['udyam_status' => 'Unsure']);
        $this->actingAs($owner->fresh())->post('/schemes/search')->assertOk()->assertSee('Potential match');
        $this->actingAs($this->owner('other', ['udyam_status' => 'Unsure']))->post('/schemes/search')->assertOk();
        Http::assertSentCount(4);
    }

    public function test_reimport_is_idempotent_and_valid_changes_invalidate_cache(): void
    {
        $this->importStarterDocuments();
        Http::fake([self::API => $this->response([$this->match('zed')])]);
        $this->actingAs($this->owner('owner'))->post('/schemes/search')->assertSee('ZED subsidises certification costs');
        $before = DB::table('scheme_passages')->where('stable_id', 'zed.benefits')->first();
        $this->artisan('schemes:import', ['file' => database_path('schemes/zed.md')])->assertSuccessful();
        $this->importModifiedZed(fn ($input) => str_replace('## Benefits', '## Invalid', $input), expected: 1);
        $this->assertEquals($before, DB::table('scheme_passages')->where('stable_id', 'zed.benefits')->first());
        $this->post('/schemes/search')->assertSee('ZED subsidises certification costs');
        Http::assertSentCount(1);

        $this->importModifiedZed(fn ($input) => str_replace(
            ['2026-11-28.1', 'ZED subsidises certification costs'],
            ['2026-11-28.2', 'ZED provides a subsidy on certification costs'],
            $input,
        ));
        $this->assertSame(1, DB::table('scheme_passages')->where('stable_id', 'zed.benefits')->count());
        $this->post('/schemes/search')->assertSee('ZED provides a subsidy on certification costs');
        Http::assertSentCount(2);
    }

    public function test_database_failure_during_passage_replacement_rolls_back_the_document_and_passages(): void
    {
        $this->importStarterDocuments();
        $originalDocument = DB::table('scheme_documents')->where('slug', 'zed')->first();
        $originalPassage = DB::table('scheme_passages')->where('stable_id', 'zed.benefits')->first();
        DB::listen(function ($query) {
            if (str_starts_with($query->sql, 'insert into `scheme_passages`')) {
                throw new \RuntimeException('Simulated failure after writing replacement passages.');
            }
        });

        $file = tempnam(sys_get_temp_dir(), 'zed-');
        try {
            file_put_contents($file, str_replace(
                'ZED subsidises certification costs',
                'Changed benefit text',
                file_get_contents(database_path('schemes/zed.md')),
            ));
            Artisan::call('schemes:import', ['file' => $file]);
            $this->fail('The simulated database failure was not triggered.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated failure after writing replacement passages.', $exception->getMessage());
        } finally {
            unlink($file);
        }

        $this->assertEquals($originalDocument, DB::table('scheme_documents')->where('slug', 'zed')->first());
        $this->assertEquals($originalPassage, DB::table('scheme_passages')->where('stable_id', 'zed.benefits')->first());
    }

    private function importStarterDocuments(): void
    {
        foreach (glob(database_path('schemes/*.md')) as $file) {
            $this->artisan('schemes:import', ['file' => $file])->assertSuccessful();
        }
    }

    private function importModifiedZed(callable $modify, int $expected = 0): void
    {
        $file = tempnam(sys_get_temp_dir(), 'zed-');
        try {
            file_put_contents($file, $modify(file_get_contents(database_path('schemes/zed.md'))));
            $this->artisan('schemes:import', ['file' => $file])->assertExitCode($expected);
        } finally {
            unlink($file);
        }
    }

    private function payload(Request $request): array
    {
        return json_decode($request['messages'][1]['content'], true, flags: JSON_THROW_ON_ERROR);
    }

    private function match(string $slug): array
    {
        return [
            'benefit_id' => "$slug.benefits",
            'supporting_ids' => ["$slug.benefits", "$slug.eligibility"],
            'eligibility_id' => "$slug.eligibility",
            'fit' => 'This may fit if your business meets the activity requirements. <b>Example</b>',
        ];
    }

    private function response(array $matches)
    {
        return Http::response($this->responseBody($matches));
    }

    private function responseBody(array $matches): array
    {
        return ['choices' => [['message' => ['content' => json_encode(['matches' => $matches], JSON_THROW_ON_ERROR)]]]];
    }

    private function owner(string $name, ?array $profile = []): User
    {
        $user = User::create(['name' => $name, 'email' => "$name@example.test", 'password' => 'unused-test-password']);
        if ($profile !== null) {
            $user->businessProfile()->create($profile + [
                'business_name' => 'Private business',
                'state' => 'West Bengal',
                'sector' => 'Manufacturing',
                'udyam_status' => 'Registered',
            ]);
        }

        return $user;
    }
}
