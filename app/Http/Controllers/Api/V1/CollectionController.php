<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCollectionRequest;
use App\Http\Requests\Api\V1\UpdateCollectionRequest;
use App\Http\Resources\Api\V1\CollectionResource;
use App\Models\App;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CollectionController extends Controller
{
    public function index(Request $request, string $appId): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'string', 'max:100'],
        ]);
        $query = $this->findOwnedApp($request, $appId)->collections()->orderBy('slug');
        if (isset($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        return CollectionResource::collection($query->get());
    }

    public function store(StoreCollectionRequest $request, string $appId): JsonResponse
    {
        $attributes = $request->validated();
        $attributes['attributes'] ??= [];

        try {
            $collection = $this->findOwnedApp($request, $appId)->collections()->create($attributes);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Collection already exists.');
        }

        return (new CollectionResource($collection))->response()->setStatusCode(201);
    }

    public function show(
        Request $request,
        string $appId,
        string $collectionSlug,
    ): CollectionResource {
        return new CollectionResource(
            $this->findOwnedCollection($request, $appId, $collectionSlug)
        );
    }

    public function update(
        UpdateCollectionRequest $request,
        string $appId,
        string $collectionSlug,
    ): CollectionResource {
        $collection = $this->findOwnedCollection($request, $appId, $collectionSlug);

        try {
            $collection->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Collection slug already exists.');
        }

        return new CollectionResource($collection->refresh());
    }

    public function destroy(
        Request $request,
        string $appId,
        string $collectionSlug,
    ): Response {
        $this->findOwnedCollection($request, $appId, $collectionSlug)->delete();

        return response()->noContent();
    }

    private function findOwnedCollection(
        Request $request,
        string $appId,
        string $collectionSlug,
    ): Collection {
        return $this->findOwnedApp($request, $appId)
            ->collections()
            ->where('slug', $collectionSlug)
            ->firstOrFail();
    }

    private function findOwnedApp(Request $request, string $appId): App
    {
        return $this->owner($request)->apps()->findOrFail($appId);
    }

    private function owner(Request $request): User
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 401);

        return $owner;
    }
}
