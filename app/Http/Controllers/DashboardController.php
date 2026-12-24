<?php

namespace App\Http\Controllers;

use App\Models\MonthlyCashFlow;
use App\Services\CashFlowAmounts;
use App\Services\CurrentPaymentSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CashFlowAmounts $money, CurrentPaymentSummary $payments): View
    {
        $profile = $request->user()->businessProfile;
        if ($profile === null) {
            return view('dashboard', ['profile' => null]);
        }

        $months = $profile->months()->orderByDesc('month')->get(['id', 'month']);
        $monthId = $request->query('month');
        $selected = $months->first();

        if ($monthId !== null) {
            abort_unless(is_string($monthId), 404);
            $selected = $months->first(fn (MonthlyCashFlow $month) => (string) $month->getKey() === $monthId);
            abort_if($selected === null, 404);
        }

        $entry = null;
        $summary = $findings = [];
        if ($selected !== null) {
            $entry = $profile->months()->findOrFail($selected->getKey());
            $paise = $entry->only(array_keys(CashFlowAmounts::FIELDS));
            [, $summary] = $money->summarize($paise);
            $findings = $money->findings($paise);
        }

        return view('dashboard', [
            'profile' => $profile,
            'months' => $months,
            'currentPayments' => $payments->forProfile($profile),
            'entry' => $entry,
            'summary' => $summary,
            'findings' => $findings,
        ]);
    }
}
