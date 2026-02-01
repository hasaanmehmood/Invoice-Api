<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Services\InvoiceService;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $service) {}

    public function index()
    {
        return response()->json($this->service->all());
    }

    public function store(StoreInvoiceRequest $request)
    {
        return response()->json([
            'data' => $this->service->create($request->validated())
        ], 201);
    }

    public function show(string $id)
    {
        $invoice = $this->service->find($id);

        if (!$invoice) {
            return response()->json([
                'message' => 'Invoice not found'
            ], 404);
        }

        return response()->json([
            'data' => $invoice
        ]);
    }

    public function update(UpdateInvoiceRequest $request, string $id)
    {
        $invoice = $this->service->find($id);

        if (!$invoice) {
            return response()->json([
                'message' => 'Invoice not found'
            ], 404);
        }

        return response()->json([
            'data' => $this->service->update($invoice, $request->validated())
        ]);
    }

    public function destroy(string $id)
    {
        $invoice = $this->service->find($id);

        if (!$invoice) {
            return response()->json([
                'message' => 'Invoice not found'
            ], 404);
        }

        $this->service->delete($invoice);

        return response()->json([
            'message' => 'Invoice deleted successfully'
        ]);
    }
}
