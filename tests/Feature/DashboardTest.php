<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    private const MONTH_A = [
        'month' => '2026-09',
        'opening_cash' => '40000',
        'cash_received' => '200000',
        'cash_paid' => '175000',
        'customer_invoices' => '90000',
        'supplier_bills' => '60000',
    ];

    private const MONTH_B = [
        'month' => '2026-10',
        'opening_cash' => '10000',
        'cash_paid' => '220000',
    ] + self::MONTH_A;

    public function test_dashboard_requires_login_and_displays_both_empty_states(): void
    {
        Http::fake();
        $this->get('/dashboard')->assertRedirect('/login');

        $owner = $this->owner('dashboard-owner');
        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertSee('Set up business profile')
            ->assertDontSee('Add monthly cash flow');

        $this->put('/profile', [
            'business_name' => 'Demo Textiles',
            'state' => 'Maharashtra',
            'sector' => 'Manufacturing',
            'udyam_status' => 'Registered',
        ])->assertRedirect();
        $this->get('/dashboard')->assertOk()
            ->assertSee('Demo Textiles')->assertSee('Edit business profile')
            ->assertSee('Add monthly cash flow')->assertSee('No saved months yet')
            ->assertSee('Open monthly history')->assertSee('Open scheme finder')
            ->assertSee('Government subsidies')->assertDontSee('Potential match')
            ->assertDontSee('Analyze with Gemini');
        Http::assertNothingSent();
    }

    public function test_dashboard_defaults_to_latest_month_and_switches_to_an_owned_month_without_ai(): void
    {
        Http::fake();
        $owner = $this->profiledOwner('dashboard-owner');
        $this->actingAs($owner)->post('/months', self::MONTH_B)->assertRedirect();
        $this->post('/months', self::MONTH_A)->assertRedirect();

        $months = $owner->businessProfile->months()->orderBy('month')->get();
        [$older, $latest] = $months->all();

        $this->get('/dashboard')->assertOk()
            ->assertSee('Cash-flow summary for October 2026')
            ->assertSeeInOrder(['October 2026', 'September 2026', '−₹20,000', '−₹10,000', '₹90,000', '₹60,000'])
            ->assertSeeInOrder(['Estimated closing cash is short by ₹10,000.', 'The business paid ₹20,000 more'])
            ->assertSee('action="'.route('months.analyze', $latest).'"', false);

        $this->get(route('dashboard', ['month' => $older->id]))->assertOk()
            ->assertSee('Cash-flow summary for September 2026')
            ->assertSeeInOrder(['₹25,000', '₹65,000', '₹90,000', '₹60,000'])
            ->assertDontSee('Estimated closing cash is short')
            ->assertSee('action="'.route('months.analyze', $older).'"', false);

        $other = $this->profiledOwner('other-owner');
        $this->actingAs($other)->post('/months', ['month' => '2026-11'] + self::MONTH_A)->assertRedirect();
        $otherMonth = $other->businessProfile->months()->sole();
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertDontSee('November 2026');
        $this->get(route('dashboard', ['month' => $otherMonth->id]))->assertNotFound();
        $this->get('/dashboard?month[]=1')->assertNotFound();
        $this->post(route('months.analyze', $otherMonth))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_dashboard_analysis_reuses_selected_month_and_preserves_findings_on_failure(): void
    {
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'test-model']);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'Provider error'], 503)]);

        $owner = $this->profiledOwner('dashboard-owner');
        $this->actingAs($owner)->post('/months', self::MONTH_A)->assertRedirect();
        $this->post('/months', self::MONTH_B)->assertRedirect();
        $selected = $owner->businessProfile->months()->orderBy('month')->firstOrFail();

        $action = route('months.analyze', $selected);
        $this->get(route('dashboard', ['month' => $selected->id]))->assertSee($action);
        Http::assertNothingSent();
        $this->post($action)->assertOk()
            ->assertSeeInOrder(['September 2026', '₹25,000', '₹65,000', 'Outstanding customer invoices total ₹90,000', 'AI analysis is unavailable'])
            ->assertSee(route('dashboard', ['month' => $selected->id]))
            ->assertDontSee('Provider error');
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $prompt = $request['contents'][0]['parts'][0]['text'];

            return str_contains($prompt, 'Net cash flow: ₹25,000')
                && ! str_contains($prompt, '−₹20,000');
        });
        $this->get(route('dashboard', ['month' => $selected->id]))->assertSee('Open scheme finder');
        Http::assertSentCount(1);
    }

    private function owner(string $name): User
    {
        return User::create(['name' => $name, 'email' => "$name@example.test", 'password' => 'unused-test-password']);
    }

    private function profiledOwner(string $name): User
    {
        $owner = $this->owner($name);
        $owner->businessProfile()->create([
            'business_name' => 'Demo Textiles',
            'state' => 'Maharashtra',
            'sector' => 'Manufacturing',
            'udyam_status' => 'Registered',
        ]);

        return $owner;
    }
}
