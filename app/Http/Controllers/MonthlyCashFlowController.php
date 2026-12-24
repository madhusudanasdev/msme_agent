<?php

namespace App\Http\Controllers;

use App\Models\MonthlyCashFlow;
use App\Services\CashFlowAmounts;
use App\Services\CurrentPaymentSummary;
use App\Services\GeminiCashFlowAnalysis;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonthlyCashFlowController extends Controller
{
    public function __construct(private CashFlowAmounts $money, private CurrentPaymentSummary $payments) {}

    public function index(Request $request): View|RedirectResponse
    {
        $profile = $request->user()->businessProfile;
        if ($profile === null) {
            return $this->profileRequired();
        }

        return view('months.index', [
            'profile' => $profile,
            'months' => $profile->months()->orderByDesc('month')->get(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->businessProfile === null) {
            return $this->profileRequired();
        }

        return view('months.form', ['fields' => CashFlowAmounts::FIELDS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $request->user()->businessProfile;
        if ($profile === null) {
            return $this->profileRequired();
        }

        $data = $this->validatedEntry($request);
        $entry = $profile->months()->firstOrCreate(['month' => $data['month']], $data);

        if (! $entry->wasRecentlyCreated) {
            return $this->duplicateMonth($entry);
        }

        return redirect()->route('months.show', $entry)->with('status', 'Month saved.');
    }

    public function show(Request $request, string $month): View
    {
        return $this->monthView($this->ownedEntry($request, $month));
    }

    public function edit(Request $request, string $month): View
    {
        $entry = $this->ownedEntry($request, $month);

        return view('months.form', [
            'entry' => $entry,
            'priorAmounts' => $this->money->toInput($this->amounts($entry)),
            'fields' => CashFlowAmounts::FIELDS,
        ]);
    }

    public function update(Request $request, string $month): RedirectResponse
    {
        $entry = $this->ownedEntry($request, $month);
        $data = $this->validatedEntry($request);

        try {
            $entry->update($data);
        } catch (UniqueConstraintViolationException) {
            $existing = $request->user()->businessProfile->months()->where('month', $data['month'])->firstOrFail();

            return $this->duplicateMonth($existing);
        }

        return redirect()->route('months.show', $entry)->with('status', 'Month updated.');
    }

    public function analyze(Request $request, string $month, GeminiCashFlowAnalysis $gemini): View
    {
        return $this->monthView($this->ownedEntry($request, $month), $gemini);
    }

    private function monthView(MonthlyCashFlow $entry, ?GeminiCashFlowAnalysis $gemini = null): View
    {
        $paise = $this->amounts($entry);
        [$figures, $summary] = $this->money->summarize($paise);
        $findings = $this->money->findings($paise);
        $currentPayments = null;
        $analysis = null;
        if ($gemini !== null) {
            $currentPayments = $this->payments->forProfile($entry->businessProfile);
            $analysis = $gemini->plan($figures + $summary, $findings, $entry->month->format('F Y'), $currentPayments);
        }
        $analyzed = $gemini !== null;

        return view('months.show', compact('entry', 'figures', 'summary', 'findings', 'analysis', 'analyzed', 'currentPayments'));
    }

    private function ownedEntry(Request $request, string $id): MonthlyCashFlow
    {
        $profile = $request->user()->businessProfile;
        abort_if($profile === null, 404);

        return $profile->months()->findOrFail($id);
    }

    private function validatedEntry(Request $request): array
    {
        $month = $request->validate(['month' => [
            'bail', 'required', 'string', 'regex:/\A[1-9][0-9]{3}-(0[1-9]|1[0-2])\z/',
        ]], ['month.regex' => 'Enter a valid month and a four-digit year (YYYY-MM).']);

        return ['month' => $month['month'].'-01'] + array_map($this->money->toPaise(...), $this->money->validate($request));
    }

    private function amounts(MonthlyCashFlow $entry): array
    {
        return $entry->only(array_keys(CashFlowAmounts::FIELDS));
    }

    private function duplicateMonth(MonthlyCashFlow $entry): RedirectResponse
    {
        return redirect()->route('months.edit', $entry)->with('status', 'This month already exists. Edit the saved entry below.');
    }

    private function profileRequired(): RedirectResponse
    {
        return redirect()->route('profile.edit')->with('status', 'Save a business profile to use monthly history.');
    }
}
