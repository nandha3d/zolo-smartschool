<?php

namespace App\Services\ControlPlane;

use App\Models\ControlPlane\GstInvoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GstInvoiceService
{
    public function calculateGstSplit(int $subtotalPaise, string $sellerStateCode, string $buyerStateCode, int $gstRateBps = 1800): array
    {
        $totalTax = (int) round(($subtotalPaise * $gstRateBps) / 10000);
        $isIntraState = strtoupper(trim($sellerStateCode)) === strtoupper(trim($buyerStateCode));

        if ($isIntraState) {
            $cgst = intdiv($totalTax, 2);
            $sgst = $totalTax - $cgst;
            $igst = 0;
        } else {
            $cgst = 0;
            $sgst = 0;
            $igst = $totalTax;
        }

        return [
            'subtotal_paise' => $subtotalPaise,
            'cgst_paise' => $cgst,
            'sgst_paise' => $sgst,
            'igst_paise' => $igst,
            'total_paise' => $subtotalPaise + $cgst + $sgst + $igst,
        ];
    }

    public function issueInvoice(array $params): GstInvoice
    {
        return DB::connection('mysql')->transaction(function () use ($params) {
            $issuedAt = isset($params['issued_at']) ? Carbon::parse($params['issued_at']) : now();
            $fy = $this->financialYearLabel($issuedAt);
            $prefix = ($params['invoice_type'] ?? 'tax_invoice') === 'credit_note' ? 'ZOLO-CN' : 'ZOLO';

            $lastCount = GstInvoice::where('invoice_number', 'like', "{$prefix}/{$fy}/%")
                ->lockForUpdate()
                ->count();
            $seq = str_pad((string) ($lastCount + 1), 5, '0', STR_PAD_LEFT);
            $invoiceNumber = "{$prefix}/{$fy}/{$seq}";

            $sellerState = substr((string) ($params['seller_gstin'] ?? '33AAACZ0000A1Z5'), 0, 2);
            $buyerState = (string) ($params['buyer_state_code'] ?? $sellerState);
            $split = $this->calculateGstSplit(
                (int) $params['subtotal_paise'],
                $sellerState,
                $buyerState,
                (int) ($params['gst_rate_bps'] ?? 1800)
            );

            return GstInvoice::create([
                'invoice_number' => $invoiceNumber,
                'invoice_type' => $params['invoice_type'] ?? 'tax_invoice',
                'parent_invoice_id' => $params['parent_invoice_id'] ?? null,
                'school_id' => $params['school_id'],
                'tenant_subscription_id' => $params['tenant_subscription_id'] ?? null,
                'payment_transaction_id' => $params['payment_transaction_id'] ?? null,
                'seller_gstin' => $params['seller_gstin'] ?? '33AAACZ0000A1Z5',
                'buyer_gstin' => $params['buyer_gstin'] ?? null,
                'buyer_state_code' => $buyerState,
                'place_of_supply' => $buyerState,
                'sac_code' => $params['sac_code'] ?? '998314',
                'subtotal_paise' => $split['subtotal_paise'],
                'cgst_paise' => $split['cgst_paise'],
                'sgst_paise' => $split['sgst_paise'],
                'igst_paise' => $split['igst_paise'],
                'total_paise' => $split['total_paise'],
                'issued_at' => $issuedAt,
            ]);
        });
    }

    public function exportGstr1Csv(Carbon $from, Carbon $to): string
    {
        $invoices = GstInvoice::with('school')
            ->whereBetween('issued_at', [$from->startOfDay(), $to->endOfDay()])
            ->orderBy('issued_at')
            ->get();

        $rows = ["Invoice Number,Type,Issued Date,School,Buyer GSTIN,Place of Supply,SAC,Taxable Value (INR),CGST (INR),SGST (INR),IGST (INR),Total (INR)"];
        foreach ($invoices as $inv) {
            $rows[] = implode(',', [
                $inv->invoice_number,
                $inv->invoice_type,
                $inv->issued_at->format('Y-m-d'),
                '"' . str_replace('"', '""', $inv->school?->name ?? "School #{$inv->school_id}") . '"',
                $inv->buyer_gstin ?: 'UNREGISTERED',
                $inv->place_of_supply,
                $inv->sac_code,
                number_format($inv->subtotal_paise / 100, 2, '.', ''),
                number_format($inv->cgst_paise / 100, 2, '.', ''),
                number_format($inv->sgst_paise / 100, 2, '.', ''),
                number_format($inv->igst_paise / 100, 2, '.', ''),
                number_format($inv->total_paise / 100, 2, '.', ''),
            ]);
        }

        return implode("\n", $rows);
    }

    private function financialYearLabel(Carbon $date): string
    {
        $year = $date->month >= 4 ? $date->year : $date->year - 1;
        $nextShort = substr((string) ($year + 1), -2);
        return "{$year}-{$nextShort}";
    }
}
