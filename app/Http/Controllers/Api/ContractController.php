<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\UpdateContractRequest;
use App\Http\Resources\ContractResource;
use App\Models\Contract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ContractController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Contract::query()->with('customer');

        if ($request->has('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $sortBy = $request->input('sort_by', 'created_at');
        $sortDir = $request->input('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);

        $contracts = $query->paginate($request->input('per_page', 15));

        return ContractResource::collection($contracts);
    }

    public function store(StoreContractRequest $request): JsonResponse
    {
        $contract = Contract::create($request->validated());
        $contract->load('customer');

        return response()->json([
            'message' => 'Contract created successfully',
            'data' => new ContractResource($contract),
        ], 201);
    }

    public function show(Contract $contract): ContractResource
    {
        $contract->load(['customer', 'invoices']);

        return new ContractResource($contract);
    }

    public function update(UpdateContractRequest $request, Contract $contract): JsonResponse
    {
        $contract->update($request->validated());
        $contract->load('customer');

        return response()->json([
            'message' => 'Contract updated successfully',
            'data' => new ContractResource($contract),
        ]);
    }

    public function destroy(Contract $contract): JsonResponse
    {
        $contract->delete();

        return response()->json([
            'message' => 'Contract deleted successfully',
        ]);
    }
}
