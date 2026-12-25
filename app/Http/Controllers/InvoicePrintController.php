<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Visit;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoicePrintController extends Controller
{
    public function __invoke(Request $request, Invoice $invoice): Response
    {
        abort_unless($request->user()->hasPermissionTo('billing.view'), 403);
        abort_unless($invoice->facility_id === $request->user()->facility_id
            && $invoice->branch_id === $request->session()->get('branch_id')
            && $invoice->payer?->type === 'sponsor', 404);
        $visit = Visit::query()->with(['patient', 'branch'])->findOrFail($invoice->visit_id);
        $items = $invoice->items()->where('status', 'active')->get();

        return Inertia::render('billing/invoice-print', [
            'invoice' => [
                'number' => $invoice->invoice_number,
                'claim_id' => $invoice->claim_id,
                'member_number' => $invoice->member_number,
                'issued_at' => $invoice->issued_at?->toIso8601String(),
                'currency' => $invoice->currency,
                'total' => $invoice->total_amount,
                'status' => $invoice->status,
            ],
            'facility' => Facility::query()->whereKey($invoice->facility_id)->value('name'),
            'branch' => $visit->branch->name,
            'insurer' => $invoice->payer->name,
            'patient' => ['name' => $visit->patient->name, 'number' => $visit->patient->patient_number],
            'items' => $items->map(fn (InvoiceItem $item): array => [
                'id' => $item->id,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total' => $item->total_amount,
            ]),
        ]);
    }
}
