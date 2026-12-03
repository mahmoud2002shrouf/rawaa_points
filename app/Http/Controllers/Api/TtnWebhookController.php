<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TtnUplinkRequest;
use App\Services\TtnPayloadService;
use Illuminate\Http\JsonResponse;

class TtnWebhookController extends Controller
{
    public function __invoke(TtnUplinkRequest $request, TtnPayloadService $service): JsonResponse
    {
        $result = $service->ingest($request->toUplink());

        return response()->json(array_filter([
            'status' => $result->status,
            'reading_id' => $result->readingId,
            'reason' => $result->reason,
        ], fn (mixed $value): bool => $value !== null));
    }
}
