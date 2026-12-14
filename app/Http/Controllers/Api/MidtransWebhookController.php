<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MidtransWebhookRequest;
use App\Services\MidtransWebhookService;
use Illuminate\Http\JsonResponse;

class MidtransWebhookController extends Controller
{
    public function __construct(
        private readonly MidtransWebhookService $webhookService,
    ) {}

    public function handle(MidtransWebhookRequest $request): JsonResponse
    {
        $result = $this->webhookService->handle($request->all());

        return response()->json($result['payload'], $result['status_code']);
    }
}
