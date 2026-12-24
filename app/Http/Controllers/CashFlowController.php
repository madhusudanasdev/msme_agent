<?php

namespace App\Http\Controllers;

use App\Services\CashFlowAmounts;
use App\Services\GeminiCashFlowAnalysis;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashFlowController extends Controller
{
    public function show(): View
    {
        return view('cash-flow', ['fields' => CashFlowAmounts::FIELDS]);
    }

    public function analyze(Request $request, CashFlowAmounts $money, GeminiCashFlowAnalysis $gemini): View
    {
        $amounts = $money->validate($request);
        [$figures, $summary] = $money->summarize(array_map($money->toPaise(...), $amounts));

        return view('cash-flow', [
            'fields' => CashFlowAmounts::FIELDS,
            'amounts' => $amounts,
            'summary' => $summary,
            'analysis' => $gemini->explain($figures + $summary),
        ]);
    }
}
