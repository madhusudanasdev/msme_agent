<?php

namespace App\Services;

use Illuminate\Http\Request;

class CashFlowAmounts
{
    public const INPUT_PATTERN = '/\A[0-9]{1,12}(?:\.[0-9]{1,2})?\z/';

    public const FIELDS = [
        'opening_cash' => ['Opening cash balance', 40000],
        'cash_received' => ['Cash received during the month', 200000],
        'cash_paid' => ['Cash paid during the month', 175000],
        'customer_invoices' => ['Outstanding customer invoices', 90000],
        'supplier_bills' => ['Outstanding supplier bills', 60000],
    ];

    public function validate(Request $request): array
    {
        $rules = array_fill_keys(array_keys(self::FIELDS), [
            'bail', 'required', 'string', 'regex:'.self::INPUT_PATTERN,
        ]);
        $labels = array_map(fn (array $field) => strtolower($field[0]), self::FIELDS);

        return $request->validate($rules, [
            'regex' => 'Enter a non-negative amount with up to 12 digits before the decimal and up to 2 after it.',
        ], $labels);
    }

    public function toInput(array $paise): array
    {
        return array_map(fn (int $amount) => sprintf('%d.%02d', intdiv($amount, 100), $amount % 100), $paise);
    }

    public function summarize(array $paise): array
    {
        [$net, $closing] = $this->totals($paise);

        $figures = [];
        foreach (self::FIELDS as $name => [$label]) {
            $figures[$label] = $this->formatAmount($paise[$name]);
        }

        return [$figures, [
            'Net cash flow' => $this->formatAmount($net),
            'Estimated closing cash' => $this->formatAmount($closing),
            'Outstanding customer invoices' => $figures['Outstanding customer invoices'],
            'Outstanding supplier bills' => $figures['Outstanding supplier bills'],
        ]];
    }

    public function findings(array $paise): array
    {
        [$net, $closing] = $this->totals($paise);
        $findings = [];

        if ($closing < 0) {
            $shortfall = $this->formatAmount(-$closing);
            $findings[] = "Estimated closing cash is short by {$shortfall}.";
        }

        if ($net < 0) {
            $gap = $this->formatAmount(-$net);
            $findings[] = "The business paid {$gap} more than it received this month.";
        }

        if ($paise['customer_invoices'] > 0) {
            $invoices = $this->formatAmount($paise['customer_invoices']);
            $findings[] = "Outstanding customer invoices total {$invoices}. Check which invoices are due. Due dates are unknown.";
        }

        if ($paise['supplier_bills'] > 0) {
            $bills = $this->formatAmount($paise['supplier_bills']);
            $findings[] = "Outstanding supplier bills total {$bills}. Review upcoming payment dates. Due dates are unknown.";
        }

        return $findings;
    }

    public function compare(array $earlier, array $later): array
    {
        [$earlierNet, $earlierClosing] = $this->totals($earlier);
        [$laterNet, $laterClosing] = $this->totals($later);

        $metrics = [
            'Cash received' => [$earlier['cash_received'], $later['cash_received']],
            'Cash paid' => [$earlier['cash_paid'], $later['cash_paid']],
            'Net cash flow' => [$earlierNet, $laterNet],
            'Estimated closing cash' => [$earlierClosing, $laterClosing],
            self::FIELDS['customer_invoices'][0] => [$earlier['customer_invoices'], $later['customer_invoices']],
            self::FIELDS['supplier_bills'][0] => [$earlier['supplier_bills'], $later['supplier_bills']],
        ];

        $rows = [];
        foreach ($metrics as $label => [$before, $after]) {
            $change = $after - $before;
            $rows[$label] = [
                'earlier' => $this->formatAmount($before),
                'later' => $this->formatAmount($after),
                'change' => ($change > 0 ? '+' : '').$this->formatAmount($change),
            ];
        }

        return $rows;
    }

    public function toPaise(string $amount): int
    {
        [$rupees, $paise] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $rupees * 100 + (int) str_pad($paise, 2, '0');
    }

    private function totals(array $paise): array
    {
        $net = $paise['cash_received'] - $paise['cash_paid'];

        return [$net, $paise['opening_cash'] + $net];
    }

    public function formatAmount(int $amount): string
    {
        $absolute = abs($amount);
        $rupees = (string) intdiv($absolute, 100);
        $grouped = preg_replace('/\B(?=(?:[0-9]{2})*[0-9]{3}\z)/', ',', $rupees);
        $paise = $absolute % 100;
        $fraction = $paise === 0 ? '' : sprintf('.%02d', $paise);

        return ($amount < 0 ? '−' : '').'₹'.$grouped.$fraction;
    }
}
