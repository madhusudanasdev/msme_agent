<?php

namespace App\Services;

class GeminiCashFlowAnalysis
{
    public function __construct(private GeminiClient $gemini) {}

    public function explain(array $figures): ?string
    {
        $prompt = <<<'PROMPT'
            Explain this month's cash flow for a small business owner in plain English.
            Use one short paragraph followed by exactly two numbered, practical working capital suggestions tied to the figures.
            The amounts are in INR. Treat outstanding invoices and bills as unpaid and separate from cash received and paid.
            Use only the figures provided. Do not invent due dates, payment commitments, or other business details.
            Return plain text without Markdown formatting.

            PROMPT;

        return $this->generate($prompt, $figures);
    }

    public function plan(array $figures, array $findings, string $month, array $currentPayments): ?string
    {
        $prompt = <<<'PROMPT'
            Explain this month's cash flow for a small business owner in one short, plain-English paragraph.
            Then give a working capital action plan with up to three numbered actions in priority order.
            Use the findings in their given priority order. For each action, explain what to do and why it fits the month's figures.
            If a closing cash shortfall and negative net cash flow are both present, explain both facts and combine any overlapping action.
            If the historical checks and current obligations show no issues, suggest one simple routine follow-up.
            The amounts are in INR. Treat outstanding invoices and bills as unpaid and separate from cash received and paid.
            Distinguish current unpaid obligations from the selected month’s historical cash flow. Keep their totals separate and tie suggested actions to the supplied figures.
            Use only the figures and findings below. Do not invent due dates, payment promises, forecast figures, or other business details.
            Return plain text without Markdown formatting.
            PROMPT;

        $findingsText = $findings === [] ? 'These checks found no issues for the month.' : '- '.implode("\n- ", $findings);

        $historical = $this->figureLines($figures);
        $current = [];
        foreach ($currentPayments as $label => $summary) {
            $current[] = "$label ({$summary['dates']}): {$summary['count']} unpaid, total {$summary['total']}";
        }

        return $this->gemini->generate(
            $prompt."\n\nCurrent unpaid payment records:\n".implode("\n", $current)
            ."\n\nFindings in priority order:\n".$findingsText
            ."\n\nHistorical cash flow for {$month}:\n".implode("\n", $historical)
        );
    }

    public function compare(string $earlierLabel, string $laterLabel, array $rows): ?string
    {
        $prompt = <<<'PROMPT'
            Explain the biggest changes between these two saved cash-flow months in one short paragraph in plain English for a small business owner.
            Suggest up to two practical checks tied to the figures.
            All amounts are in INR. Each change is the later amount minus the earlier amount. An increase in cash paid means payments increased.
            Keep outstanding customer invoices and supplier bills separate from cash-flow totals.
            Use only the comparison below. Do not assume expense categories, causes, invoice due dates, or future results from these monthly totals.
            Return plain text without Markdown formatting.
            PROMPT;

        $lines = ["Earlier month: $earlierLabel", "Later month: $laterLabel", 'Metric | Earlier amount | Later amount | Change'];
        foreach ($rows as $label => $row) {
            $lines[] = "$label | {$row['earlier']} | {$row['later']} | {$row['change']}";
        }

        return $this->gemini->generate($prompt."\n\n".implode("\n", $lines));
    }

    private function generate(string $prompt, array $figures): ?string
    {
        return $this->gemini->generate($prompt."\n".implode("\n", $this->figureLines($figures)));
    }

    private function figureLines(array $figures): array
    {
        $lines = [];
        foreach ($figures as $label => $amount) {
            $lines[] = "$label: $amount";
        }

        return $lines;
    }
}
