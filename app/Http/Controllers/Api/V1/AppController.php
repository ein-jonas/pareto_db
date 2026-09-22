<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreAppRequest;
use App\Http\Requests\Api\V1\UpdateAppRequest;
use App\Http\Resources\Api\V1\AppResource;
use App\Models\App;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AppController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->owner($request)->apps()->orderBy('slug');
        if ($request->attributes->get('datahort_auth_source') === 'grant') {
            $query->whereKey($request->attributes->get('datahort_grant')->app_id);
        }
        $apps = $query->get();

        return AppResource::collection($apps);
    }

    public function store(StoreAppRequest $request): JsonResponse
    {
        abort_if($request->attributes->get('datahort_auth_source') === 'grant', 403);
        try {
            $app = $this->owner($request)->apps()->create($request->validated());
        } catch (UniqueConstraintViolationException) {
            abort(409, 'App slug already exists.');
        }

        return (new AppResource($app))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $appId): AppResource
    {
        return new AppResource($this->findOwnedApp($request, $appId));
    }

    public function update(UpdateAppRequest $request, string $appId): AppResource
    {
        $app = $this->findOwnedApp($request, $appId);
        $app->update($request->validated());

        return new AppResource($app->refresh());
    }

    public function destroy(Request $request, string $appId): Response
    {
        $this->findOwnedApp($request, $appId)->delete();

        return response()->noContent();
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
