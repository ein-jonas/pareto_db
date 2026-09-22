<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SetupAdminRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SetupAdminController extends Controller
{
    public function show(): View
    {
        $this->ensureSetupIsAvailable();

        return view('auth.setup-admin');
    }

    public function store(SetupAdminRequest $request): RedirectResponse
    {
        $this->ensureSetupIsAvailable();

        $configuredToken = (string) config('datahort.setup_token');
        if (! hash_equals($configuredToken, $request->string('setup_token')->toString())) {
            abort(403, 'Invalid setup token.');
        }

        Cache::lock('datahort:setup-admin', 10)->block(5, function () use ($request): void {
            DB::transaction(function () use ($request): void {
                abort_if(User::query()->exists(), 404);

                $user = User::query()->create([
                    'username' => $request->string('username')->toString(),
                    'password' => $request->string('password')->toString(),
                ]);
                $user->forceFill([
                    'is_active' => true,
                    'is_admin' => true,
                ])->save();
            });
        });

        return to_route('login')->with('status', 'Administrator account created.');
    }

    private function ensureSetupIsAvailable(): void
    {
        abort_if((string) config('datahort.setup_token') === '', 404);
        abort_if(User::query()->exists(), 404);
    }
}
