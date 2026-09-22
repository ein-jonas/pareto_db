<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRecordRequest;
use App\Http\Requests\Admin\UpdateRecordRequest;
use App\Models\App;
use App\Models\Collection;
use App\Models\Record;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RecordController extends Controller
{
    public function store(
        StoreRecordRequest $request,
        string $appId,
        string $collectionId,
    ): RedirectResponse {
        [$app, $collection] = $this->findOwnedCollection($request, $appId, $collectionId);
        $record = new Record($this->recordAttributes($request->validated()));
        $record->owner()->associate($this->owner($request));

        try {
            $collection->records()->save($record);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['slug' => 'Dieser Datensatz-Kurzname existiert bereits.'])->withInput();
        }

        return redirect()
            ->route('admin.collections.show', [$app, $collection])
            ->with('status', 'Datensatz wurde angelegt.');
    }

    public function update(UpdateRecordRequest $request, string $recordId): RedirectResponse
    {
        $record = $this->findOwnedRecord($request, $recordId);

        try {
            $record->update($this->recordAttributes($request->validated()));
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['slug' => 'Dieser Datensatz-Kurzname existiert bereits.'])->withInput();
        }

        return back()->with('status', 'Datensatz wurde gespeichert.');
    }

    public function destroy(Request $request, string $recordId): RedirectResponse
    {
        $this->findOwnedRecord($request, $recordId)->delete();

        return back()->with('status', 'Datensatz wurde gelöscht.');
    }

    /** @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    private function recordAttributes(array $validated): array
    {
        return [
            'type' => $validated['type'],
            'slug' => $validated['slug'] ?? null,
            'visibility' => $validated['visibility'],
            'attributes' => $this->decodeAttributes($validated['attributes_json'] ?? null),
        ];
    }

    /** @return array<string, mixed> */
    private function decodeAttributes(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return array{App, Collection} */
    private function findOwnedCollection(
        Request $request,
        string $appId,
        string $collectionId,
    ): array {
        $app = $this->owner($request)->apps()->findOrFail($appId);
        $collection = $app->collections()->findOrFail($collectionId);

        return [$app, $collection];
    }

    private function findOwnedRecord(Request $request, string $recordId): Record
    {
        return Record::query()
            ->whereBelongsTo($this->owner($request), 'owner')
            ->findOrFail($recordId);
    }

    private function owner(Request $request): User
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 401);

        return $owner;
    }
}
