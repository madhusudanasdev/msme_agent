<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Http\Request as WebRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CashFlowTest extends TestCase
{
    private const SAMPLE = [
        'opening_cash' => '40000',
        'cash_received' => '200000',
        'cash_paid' => '175000',
        'customer_invoices' => '90000',
        'supplier_bills' => '60000',
    ];

    public function test_post_requires_a_csrf_token(): void
    {
        $this->app->instance('env', 'local');
        Http::fake();

        $this->post('/analyze', self::SAMPLE)->assertStatus(419);

        Http::assertNothingSent();
    }

    public function test_form_keeps_the_application_base_path_without_hardcoding_the_origin(): void
    {
        $request = WebRequest::create('http://example.test/msme/public/', server: [
            'SCRIPT_FILENAME' => '/var/www/msme/public/index.php',
            'SCRIPT_NAME' => '/msme/public/index.php',
        ]);

        $response = $this->app->handle($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('action="/msme/public/analyze#summary-title"', $response->getContent());
    }

    public function test_sample_summary_is_available_without_a_key(): void
    {
        config(['services.gemini.key' => null]);
        Http::fake();
        Log::spy();

        $this->get('/')->assertOk()
            ->assertSee('Load sample data')
            ->assertSee('data-sample="200000"', false)
            ->assertSee('action="/analyze#summary-title"', false);
        $this->post('/analyze', self::SAMPLE)->assertOk()
            ->assertSeeInOrder(['₹25,000', '₹65,000', '₹90,000', '₹60,000'])
            ->assertSee('AI analysis is unavailable')
            ->assertSee('value="200000"', false);

        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')->once()
            ->with('Gemini analysis unavailable', ['category' => 'configuration']);
    }

    public function test_edited_figures_and_negative_decimal_results_are_sent_to_gemini(): void
    {
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-3.8-flash']);
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent';
        Http::preventStrayRequests();
        Http::fake([$url => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Advice <b>as text</b>']]]]],
        ])]);

        $this->post('/analyze', [
            'opening_cash' => '10.01',
            'cash_received' => '20.10',
            'cash_paid' => '40.20',
            'customer_invoices' => '50.25',
            'supplier_bills' => '60.30',
        ])->assertOk()
            ->assertSeeInOrder(['−₹20.10', '−₹10.09', '₹50.25', '₹60.30'])
            ->assertSee('value="20.10"', false)
            ->assertSee('Advice <b>as text</b>')
            ->assertDontSee('<b>as text</b>', false)
            ->assertDontSee('fake-key');

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($url) {
            $this->assertSame($url, $request->url());
            $this->assertSame('POST', $request->method());
            $this->assertTrue($request->hasHeader('x-goog-api-key', 'fake-key'));
            $prompt = $request['contents'][0]['parts'][0]['text'];
            foreach ([
                'Opening cash balance: ₹10.01',
                'Cash received during the month: ₹20.10',
                'Cash paid during the month: ₹40.20',
                'Outstanding customer invoices: ₹50.25',
                'Outstanding supplier bills: ₹60.30',
                'Net cash flow: −₹20.10',
                'Estimated closing cash: −₹10.09',
            ] as $line) {
                $this->assertStringContainsString($line, $prompt);
            }

            return true;
        });
    }

    public function test_invalid_amounts_are_reported_and_values_are_preserved(): void
    {
        Http::fake();
        $this->from('/')->post('/analyze', [
            'opening_cash' => 'too much',
            'cash_received' => '2.123',
            'cash_paid' => '-1',
            'customer_invoices' => '1e4',
            'supplier_bills' => '123.45',
        ])->assertRedirect('/')->assertSessionHasErrors([
            'opening_cash', 'cash_received', 'cash_paid', 'customer_invoices',
        ]);

        $this->get('/')->assertOk()->assertSee('Enter a non-negative amount')
            ->assertSee('value="too much"', false)
            ->assertSee('value="123.45"', false);
        Http::assertNothingSent();
    }

    #[DataProvider('unavailableResponses')]
    public function test_summary_survives_an_unavailable_response(string $failure): void
    {
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'test-model']);
        Log::spy();
        Http::fake([
            'generativelanguage.googleapis.com/*' => match ($failure) {
                'connection' => Http::failedConnection(),
                'http' => Http::response(['error' => 'Private provider error'], 503),
                'empty' => Http::response(['candidates' => [['content' => ['parts' => [['text' => '  ']]]]]]),
            },
        ]);

        $this->post('/analyze', self::SAMPLE)->assertOk()
            ->assertSeeInOrder(['₹25,000', '₹65,000', 'AI analysis is unavailable'])
            ->assertDontSee('Private provider error');

        Log::shouldHaveReceived('warning')->once()->with('Gemini analysis unavailable', match ($failure) {
            'connection' => ['category' => 'connection'],
            'http' => ['category' => 'http_response', 'status' => 503],
            'empty' => ['category' => 'response_parsing', 'status' => 200],
        });
    }

    public static function unavailableResponses(): array
    {
        return [['connection'], ['http'], ['empty']];
    }
}
