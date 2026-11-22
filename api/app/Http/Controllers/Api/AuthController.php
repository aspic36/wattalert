<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => (string) $request->input('name'),
            'phone' => (string) $request->input('phone'),
            'email' => $request->input('email'),
            'password' => (string) $request->input('password'),
            'role' => UserRole::User,
            'status' => UserStatus::Active,
        ]);

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $login = (string) $request->input('login');

        $user = User::query()
            ->where('phone', $login)
            ->orWhere('email', $login)
            ->first();

        if ($user === null || ! Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'login' => 'Identifiants incorrects.',
            ]);
        }

        if (! $user->isActive()) {
            return response()->json([
                'message' => 'Ce compte est suspendu.',
            ], 403);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    public function forgotPassword(
        ForgotPasswordRequest $request,
        PasswordResetService $resetService,
    ): JsonResponse {
        $resetService->requestCode((string) $request->input('login'));

        return response()->json([
            'message' => 'Si ce compte existe, un code de réinitialisation a été envoyé.',
        ]);
    }

    public function resetPassword(
        ResetPasswordRequest $request,
        PasswordResetService $resetService,
    ): JsonResponse {
        $resetService->reset(
            (string) $request->input('login'),
            (string) $request->input('code'),
            (string) $request->input('password'),
        );

        return response()->json([
            'message' => 'Mot de passe réinitialisé. Veuillez vous reconnecter.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Déconnecté.',
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function updateProfile(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'phone', 'email']));

        if ($request->filled('password')) {
            $user->password = (string) $request->input('password');
        }

        $user->save();

        return new UserResource($user);
    }
}
