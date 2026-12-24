<?php

namespace App\Http\Controllers;

use App\Models\PaymentRecord;
use App\Models\PaymentRecordType;
use App\Services\CashFlowAmounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentRecordController extends Controller
{
    public function __construct(private CashFlowAmounts $money) {}

    public function index(Request $request, PaymentRecordType $type): View|RedirectResponse
    {
        $profile = $request->user()->businessProfile;
        if ($profile === null) {
            return $this->profileRequired();
        }

        $columns = [
            'party_name' => $type->partyLabel(),
            'reference_number' => 'Reference number',
            'amount_paise' => 'Recorded amount',
            'due_date' => 'Due date',
            'status' => 'Status',
        ];
        $sort = $request->query('sort');
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';
        if (! is_string($sort) || ! isset($columns[$sort])) {
            $sort = 'due_date';
            $direction = 'asc';
        }

        $records = $profile->paymentRecords()->where('type', $type->value)
            // MySQL sorts ENUM values by declaration order. Sort the visible status alphabetically.
            ->orderBy($sort === 'status' ? DB::raw('CAST(status AS CHAR)') : $sort, $direction)
            ->orderBy('id')
            ->paginate(25)->appends(compact('sort', 'direction'));

        return view('payments.index', compact('type', 'records', 'columns', 'sort', 'direction') + ['money' => $this->money]);
    }

    public function create(Request $request, PaymentRecordType $type): View|RedirectResponse
    {
        if ($request->user()->businessProfile === null) {
            return $this->profileRequired();
        }

        return view('payments.form', ['type' => $type]);
    }

    public function store(Request $request, PaymentRecordType $type): RedirectResponse
    {
        $profile = $request->user()->businessProfile;
        if ($profile === null) {
            return $this->profileRequired();
        }

        $profile->paymentRecords()->create(['type' => $type->value] + $this->validatedRecord($request));

        return redirect()->route('payments.index', $type->value)->with('status', $type->label().' saved.');
    }

    public function edit(Request $request, PaymentRecordType $type, string $record): View
    {
        $entry = $this->ownedRecord($request, $type, $record);
        $amount = $this->money->toInput([$entry->amount_paise])[0];

        return view('payments.form', compact('type', 'entry', 'amount'));
    }

    public function update(Request $request, PaymentRecordType $type, string $record): RedirectResponse
    {
        $entry = $this->ownedRecord($request, $type, $record);
        $entry->update($this->validatedRecord($request));

        return redirect()->route('payments.index', $type->value)->with('status', $type->label().' updated.');
    }

    public function markPaid(Request $request, PaymentRecordType $type, string $record): RedirectResponse
    {
        $entry = $this->ownedRecord($request, $type, $record);
        $entry->status = PaymentRecord::PAID;
        $entry->save();

        return redirect()->route('payments.index', $type->value)->with('status', $type->label().' marked as paid.');
    }

    public function markUnpaid(Request $request, PaymentRecordType $type, string $record): RedirectResponse
    {
        abort_unless($type === PaymentRecordType::SupplierBill, 404);

        $entry = $this->ownedRecord($request, $type, $record);
        $entry->status = PaymentRecord::UNPAID;
        $entry->save();

        return redirect()->route('payments.index', $type->value)->with('status', $type->label().' marked as unpaid.');
    }

    private function ownedRecord(Request $request, PaymentRecordType $type, string $id): PaymentRecord
    {
        $profile = $request->user()->businessProfile;
        abort_if($profile === null, 404);

        return $profile->paymentRecords()->where('type', $type->value)->findOrFail($id);
    }

    private function validatedRecord(Request $request): array
    {
        $data = $request->validate([
            'party_name' => ['required', 'string', 'max:255'],
            'reference_number' => ['required', 'string', 'max:255'],
            'amount' => ['bail', 'required', 'string', 'numeric', 'regex:'.CashFlowAmounts::INPUT_PATTERN, 'gt:0'],
            'due_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
        ], [
            'amount.regex' => 'Enter an amount with up to 12 digits before the decimal and up to 2 after it.',
        ]);

        $data['amount_paise'] = $this->money->toPaise($data['amount']);
        unset($data['amount']);

        return $data;
    }

    private function profileRequired(): RedirectResponse
    {
        return redirect()->route('profile.edit')->with('status', 'Save a business profile to track invoices and bills.');
    }
}
