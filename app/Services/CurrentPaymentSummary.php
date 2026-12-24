<?php

namespace App\Services;

use App\Models\BusinessProfile;
use App\Models\PaymentRecord;
use App\Models\PaymentRecordType;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class CurrentPaymentSummary
{
    public function __construct(private CashFlowAmounts $money) {}

    public function forProfile(BusinessProfile $profile): array
    {
        $timezone = config('app.timezone');
        $today = Carbon::today($timezone);
        $start = $today->toDateString();
        $end = $today->copy()->addDays(6)->toDateString();
        $unpaid = $profile->paymentRecords()->where('status', PaymentRecord::UNPAID);
        $invoices = (clone $unpaid)->where('type', PaymentRecordType::CustomerInvoice->value)
            ->where('due_date', '<', $start);
        $bills = $unpaid->where('type', PaymentRecordType::SupplierBill->value)
            ->whereBetween('due_date', [$start, $end]);

        return [
            'Overdue customer invoices' => [
                'type' => PaymentRecordType::CustomerInvoice->value,
                'dates' => "Due before {$start} ({$timezone})",
            ] + $this->totals($invoices),
            'Supplier bills due in the next 7 days' => [
                'type' => PaymentRecordType::SupplierBill->value,
                'dates' => "Due {$start} through {$end}, inclusive ({$timezone})",
            ] + $this->totals($bills),
        ];
    }

    private function totals(HasMany $records): array
    {
        $totals = $records->selectRaw('COUNT(*) AS record_count, COALESCE(SUM(amount_paise), 0) AS total_paise')->first();

        return [
            'count' => (int) $totals->record_count,
            'total' => $this->money->formatAmount((int) $totals->total_paise),
        ];
    }
}
