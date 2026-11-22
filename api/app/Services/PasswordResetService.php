<?php

namespace App\Services;

use App\Mail\ResetPasswordCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    public function requestCode(string $login): void
    {
        $user = $this->findUser($login);

        if ($user === null) {
            return;
        }

        $recentRequests = $user->passwordResetCodes()
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($recentRequests >= 3) {
            throw ValidationException::withMessages([
                'login' => 'Trop de demandes. Réessayez dans une heure.',
            ]);
        }

        $code = (string) random_int(100000, 999999);

        $user->passwordResetCodes()->create([
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(15),
        ]);

        if ($user->email !== null) {
            Mail::to($user->email)->send(new ResetPasswordCodeMail($code, $user->name));
        }

        if (app()->environment('local')) {
            Log::info('Code de réinitialisation WattAlert', [
                'user_id' => $user->id,
                'code' => $code,
            ]);
        }
    }

    public function reset(string $login, string $code, string $password): void
    {
        $user = $this->findUser($login);

        if ($user === null) {
            throw ValidationException::withMessages(['login' => 'Identifiant inconnu.']);
        }

        $reset = $user->passwordResetCodes()
            ->whereNull('used_at')
            ->latest()
            ->first();

        if ($reset === null || ! $reset->isValid()) {
            throw ValidationException::withMessages(['code' => 'Code invalide ou expiré.']);
        }

        if (! Hash::check($code, $reset->code_hash)) {
            $reset->increment('attempts');

            throw ValidationException::withMessages(['code' => 'Code incorrect.']);
        }

        $reset->forceFill(['used_at' => now()])->save();

        $user->update(['password' => $password]);
        $user->tokens()->delete();
    }

    private function findUser(string $login): ?User
    {
        return User::query()
            ->where('phone', $login)
            ->orWhere('email', $login)
            ->first();
    }
}
