<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MonthlyComparisonTest extends TestCase
{
    use DatabaseTransactions;

    private const SEPTEMBER = [
        'month' => '2026-09',
        'opening_cash' => '40000',
        'cash_received' => '200000',
        'cash_paid' => '175000',
        'customer_invoices' => '90000',
        'supplier_bills' => '60000',
    ];

    private const OCTOBER = [
        'month' => '2026-10',
        'opening_cash' => '10000',
        'cash_paid' => '220000.25',
    ] + self::SEPTEMBER;

    public function test_comparison_requires_login_and_two_saved_months(): void
    {
        Http::fake();
        $this->get(route('months.compare'))->assertRedirect(route('login'));
        $this->post(route('months.compare.explain'))->assertRedirect(route('login'));

        $owner = $this->owner('compare-owner');
        $this->actingAs($owner)->get(route('months.compare'))->assertRedirect(route('profile.edit'));
        $this->createProfile($owner);
        $owner->unsetRelation('businessProfile');
        $this->get(route('months.compare'))->assertOk()->assertSee('You need two saved months');
        $this->post('/months', self::SEPTEMBER)->assertRedirect();
        $this->get(route('months.compare'))->assertOk()
            ->assertSee('You need two saved months')
            ->assertDontSee('Explain what changed');

        $this->app->instance('env', 'local');
        $this->post(route('months.compare.explain'))->assertStatus(419);
        Http::assertNothingSent();
    }

    public function test_comparison_defaults_by_calendar_date_and_can_show_another_pair_without_ai(): void
    {
        Http::fake();
        $months = $this->saveMonths();

        $this->get(route('dashboard'))->assertSee(route('months.compare'));
        $this->get(route('months.index'))->assertSee(route('months.compare'));
        $this->get(route('months.compare'))->assertOk()
            ->assertSeeInOrder([
                'Cash-flow comparison', 'September 2026', 'October 2026',
                'Cash received', '₹2,00,000', '₹2,00,000', '₹0',
                'Cash paid', '₹1,75,000', '₹2,20,000.25', '+₹45,000.25',
                'Net cash flow', '₹25,000', '−₹20,000.25', '−₹45,000.25',
                'Estimated closing cash', '₹65,000', '−₹10,000.25', '−₹75,000.25',
                'Outstanding balances', 'Outstanding customer invoices', '₹90,000', '₹90,000', '₹0',
                'Outstanding supplier bills', '₹60,000', '₹60,000', '₹0',
            ]);

        $this->get(route('months.compare', ['earlier' => $months[0]->id, 'later' => $months[2]->id]))
            ->assertOk()
            ->assertSeeInOrder(['Cash-flow comparison', 'August 2026', 'October 2026'])
            ->assertSee('name="earlier" value="'.$months[0]->id.'"', false);
        Http::assertNothingSent();
    }

    public function test_both_routes_reject_invalid_and_cross_owner_selections(): void
    {
        Http::fake();
        [$august, $september] = $this->saveMonths();
        $owner = auth()->user();
        $otherOwner = $this->owner('other-compare-owner');
        $this->createProfile($otherOwner);
        $this->actingAs($otherOwner)->post('/months', self::OCTOBER)->assertRedirect();
        $foreignMonth = $otherOwner->businessProfile->months()->sole();

        $this->actingAs($owner);
        foreach ([
            [['earlier' => [(string) $august->id], 'later' => (string) $september->id], 'earlier'],
            [['earlier' => (string) $august->id], 'later'],
            [['earlier' => (string) $august->id, 'later' => (string) $august->id], 'later'],
            [['earlier' => (string) $september->id, 'later' => (string) $august->id], 'later'],
        ] as [$selection, $field]) {
            $this->get(route('months.compare', $selection))
                ->assertRedirect(route('months.compare'))->assertSessionHasErrors($field);
            $this->post(route('months.compare.explain'), $selection)
                ->assertRedirect(route('months.compare'))->assertSessionHasErrors($field);
        }

        $selection = ['earlier' => (string) $august->id, 'later' => (string) $foreignMonth->id];
        $this->get(route('months.compare', $selection))->assertNotFound();
        $this->post(route('months.compare.explain'), $selection)->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_explanation_uses_the_selected_pair_and_keeps_the_comparison_on_failure(): void
    {
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'test-model']);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Payments increased.']]]]]])
            ->push(['error' => 'Provider error'], 503)]);

        [$august, , $october] = $this->saveMonths();
        $selection = ['earlier' => (string) $august->id, 'later' => (string) $october->id];
        $this->get(route('months.compare', $selection))->assertOk();
        Http::assertNothingSent();

        $this->post(route('months.compare.explain'), $selection)->assertOk()
            ->assertSeeInOrder(['Cash-flow comparison', 'August 2026', 'October 2026', 'Payments increased.']);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $prompt = $request['contents'][0]['parts'][0]['text'];

            return str_contains($prompt, 'Earlier month: August 2026')
                && str_contains($prompt, 'Later month: October 2026')
                && str_contains($prompt, 'Cash paid | ₹1,75,000 | ₹2,20,000.25 | +₹45,000.25')
                && ! str_contains($prompt, 'September 2026')
                && ! str_contains($prompt, 'Demo Textiles');
        });

        $this->post(route('months.compare.explain'), $selection)->assertOk()
            ->assertSeeInOrder(['Cash-flow comparison', 'August 2026', 'October 2026', '+₹45,000.25', 'AI explanation is unavailable'])
            ->assertDontSee('Provider error');
        Http::assertSentCount(2);
    }

    private function saveMonths(): array
    {
        $owner = $this->owner('compare-owner');
        $profile = $this->createProfile($owner);
        $this->actingAs($owner)->post('/months', self::OCTOBER)->assertRedirect();
        $this->post('/months', ['month' => '2026-08'] + self::SEPTEMBER)->assertRedirect();
        $this->post('/months', self::SEPTEMBER)->assertRedirect();

        return $profile->months()->orderBy('month')->get()->all();
    }

    private function owner(string $name): User
    {
        return User::create(['name' => $name, 'email' => "$name@example.test", 'password' => 'unused-test-password']);
    }

    private function createProfile(User $owner): BusinessProfile
    {
        return $owner->businessProfile()->create([
            'business_name' => 'Demo Textiles',
            'state' => 'Maharashtra',
            'sector' => 'Manufacturing',
            'udyam_status' => 'Registered',
        ]);
    }
}
