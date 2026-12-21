<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppConfig;
use App\Models\AppRelease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AppVersionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $rawPlatform = $request->query('platform');
        $platform = is_string($rawPlatform) && trim($rawPlatform) !== ''
            ? strtolower(trim($rawPlatform))
            : AppRelease::PLATFORM_ANDROID;

        if (! in_array($platform, [AppRelease::PLATFORM_ANDROID, AppRelease::PLATFORM_WINDOWS], true)) {
            return response()->json([
                'message' => 'Parameter platform tidak valid. Gunakan android atau windows.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $release = AppRelease::latestRelease($platform);

        if ($release === null) {
            return response()->json([
                'message' => 'Belum ada rilis aplikasi yang tersedia.',
            ], Response::HTTP_NOT_FOUND);
        }

        $isMandatory = $platform === AppRelease::PLATFORM_WINDOWS
            ? false
            : (int) AppConfig::current()->min_app_version_code >= (int) $release->version_code;

        $fallbackUrl = rtrim((string) config('app.url', 'https://arcmove.web.id'), '/') ?: 'https://arcmove.web.id';
        $downloadUrl = $release->hasExternalDownloadUrl()
            ? (string) $release->external_download_url
            : $fallbackUrl;

        return response()->json([
            'version_code' => (int) $release->version_code,
            'version_name' => (string) $release->version_name,
            'is_mandatory' => $isMandatory,
            'changelog' => (string) ($release->release_notes ?? ''),
            'download_url' => $downloadUrl,
        ], Response::HTTP_OK, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
