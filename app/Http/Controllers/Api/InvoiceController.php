<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Jobs\SendInvoiceNotification;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Invoice::query()->with(['customer', 'contract']);

        if ($request->has('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->has('from_date')) {
            $query->where('issue_date', '>=', $request->input('from_date'));
        }

        if ($request->has('to_date')) {
            $query->where('issue_date', '<=', $request->input('to_date'));
        }

        $sortBy = $request->input('sort_by', 'created_at');
        $sortDir = $request->input('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);

        $invoices = $query->paginate($request->input('per_page', 15));

        return InvoiceResource::collection($invoices);
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $invoice = DB::transaction(function () use ($request) {
            $invoice = Invoice::create($request->safe()->except('items'));

            if ($request->has('items')) {
                foreach ($request->input('items') as $itemData) {
                    $invoice->items()->create($itemData);
                }
            }

            return $invoice;
        });

        $invoice->load(['customer', 'contract', 'items']);

        return response()->json([
            'message' => 'Invoice created successfully',
            'data' => new InvoiceResource($invoice),
        ], 201);
    }

    public function show(Invoice $invoice): InvoiceResource
    {
        $invoice->load(['customer', 'contract', 'items']);

        return new InvoiceResource($invoice);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): JsonResponse
    {
        $invoice->update($request->validated());
        $invoice->load(['customer', 'contract', 'items']);

        return response()->json([
            'message' => 'Invoice updated successfully',
            'data' => new InvoiceResource($invoice),
        ]);
    }

    public function destroy(Invoice $invoice): JsonResponse
    {
        $invoice->delete();

        return response()->json([
            'message' => 'Invoice deleted successfully',
        ]);
    }

    public function send(Invoice $invoice): JsonResponse
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            return response()->json([
                'message' => 'Only draft invoices can be sent',
            ], 422);
        }

        $invoice->update(['status' => InvoiceStatus::Sent]);

        SendInvoiceNotification::dispatch($invoice);

        return response()->json([
            'message' => 'Invoice queued for sending',
            'data' => new InvoiceResource($invoice->fresh()),
        ]);
    }
}
