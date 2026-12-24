<?php

namespace App\Http\Controllers;

use App\Services\CashFlowAmounts;
use App\Services\GeminiCashFlowAnalysis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MonthlyComparisonController extends Controller
{
    public function __construct(private CashFlowAmounts $money) {}

    public function show(Request $request): View|RedirectResponse
    {
        return $this->comparison($request);
    }

    public function explain(Request $request, GeminiCashFlowAnalysis $gemini): View|RedirectResponse
    {
        return $this->comparison($request, $gemini);
    }

    private function comparison(Request $request, ?GeminiCashFlowAnalysis $gemini = null): View|RedirectResponse
    {
        $profile = $request->user()->businessProfile;
        if ($profile === null) {
            return redirect()->route('profile.edit')->with('status', 'Save a business profile to use monthly history.');
        }

        $months = $profile->months()->orderByDesc('month')->get()->keyBy('id');

        if ($request->isMethod('POST') || $request->hasAny(['earlier', 'later'])) {
            try {
                $monthId = ['required', 'string', 'regex:/\A[1-9][0-9]{0,19}\z/'];
                $selection = $request->validate([
                    'earlier' => $monthId,
                    'later' => [...$monthId, 'different:earlier'],
                ], [], ['earlier' => 'earlier month', 'later' => 'later month']);
                $earlier = $months->get($selection['earlier']);
                $later = $months->get($selection['later']);

                abort_if($earlier === null || $later === null, 404);

                if ($earlier->month >= $later->month) {
                    throw ValidationException::withMessages(['later' => 'Choose a later month that comes after the earlier month.']);
                }
            } catch (ValidationException $exception) {
                throw $exception->redirectTo(route('months.compare'));
            }
        } else {
            if ($months->count() < 2) {
                return view('months.compare', compact('months'));
            }

            [$later, $earlier] = $months->values()->take(2)->all();
        }

        $fields = array_keys(CashFlowAmounts::FIELDS);
        $rows = $this->money->compare($earlier->only($fields), $later->only($fields));
        $earlierLabel = $earlier->month->format('F Y');
        $laterLabel = $later->month->format('F Y');
        $analysis = $gemini?->compare($earlierLabel, $laterLabel, $rows);
        $analyzed = $gemini !== null;

        return view('months.compare', compact('months', 'earlier', 'later', 'earlierLabel', 'laterLabel', 'rows', 'analysis', 'analyzed'));
    }
}
