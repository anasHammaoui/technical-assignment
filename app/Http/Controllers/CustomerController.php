<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use Illuminate\Http\JsonResponse;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
    ) {}

    /**
     * Persist a customer created from the "add customer" modal and return JSON
     * so the invoice form can append it to the dropdown without a page reload.
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = $this->customers->create($request->validated());

        return response()->json([
            'customer' => $customer->only(['id', 'name', 'phone', 'email', 'address']),
        ], 201);
    }
}
