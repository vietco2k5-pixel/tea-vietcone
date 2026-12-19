<?php

namespace App\Http\Api\V1\Account;

use App\Domain\Account\Address;
use App\Domain\Account\AddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AddressController
{
    public function __construct(private AddressService $addresses) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return AddressResource::collection(
            Address::where('user_id', $request->user()->id)->orderByDesc('is_default')->orderByDesc('updated_at')->get()
        );
    }

    public function store(AddressRequest $request): JsonResponse
    {
        $address = $this->addresses->create($request->user(), $request->validated());

        return (new AddressResource($address))->response()->setStatusCode(201);
    }

    public function update(AddressRequest $request, Address $address): AddressResource
    {
        Gate::authorize('manage', $address);

        return new AddressResource($this->addresses->update($address, $request->validated()));
    }

    public function destroy(Address $address): Response
    {
        Gate::authorize('manage', $address);
        $this->addresses->delete($address);

        return response()->noContent();
    }

    public function makeDefault(Address $address): AddressResource
    {
        Gate::authorize('manage', $address);
        $this->addresses->setDefault($address);

        return new AddressResource($address->fresh());
    }
}
