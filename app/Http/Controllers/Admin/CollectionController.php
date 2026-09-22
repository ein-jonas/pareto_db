<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCollectionRequest;
use App\Models\App;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function store(StoreCollectionRequest $request, string $appId): RedirectResponse
    {
        $app = $this->findOwnedApp($request, $appId);
        $validated = $request->validated();

        try {
            $collection = $app->collections()->create([
                'slug' => $validated['slug'],
                'type' => $validated['type'],
                'attributes' => $this->decodeAttributes($validated['attributes_json'] ?? null),
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['slug' => 'Diese Collection existiert bereits.'])->withInput();
        }

        return redirect()
            ->route('admin.collections.show', [$app, $collection])
            ->with('status', 'Collection wurde angelegt.');
    }

    public function show(Request $request, string $appId, string $collectionId): View
    {
        $app = $this->findOwnedApp($request, $appId);
        $collection = $app->collections()->findOrFail($collectionId);
        $records = $collection->records()
            ->whereBelongsTo($this->owner($request), 'owner')
            ->latest('updated_at')
            ->paginate(25);

        return view('admin.collections.show', compact('app', 'collection', 'records'));
    }

    public function destroy(Request $request, string $appId, string $collectionId): RedirectResponse
    {
        $app = $this->findOwnedApp($request, $appId);
        $app->collections()->findOrFail($collectionId)->delete();

        return redirect()->route('admin.apps.show', $app)->with('status', 'Collection wurde gelöscht.');
    }

    /** @return array<string, mixed> */
    private function decodeAttributes(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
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
