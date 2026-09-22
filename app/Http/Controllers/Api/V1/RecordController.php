<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRecordRequest;
use App\Http\Requests\Api\V1\UpdateRecordRequest;
use App\Http\Resources\Api\V1\RecordResource;
use App\Models\App;
use App\Models\Collection;
use App\Models\Record;
use App\Models\User;
use App\Visibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class RecordController extends Controller
{
    public function index(
        Request $request,
        string $appId,
        string $collectionSlug,
    ): JsonResponse {
        $validated = $request->validate([
            'type' => ['sometimes', 'string', 'max:100'],
            'slug' => ['sometimes', 'string', 'max:100'],
            'visibility' => ['sometimes', Rule::enum(Visibility::class)],
            'updated_after' => ['sometimes', 'date'],
            'cursor' => ['sometimes', 'uuid'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $owner = $this->owner($request);
        $collection = $this->findOwnedCollection($request, $appId, $collectionSlug);
        $query = $collection->records()->whereBelongsTo($owner, 'owner');

        foreach (['type', 'slug', 'visibility'] as $filter) {
            if (isset($validated[$filter])) {
                $query->where($filter, $validated[$filter]);
            }
        }
        if (isset($validated['updated_after'])) {
            $query->where('updated_at', '>', $validated['updated_after']);
        }
        if (isset($validated['cursor'])) {
            $cursorRecord = $collection->records()
                ->whereBelongsTo($owner, 'owner')
                ->findOrFail($validated['cursor']);
            $query->where(function (Builder $query) use ($cursorRecord): void {
                $query->where('updated_at', '<', $cursorRecord->updated_at)
                    ->orWhere(function (Builder $query) use ($cursorRecord): void {
                        $query->where('updated_at', $cursorRecord->updated_at)
                            ->where('id', '<', $cursorRecord->id);
                    });
            });
        }

        $limit = (int) ($validated['limit'] ?? 50);
        $records = $query->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit($limit + 1)
            ->get();
        $hasMore = $records->count() > $limit;
        $items = $records->take($limit)->values();

        return response()->json([
            'items' => RecordResource::collection($items)->resolve($request),
            'next_cursor' => $hasMore ? $items->last()?->id : null,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(
        StoreRecordRequest $request,
        string $appId,
        string $collectionSlug,
    ): JsonResponse {
        $collection = $this->findOwnedCollection($request, $appId, $collectionSlug);
        $attributes = $request->validated();
        $attributes['attributes'] ??= [];
        $attributes['visibility'] ??= Visibility::Private->value;
        $record = new Record($attributes);
        $record->owner()->associate($this->owner($request));

        try {
            $collection->records()->save($record);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Record slug already exists.');
        }

        return (new RecordResource($record))->response()->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $recordId): RecordResource
    {
        return new RecordResource($this->findOwnedRecord($request, $recordId));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRecordRequest $request, string $recordId): RecordResource
    {
        $record = $this->findOwnedRecord($request, $recordId);

        try {
            $record->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Record slug already exists.');
        }

        return new RecordResource($record->refresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $recordId): Response
    {
        $this->findOwnedRecord($request, $recordId)->delete();

        return response()->noContent();
    }

    private function findOwnedRecord(Request $request, string $recordId): Record
    {
        return Record::query()
            ->whereBelongsTo($this->owner($request), 'owner')
            ->findOrFail($recordId);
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
