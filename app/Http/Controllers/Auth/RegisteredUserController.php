<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration page.
     */
    public function create(): Response
    {
        return Inertia::render('auth/register', [
            'isFirstAccount' => User::query()->doesntExist(),
            'drivers' => Driver::query()->orderBy('driver_name')->get(['id', 'driver_name']),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['nullable', Rule::in(['admin', 'driver'])],
            'driver_id' => [
                'nullable',
                'required_if:role,driver',
                'integer',
                Rule::exists('drivers', 'id'),
                Rule::unique('users', 'driver_id'),
            ],
        ]);

        $user = DB::transaction(function () use ($request) {
            DB::table('registration_locks')->insertOrIgnore(['id' => 1]);
            DB::table('registration_locks')
                ->where('id', 1)
                ->lockForUpdate()
                ->firstOrFail();

            $isFirstAccount = User::query()->doesntExist();
            $requestedRole = $request->input('role');

            if (! $isFirstAccount && $requestedRole !== 'driver') {
                throw ValidationException::withMessages([
                    'role' => 'Only Driver accounts can register after the first Admin account.',
                ]);
            }

            $driverId = null;
            if (! $isFirstAccount) {
                $driver = Driver::query()
                    ->lockForUpdate()
                    ->find($request->input('driver_id'));

                if ($driver === null || User::query()->where('driver_id', $driver->id)->exists()) {
                    throw ValidationException::withMessages([
                        'driver_id' => 'Select an available driver profile.',
                    ]);
                }

                $driverId = $driver->id;
            }

            return User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $isFirstAccount ? 'admin' : $requestedRole,
                'driver_id' => $driverId,
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        return to_route('dashboard');
    }
}
