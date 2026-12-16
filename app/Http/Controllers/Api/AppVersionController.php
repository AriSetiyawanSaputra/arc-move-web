<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppConfig;
use App\Models\AppRelease;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AppVersionController extends Controller
{
    public function show(): JsonResponse
    {
        $release = AppRelease::latestRelease();

        if ($release === null) {
            return response()->json([
                'message' => 'Belum ada rilis aplikasi yang tersedia.',
            ], Response::HTTP_NOT_FOUND);
        }

        $minAppVersionCode = (int) AppConfig::current()->min_app_version_code;
        $downloadUrl = rtrim((string) config('app.url', 'https://arcmove.web.id'), '/') ?: 'https://arcmove.web.id';

        return response()->json([
            'version_code' => (int) $release->version_code,
            'version_name' => (string) $release->version_name,
            'is_mandatory' => $minAppVersionCode >= (int) $release->version_code,
            'changelog' => (string) ($release->release_notes ?? ''),
            'download_url' => $downloadUrl,
        ], Response::HTTP_OK, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
