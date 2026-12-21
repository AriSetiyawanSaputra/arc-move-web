<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ActivateLicenseRequest;
use App\Http\Requests\Api\VerifyLicenseRequest;
use App\Services\LicenseApiService;
use Illuminate\Http\JsonResponse;

class LicenseApiController extends Controller
{
    public function __construct(
        private readonly LicenseApiService $licenseApiService,
    ) {}

    public function activate(ActivateLicenseRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->licenseApiService->activate(
            licenseKey: $validated['license_key'],
            deviceHash: $validated['device_hash'],
            deviceModel: $validated['device_model'],
            appVersionCode: (int) $validated['app_version_code'],
            platform: $validated['platform'] ?? 'android',
        );

        return response()->json($result['payload'], $result['status_code']);
    }

    public function verify(VerifyLicenseRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->licenseApiService->verify(
            licenseKey: $validated['license_key'],
            deviceHash: $validated['device_hash'],
            appVersionCode: (int) $validated['app_version_code'],
            bearerToken: $request->bearerToken(),
            platform: $validated['platform'] ?? 'android',
        );

        return response()->json($result['payload'], $result['status_code']);
    }
}
