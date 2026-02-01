<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceService
{
    public function create(array $data): Invoice
    {
        return DB::transaction(function () use ($data) {
            $subtotal = collect($data['items'])
                ->sum(fn ($item) => $item['quantity'] * $item['unit_price']);

            $tax = $data['tax'] ?? 0;
            $total = $subtotal + $tax;

            $invoice = Invoice::create([
                'invoice_number' => 'INV-' . strtoupper(Str::random(8)),
                'customer_id'    => $data['customer_id'],
                'subtotal'       => $subtotal,
                'tax'            => $tax,
                'total'          => $total,
                'currency'       => $data['currency'] ?? 'USD',
                'status'         => 'draft',
            ]);

            $invoice->items()->createMany(
                collect($data['items'])->map(fn ($item) => [
                    'description' => $item['description'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['unit_price'],
                    'line_total'  => $item['quantity'] * $item['unit_price'],
                ])->toArray()
            );

            return $invoice->load('items');
        });
    }

    public function find(string $id): ?Invoice
    {
        return Invoice::with('items')->find($id);
    }

    public function all()
    {
        return Invoice::with('items')->latest()->paginate(15);
    }

    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice->update([
                'customer_id' => $data['customer_id'] ?? $invoice->customer_id,
                'tax'         => $data['tax'] ?? $invoice->tax,
                'currency'    => $data['currency'] ?? $invoice->currency,
                'status'      => $data['status'] ?? $invoice->status,
            ]);

            if (isset($data['items'])) {
                $invoice->items()->delete();

                $subtotal = collect($data['items'])
                    ->sum(fn ($item) => $item['quantity'] * $item['unit_price']);

                $invoice->update([
                    'subtotal' => $subtotal,
                    'total'    => $subtotal + $invoice->tax,
                ]);

                $invoice->items()->createMany(
                    collect($data['items'])->map(fn ($item) => [
                        'description' => $item['description'],
                        'quantity'    => $item['quantity'],
                        'unit_price'  => $item['unit_price'],
                        'line_total'  => $item['quantity'] * $item['unit_price'],
                    ])->toArray()
                );
            }

            return $invoice->load('items');
        });
    }

    public function delete(Invoice $invoice): bool
    {
        return $invoice->delete();
    }
}
