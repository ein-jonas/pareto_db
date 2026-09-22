<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAppRequest;
use App\Models\App;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AppController extends Controller
{
    public function store(StoreAppRequest $request): RedirectResponse
    {
        $owner = $this->owner($request);

        try {
            $app = $owner->apps()->create($request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['slug' => 'Dieser Kurzname wird bereits verwendet.'])->withInput();
        }

        return redirect()->route('admin.apps.show', $app)->with('status', 'App wurde angelegt.');
    }

    public function show(Request $request, string $appId): View
    {
        $app = $this->findOwnedApp($request, $appId);
        $app->load([
            'collections' => fn ($query) => $query->withCount('records')->orderBy('slug'),
            'grants' => fn ($query) => $query->with('origins')->latest(),
        ]);
        $app->loadSum('files', 'size_bytes');

        return view('admin.apps.show', [
            'app' => $app,
            'storageUsedBytes' => (int) $app->files_sum_size_bytes,
        ]);
    }

    public function destroy(Request $request, string $appId): RedirectResponse
    {
        $this->findOwnedApp($request, $appId)->delete();

        return redirect()->route('home')->with('status', 'App wurde gelöscht.');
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
