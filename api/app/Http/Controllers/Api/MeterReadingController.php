<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MeterReadingResource;
use App\Models\Meter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class MeterReadingController extends Controller
{
    public function index(Request $request, Meter $meter): AnonymousResourceCollection
    {
        $this->authorize('view', $meter);

        $validated = $request->validate([
            'range' => ['nullable', Rule::in(['7d', '30d', '90d'])],
        ]);

        $days = (int) rtrim($validated['range'] ?? '7d', 'd');

        $readings = $meter->readings()
            ->where('reading_at', '>=', now()->subDays($days))
            ->orderBy('reading_at')
            ->get();

        return MeterReadingResource::collection($readings);
    }
}
