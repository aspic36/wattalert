<?php

namespace App\Services;

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Http\Request;

class SecurityLogger
{
    public function record(
        string $type,
        Request $request,
        ?User $user = null,
        array $details = [],
    ): SecurityEvent {
        return SecurityEvent::create([
            'type' => $type,
            'user_id' => $user?->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'details' => $details,
            'created_at' => now(),
        ]);
    }
}
