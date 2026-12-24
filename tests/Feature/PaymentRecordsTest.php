<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentRecordsTest extends TestCase
{
    use DatabaseTransactions;

    private const INVOICES = '/payments/customer-invoices';

    private const BILLS = '/payments/supplier-bills';

    public function test_both_payment_tables_sort_before_pagination_and_keep_the_selected_order(): void
    {
        $owner = $this->owner('sorting');
        $this->actingAs($owner);

        foreach ([self::INVOICES, self::BILLS] as $path) {
            foreach (range(1, 26) as $i) {
                $entry = $owner->businessProfile->paymentRecords()->create([
                    'type' => basename($path),
                    'party_name' => sprintf('Party %02d', 27 - $i),
                    'reference_number' => sprintf('Ref %02d', $i),
                    'amount_paise' => $i * 100,
                    'due_date' => sprintf('2026-01-%02d', $i),
                ]);
            }
            $entry->status = 'Paid';
            $entry->save();

            foreach (['party_name' => 'asc', 'reference_number' => 'desc', 'amount_paise' => 'desc',
                'due_date' => 'desc', 'status' => 'asc'] as $column => $direction) {
                $query = "?sort=$column&direction=$direction";
                $page = $this->get($path.$query)->assertOk()->viewData('records');
                $this->assertSame($entry->id, $page->first()->id);
                $this->assertStringEndsWith($query.'&page=2', $page->nextPageUrl());
            }

            $this->get($path.'?sort=amount_paise&direction=desc&page=2')
                ->assertSee('aria-sort="descending"', false)
                ->assertSee('sort=amount_paise&direction=asc')
                ->assertSee('Ref 01');
            $this->get($path.'?sort=invalid&direction=desc')->assertSeeInOrder(['Ref 01', 'Ref 02']);
        }
    }

    public function test_demo_records_and_edits_leave_saved_months_and_comparison_unchanged(): void
    {
        config(['app.timezone' => 'Asia/Kolkata']);
        $this->travelTo(Carbon::parse('2026-11-24 20:00:00', 'UTC'));
        $owner = $this->owner('payment-owner');
        $profile = $owner->businessProfile;
        $this->actingAs($owner);

        $figures = ['opening_cash' => '100', 'cash_received' => '200', 'cash_paid' => '100',
            'customer_invoices' => '500', 'supplier_bills' => '800'];
        $this->post('/months', ['month' => '2026-09'] + $figures)->assertRedirect();
        $this->post('/months', ['month' => '2026-10', 'cash_received' => '300'] + $figures)->assertRedirect();
        $saved = $profile->months()->orderBy('id')->get()->toArray();
        $before = $this->get('/months/compare')->assertOk()->viewData('rows');
        $dashboard = '/dashboard?month='.$saved[0]['id'];

        $this->get(self::INVOICES.'/create')->assertOk()->assertSee('Customer name');
        $this->post(self::INVOICES, $this->record('30000', '2026-11-24'))->assertRedirect(self::INVOICES);
        $this->post(self::BILLS, $this->record('40000', '2026-11-28'))->assertRedirect(self::BILLS);
        $this->get($dashboard)->assertOk()->assertSee('Cash-flow summary for September 2026')
            ->assertSeeInOrder(['Overdue customer invoices', 'Due before 2026-11-25', '<dd>1</dd>', '₹30,000',
                'Supplier bills due in the next 7 days', 'Due 2026-11-25 through 2026-12-01, inclusive', '<dd>1</dd>', '₹40,000'], false);

        $invoice = $profile->paymentRecords()->where('type', 'customer-invoices')->sole();
        $this->assertSame(3000000, $invoice->amount_paise);
        $url = self::INVOICES.'/'.$invoice->id;
        $this->get($url.'/edit')->assertOk()->assertSee('30000.00');
        $this->put($url, ['reference_number' => 'Edited reference'] + $this->record('30000', '2026-11-24'))
            ->assertRedirect(self::INVOICES);
        $this->post($url.'/paid')->assertRedirect(self::INVOICES);
        $this->post($url.'/paid')->assertRedirect(self::INVOICES);
        $this->get(self::INVOICES)->assertOk()->assertSeeInOrder(['Edited reference', '₹30,000', 'Paid'])
            ->assertDontSee('Mark as paid');
        $this->get($dashboard)->assertOk()->assertSeeInOrder([
            'Overdue customer invoices', '<dd>0</dd>', '₹0', 'Supplier bills due in the next 7 days', '<dd>1</dd>', '₹40,000',
        ], false)->assertDontSee('₹30,000');
        $this->assertSame($saved, $profile->months()->orderBy('id')->get()->toArray());
        $this->assertSame($before, $this->get('/months/compare')->assertOk()->viewData('rows'));
    }

    public function test_summary_includes_only_owned_unpaid_records_in_the_calendar_windows(): void
    {
        config(['app.timezone' => 'UTC']);
        $this->travelTo(Carbon::parse('2026-12-29 12:00:00', 'UTC'));
        $owner = $this->owner('payment-owner');
        $this->actingAs($owner);
        foreach ([
            [self::INVOICES, '1.25', '2026-12-28'],
            [self::INVOICES, '100', '2026-12-29'],
            [self::BILLS, '100', '2026-12-28'],
            [self::BILLS, '2.50', '2026-12-29'],
            [self::BILLS, '3.75', '2027-01-04'],
            [self::BILLS, '100', '2027-01-05'],
            [self::BILLS, '100', '2027-01-01'],
        ] as [$url, $amount, $date]) {
            $this->post($url, $this->record($amount, $date))->assertRedirect($url);
        }
        $paidBill = $owner->businessProfile->paymentRecords()->where('due_date', '2027-01-01')->sole();
        $this->post(self::BILLS.'/'.$paidBill->id.'/paid')->assertRedirect(self::BILLS);
        $this->actingAs($this->owner('separate-owner'))->post(self::BILLS, $this->record('100', '2026-12-29'))
            ->assertRedirect(self::BILLS);

        $this->post(self::BILLS.'/'.$paidBill->id.'/unpaid')->assertNotFound();
        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertSeeInOrder(['Overdue customer invoices', '<dd>1</dd>', '₹1.25',
                'Supplier bills due in the next 7 days', 'Due 2026-12-29 through 2027-01-04, inclusive',
                '<dd>2</dd>', '₹6.25'], false);
        $this->get(self::BILLS)->assertSee('Mark as unpaid');
        $this->post(self::BILLS.'/'.$paidBill->id.'/unpaid')->assertRedirect(self::BILLS);
        $this->assertSame('Unpaid', $paidBill->refresh()->status);
        $this->get(self::BILLS)->assertDontSee('Mark as unpaid')->assertSee('Mark as paid');
        $this->get('/dashboard')->assertSee('₹106.25');
    }

    public function test_validation_login_ownership_record_type_and_csrf(): void
    {
        $this->get(self::INVOICES)->assertRedirect('/login');
        $this->get(self::BILLS.'/create')->assertRedirect('/login');
        $this->post(self::BILLS)->assertRedirect('/login');

        $owner = $this->owner('payment-owner');
        $other = $this->owner('separate-owner');
        $this->actingAs($owner)->post(self::INVOICES, $this->record('10', '2026-11-24') + [
            'business_profile_id' => $other->businessProfile->id, 'status' => 'Paid', 'type' => 'supplier-bills',
        ])->assertRedirect(self::INVOICES);
        $invoice = $owner->businessProfile->paymentRecords()->sole();
        $this->assertSame('Unpaid', $invoice->status);
        $url = self::INVOICES.'/'.$invoice->id;
        $this->post(self::INVOICES, [])->assertSessionHasErrors(['party_name', 'reference_number', 'amount', 'due_date']);
        foreach (['0', '0.00', '-1', '0.001', '1e3', '1000000000000'] as $invalid) {
            $this->put($url, $this->record($invalid, '2026-02-30'))->assertSessionHasErrors(['amount', 'due_date']);
        }

        $wrongType = self::BILLS.'/'.$invoice->id;
        $this->get($wrongType.'/edit')->assertNotFound();
        $this->put($wrongType, $this->record('20', '2026-11-25'))->assertNotFound();
        $this->post($wrongType.'/paid')->assertNotFound();
        $this->actingAs($other)->get(self::INVOICES)->assertOk()->assertDontSee('Private reference');
        $this->get($url.'/edit')->assertNotFound();
        $this->put($url, $this->record('20', '2026-11-25'))->assertNotFound();
        $this->post($url.'/paid')->assertNotFound();
        $this->assertSame('Unpaid', $invoice->refresh()->status);
        $this->assertSame(1000, $invoice->amount_paise);

        $this->actingAs($owner);
        $this->app->instance('env', 'local');
        $this->post(self::INVOICES)->assertStatus(419);
        $this->put($url)->assertStatus(419);
        $this->post($url.'/paid')->assertStatus(419);
    }

    public function test_gemini_gets_only_current_aggregates_and_summaries_survive_provider_failure(): void
    {
        config(['app.timezone' => 'UTC', 'services.gemini.key' => 'test-key', 'services.gemini.model' => 'test-model']);
        $this->travelTo(Carbon::parse('2026-11-25 12:00:00', 'UTC'));
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Follow up on overdue invoices.']]]]]])
            ->push(['error' => 'Provider error'], 503)]);

        $owner = $this->owner('payment-owner');
        $this->actingAs($owner)->post('/months', [
            'month' => '2026-09', 'opening_cash' => '100', 'cash_received' => '200', 'cash_paid' => '100',
            'customer_invoices' => '500', 'supplier_bills' => '800',
        ])->assertRedirect();
        $this->post(self::INVOICES, $this->record('30000', '2026-11-24'))->assertRedirect(self::INVOICES);
        $this->post(self::BILLS, $this->record('40000', '2026-11-28'))->assertRedirect(self::BILLS);
        $this->get('/dashboard')->assertOk()->assertSee('₹30,000')->assertSee('₹40,000');
        Http::assertNothingSent();

        $url = route('months.analyze', $owner->businessProfile->months()->sole());
        $this->post($url)->assertOk()->assertSee('Follow up on overdue invoices.');
        $this->post($url)->assertOk()->assertSee('AI analysis is unavailable')->assertSee('₹30,000')->assertSee('₹40,000');
        $this->get('/dashboard')->assertOk()->assertSee('₹30,000')->assertSee('₹40,000');
        Http::assertSentCount(2);
        foreach (Http::recorded() as [$request]) {
            $this->assertAggregatePrompt($request);
        }
    }

    private function assertAggregatePrompt(Request $request): void
    {
        $prompt = $request['contents'][0]['parts'][0]['text'];
        $this->assertStringContainsString("Historical cash flow for September 2026:\nOpening cash balance: ₹100", $prompt);
        $this->assertStringContainsString(
            "Current unpaid payment records:\nOverdue customer invoices (Due before 2026-11-25 (UTC)): 1 unpaid, total ₹30,000\n"
                .'Supplier bills due in the next 7 days (Due 2026-11-25 through 2026-12-01, inclusive (UTC)): 1 unpaid, total ₹40,000'."\n\nFindings in priority order:\n",
            $prompt
        );
        foreach (['Private party', 'Private reference', '2026-11-24', '2026-11-28'] as $privateValue) {
            $this->assertStringNotContainsString($privateValue, $prompt);
        }
    }

    private function record(string $amount, string $date): array
    {
        return ['party_name' => 'Private party', 'reference_number' => 'Private reference', 'amount' => $amount, 'due_date' => $date];
    }

    private function owner(string $name): User
    {
        $owner = User::create(['name' => $name, 'email' => "$name@example.test", 'password' => 'unused-test-password']);
        $owner->businessProfile()->create([
            'business_name' => 'Demo Textiles', 'state' => 'Maharashtra', 'sector' => 'Manufacturing', 'udyam_status' => 'Registered',
        ]);

        return $owner;
    }
}
