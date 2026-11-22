<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRechargeRequest;
use App\Http\Resources\RechargeResource;
use App\Models\Meter;
use App\Services\RechargeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RechargeController extends Controller
{
    public function index(Meter $meter): AnonymousResourceCollection
    {
        $this->authorize('view', $meter);

        return RechargeResource::collection(
            $meter->recharges()->latest('recharged_at')->get()
        );
    }

    public function store(
        StoreRechargeRequest $request,
        Meter $meter,
        RechargeService $rechargeService,
    ): JsonResponse {
        $this->authorize('update', $meter);

        $recharge = $rechargeService->record(
            $meter,
            (float) $request->input('amount_kwh'),
            $request->filled('recharged_at') ? Carbon::parse((string) $request->input('recharged_at')) : null,
        );

        return (new RechargeResource($recharge))
            ->response()
            ->setStatusCode(201);
    }
}
