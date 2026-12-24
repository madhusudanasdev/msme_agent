<?php

namespace App\Models;

enum PaymentRecordType: string
{
    case CustomerInvoice = 'customer-invoices';
    case SupplierBill = 'supplier-bills';

    public function label(): string
    {
        return match ($this) {
            self::CustomerInvoice => 'Customer invoice',
            self::SupplierBill => 'Supplier bill',
        };
    }

    public function partyLabel(): string
    {
        return match ($this) {
            self::CustomerInvoice => 'Customer name',
            self::SupplierBill => 'Supplier name',
        };
    }
}
