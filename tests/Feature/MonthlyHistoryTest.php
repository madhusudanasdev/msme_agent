<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MonthlyHistoryTest extends TestCase
{
    use DatabaseTransactions;

    private const PROFILE = [
        'business_name' => 'Sample Textiles',
        'state' => 'Maharashtra',
        'sector' => 'Manufacturing',
        'udyam_status' => 'Registered',
    ];

    private const SAMPLE = [
        'month' => '2026-09',
        'opening_cash' => '40000',
        'cash_received' => '200000',
        'cash_paid' => '175000',
        'customer_invoices' => '90000',
        'supplier_bills' => '60000',
    ];

    public function test_personal_profile_can_be_saved_without_business_details(): void
    {
        $this->put('/profile/personal')->assertRedirect('/login');
        $user = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => Hash::make('password')]);
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Personal profile')->assertSee($user->email);
        $this->put('/profile/personal', ['name' => ''])->assertSessionHasErrors('name');
        $this->put('/profile/personal', ['name' => 'New Name', 'email' => 'other@example.test'])
            ->assertRedirect('/profile');
        $this->assertSame('New Name', $user->refresh()->name);
        $this->assertSame('owner@example.test', $user->email);
        $this->assertNull($user->businessProfile);
    }

    public function test_registration_login_logout_and_profile_editing(): void
    {
        $this->get('/register')->assertOk();
        $this->post('/register', [
            'name' => 'Business Owner',
            'email' => 'Owner@example.test',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ])->assertRedirect('/profile');

        $user = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('a-long-password', $user->password));
        $this->get('/months')->assertRedirect('/profile');
        $this->post('/months', self::SAMPLE)->assertRedirect('/profile');
        $this->get('/profile')->assertOk()->assertSee('Ladakh');
        $this->from('/profile')->put('/profile', [
            'business_name' => 'Sample Textiles',
            'state' => 'Invalid state',
            'sector' => 'Invalid sector',
            'udyam_status' => 'Invalid status',
        ])->assertSessionHasErrors(['state', 'sector', 'udyam_status']);
        $this->put('/profile', self::PROFILE + ['user_id' => 999])->assertRedirect('/months');
        $this->get('/profile')->assertOk()->assertSee('Sample Textiles');
        $this->put('/profile', ['business_name' => 'Renamed Textiles'] + self::PROFILE)->assertRedirect('/months');
        $this->assertSame(1, $user->businessProfile()->count());
        $this->assertDatabaseHas('business_profiles', ['user_id' => $user->id, 'business_name' => 'Renamed Textiles']);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/profile')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->from('/login')->post('/login', [
            'email' => 'owner@example.test', 'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', [
            'email' => 'OWNER@example.test', 'password' => 'a-long-password',
        ])->assertRedirect('/profile');
        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_from_an_expired_session_returns_to_sign_in(): void
    {
        $this->app->instance('env', 'local');

        $this->post('/logout', ['_token' => 'expired-token'])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_stale_logout_form_recovers_without_signing_out_until_retried(): void
    {
        $this->app->instance('env', 'local');
        $owner = $this->owner('stale-logout');

        $this->actingAs($owner)->withSession(['_token' => 'current-token'])
            ->post('/logout', ['_token' => 'stale-token'])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('status', 'The sign-out form expired. Select Sign out again.');
        $this->assertAuthenticatedAs($owner);

        $this->get('/dashboard')->assertOk()->assertSee('Select Sign out again.')
            ->assertSee('value="current-token"', false);
        $this->post('/logout', ['_token' => 'current-token'])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_months_can_be_saved_opened_and_edited_without_gemini(): void
    {
        Http::fake();
        $owner = $this->owner('history');
        $this->actingAs($owner)->get('/months/create')->assertOk()->assertSee('Load sample data');
        $this->from('/months/create')->post('/months', ['month' => '2026-13'] + self::SAMPLE)
            ->assertSessionHasErrors('month');
        $this->from('/months/create')->post('/months', ['cash_paid' => '1.002'] + self::SAMPLE)
            ->assertSessionHasErrors('cash_paid');

        $response = $this->post('/months', self::SAMPLE + ['business_profile_id' => 999]);
        $entry = $owner->businessProfile->months()->firstOrFail();
        $response->assertRedirect(route('months.show', $entry));
        $this->assertSame(4000000, $entry->opening_cash);
        $this->assertSame(20000000, $entry->cash_received);
        $this->get(route('months.show', $entry))->assertOk()
            ->assertSeeInOrder(['₹25,000', '₹65,000', '₹90,000', '₹60,000'])
            ->assertSee('sends this month’s saved cash-flow figures');
        $this->get(route('months.edit', $entry))->assertOk()->assertSee('value="200000.00"', false);
        $this->put(route('months.update', $entry), ['cash_received' => '174999.99'] + self::SAMPLE)
            ->assertRedirect(route('months.show', $entry));
        $this->get(route('months.show', $entry))->assertOk()->assertSeeInOrder(['−₹0.01', '₹39,999.99']);
        $this->post('/months', ['month' => '2026-11'] + self::SAMPLE);
        $this->get('/months')->assertOk()->assertSeeInOrder(['November 2026', 'September 2026']);
        Http::assertNothingSent();
    }

    public function test_duplicate_months_redirect_to_edit_and_preserve_saved_figures(): void
    {
        $owner = $this->owner('duplicate');
        $this->actingAs($owner)->post('/months', self::SAMPLE);
        $entry = $owner->businessProfile->months()->firstOrFail();
        $this->post('/months', ['cash_received' => '1'] + self::SAMPLE)
            ->assertRedirect(route('months.edit', $entry))->assertSessionHas('status');
        $this->post('/months', ['month' => '2026-10'] + self::SAMPLE);
        $october = $owner->businessProfile->months()->where('month', '2026-10-01')->firstOrFail();
        $this->put(route('months.update', $october), self::SAMPLE)
            ->assertRedirect(route('months.edit', $entry));
        $this->assertSame(20000000, $entry->fresh()->cash_received);
        $this->assertSame('2026-10', $october->fresh()->month->format('Y-m'));
        $this->assertSame(2, $owner->businessProfile->months()->count());

        $this->expectException(UniqueConstraintViolationException::class);
        $owner->businessProfile->months()->create($entry->getAttributes());
    }

    public function test_routes_require_authentication_and_entries_are_owner_scoped(): void
    {
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-3.8-flash']);
        Http::fake();
        $owner = $this->owner('first');
        $other = $this->owner('second');

        $this->get('/months')->assertRedirect('/login');
        $this->post('/months', self::SAMPLE)->assertRedirect('/login');
        $this->put('/profile', self::PROFILE)->assertRedirect('/login');
        $this->actingAs($owner)->post('/months', self::SAMPLE);
        $entry = $owner->businessProfile->months()->firstOrFail();

        $this->actingAs($other)->get('/months')->assertOk()->assertDontSee('September 2026');
        $this->get(route('months.show', $entry))->assertNotFound();
        $this->get(route('months.edit', $entry))->assertNotFound();
        $this->put(route('months.update', $entry), self::SAMPLE)->assertNotFound();
        $this->post(route('months.analyze', $entry))->assertNotFound();
        $this->post('/months', self::SAMPLE)->assertRedirect();
        $this->assertSame(1, $other->businessProfile->months()->count());
        Http::assertNothingSent();
    }

    #[DataProvider('cashFlowFindings')]
    public function test_saved_month_findings_are_visible_before_analysis(array $overrides, array $expected, array $absent): void
    {
        Http::fake();
        $owner = $this->owner('findings');
        $this->actingAs($owner)->post('/months', $overrides + self::SAMPLE);
        $entry = $owner->businessProfile->months()->firstOrFail();

        $response = $this->get(route('months.show', $entry))->assertOk()->assertSeeInOrder($expected);
        foreach ($absent as $message) {
            $response->assertDontSee($message);
        }
        Http::assertNothingSent();
    }

    public static function cashFlowFindings(): array
    {
        return [
            'negative net, positive closing' => [
                ['cash_received' => '174999.99', 'customer_invoices' => '0', 'supplier_bills' => '0'],
                ['−₹0.01', '₹39,999.99', 'The business paid ₹0.01 more than it received this month.'],
                ['Estimated closing cash is short', 'These checks found no issues'],
            ],
            'negative closing with both outstanding balances' => [
                ['opening_cash' => '10000', 'cash_received' => '150000'],
                [
                    'Estimated closing cash is short by ₹15,000.',
                    'The business paid ₹25,000 more than it received this month.',
                    'Outstanding customer invoices total ₹90,000. Check which invoices are due. Due dates are unknown.',
                    'Outstanding supplier bills total ₹60,000. Review upcoming payment dates. Due dates are unknown.',
                ],
                ['These checks found no issues'],
            ],
            'no findings' => [
                ['opening_cash' => '0', 'cash_received' => '175000', 'customer_invoices' => '0', 'supplier_bills' => '0'],
                ['These checks found no issues for the month.'],
                ['Estimated closing cash is short', 'more than it received', 'Outstanding customer invoices total', 'Outstanding supplier bills total'],
            ],
        ];
    }

    public function test_gemini_analyzes_only_selected_saved_figures_and_preserves_entry_on_failure(): void
    {
        $owner = $this->owner('gemini');
        $this->actingAs($owner)->post('/months', self::SAMPLE);
        $entry = $owner->businessProfile->months()->firstOrFail();
        $this->post('/months', ['month' => '2026-10', 'cash_received' => '1', 'customer_invoices' => '0', 'supplier_bills' => '0'] + self::SAMPLE);

        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-3.8-flash']);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['text' => '<b>Sample advice</b>']]]]]])
            ->push(['error' => 'Private provider message'], 503)]);
        Log::spy();

        $this->post(route('months.analyze', $entry), ['cash_received' => '9'])->assertOk()
            ->assertSee('₹25,000')->assertSee('<b>Sample advice</b>')
            ->assertDontSee('<b>Sample advice</b>', false)->assertDontSee('fake-key');
        Http::assertSent(function (Request $request) {
            $prompt = $request['contents'][0]['parts'][0]['text'];
            $this->assertSame([
                'Opening cash balance: ₹40,000',
                'Cash received during the month: ₹2,00,000',
                'Cash paid during the month: ₹1,75,000',
                'Outstanding customer invoices: ₹90,000',
                'Outstanding supplier bills: ₹60,000',
                'Net cash flow: ₹25,000',
                'Estimated closing cash: ₹65,000',
            ], array_slice(explode("\n", $prompt), -7));
            $this->assertStringNotContainsString('Sample Textiles', $prompt);
            $this->assertStringNotContainsString('2026-09', $prompt);
            $this->assertStringNotContainsString('gemini@example.test', $prompt);
            $this->assertStringContainsString('up to three numbered actions in priority order', $prompt);
            $this->assertStringContainsString('suggest one simple routine follow-up', $prompt);
            $this->assertStringContainsString('Do not invent due dates, payment promises, forecast figures', $prompt);
            $this->assertStringContainsString(
                "Findings in priority order:\n- Outstanding customer invoices total ₹90,000. Check which invoices are due. Due dates are unknown.\n"
                .'- Outstanding supplier bills total ₹60,000. Review upcoming payment dates. Due dates are unknown.',
                $prompt,
            );

            return true;
        });

        $this->post(route('months.analyze', $entry))->assertOk()
            ->assertSeeInOrder([
                '₹25,000', '₹65,000', 'Outstanding customer invoices total ₹90,000',
                'Outstanding supplier bills total ₹60,000', 'AI analysis is unavailable',
            ])
            ->assertDontSee('Private provider message');
        $this->get(route('months.show', $entry))->assertOk()->assertDontSee('Sample advice');
        $this->assertSame(20000000, $entry->fresh()->cash_received);
        Http::assertSentCount(2);
        Log::shouldHaveReceived('warning')->once()
            ->with('Gemini analysis unavailable', ['category' => 'http_response', 'status' => 503]);
    }

    private function owner(string $name): User
    {
        $user = User::create(['name' => $name, 'email' => "$name@example.test", 'password' => Hash::make('a-long-password')]);
        $user->businessProfile()->create(self::PROFILE);

        return $user;
    }
}
