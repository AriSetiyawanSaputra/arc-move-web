<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExtendLicenseRequest;
use App\Http\Requests\Admin\ResetLicenseDeviceRequest;
use App\Http\Requests\Admin\StoreLicenseRequest;
use App\Models\License;
use App\Services\LicenseKeyGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LicenseController extends Controller
{
    public function __construct(
        private readonly LicenseKeyGenerator $licenseKeyGenerator,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $device = trim((string) $request->query('device', ''));

        $licenses = License::query()
            ->with('order')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('license_key', 'like', "%{$search}%")
                        ->orWhere('device_model', 'like', "%{$search}%")
                        ->orWhere('windows_device_model', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, [License::STATUS_ACTIVE, License::STATUS_EXPIRED, License::STATUS_REVOKED], true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($device === 'bound', fn ($query) => $query->bound())
            ->when($device === 'unbound', fn ($query) => $query->whereNull('device_hash')->whereNull('windows_device_hash'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.licenses.index', [
            'licenses' => $licenses,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'device' => $device,
            ],
        ]);
    }

    public function store(StoreLicenseRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $preset = $validated['preset'];

        $isLifetime = $preset === 'lifetime';
        $durationDays = match ($preset) {
            '30' => 30,
            '90' => 90,
            'custom' => (int) $validated['custom_days'],
            default => null,
        };

        $license = License::query()->create([
            'license_key' => $this->licenseKeyGenerator->generate(),
            'status' => License::STATUS_ACTIVE,
            'duration_days' => $durationDays,
            'is_lifetime' => $isLifetime,
            'activated_at' => null,
            'expires_at' => null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('admin.licenses.index')
            ->with('success', "License Key manual berhasil dibuat: {$license->license_key}");
    }

    public function resetDevice(ResetLicenseDeviceRequest $request, License $license): RedirectResponse
    {
        $platform = (string) $request->validated('platform');

        $updates = match ($platform) {
            License::PLATFORM_ANDROID => [
                'device_hash' => null,
                'device_model' => null,
                'session_token_hash' => null,
                'last_verified_at' => null,
            ],
            License::PLATFORM_WINDOWS => [
                'windows_device_hash' => null,
                'windows_device_model' => null,
                'windows_session_token_hash' => null,
                'windows_last_verified_at' => null,
            ],
            default => [
                'device_hash' => null,
                'device_model' => null,
                'session_token_hash' => null,
                'last_verified_at' => null,
                'windows_device_hash' => null,
                'windows_device_model' => null,
                'windows_session_token_hash' => null,
                'windows_last_verified_at' => null,
            ],
        };

        $license->forceFill($updates)->save();

        $platformLabel = match ($platform) {
            License::PLATFORM_ANDROID => 'slot Android',
            License::PLATFORM_WINDOWS => 'slot Windows',
            default => 'seluruh perangkat (Android & Windows)',
        };

        return back()->with('success', "Ikatan {$platformLabel} untuk {$license->license_key} berhasil direset.");
    }

    public function extend(ExtendLicenseRequest $request, License $license): RedirectResponse
    {
        $validated = $request->validated();

        if ($validated['mode'] === 'lifetime') {
            $license->forceFill([
                'is_lifetime' => true,
                'duration_days' => null,
                'expires_at' => null,
                'status' => $license->status === License::STATUS_EXPIRED ? License::STATUS_ACTIVE : $license->status,
            ])->save();

            return back()->with('success', "Lisensi {$license->license_key} berhasil ditingkatkan menjadi Lifetime.");
        }

        $days = (int) $validated['extend_days'];

        if ($license->is_lifetime) {
            return back()->with('error', "Lisensi {$license->license_key} sudah berstatus Lifetime.");
        }

        if ($license->expires_at !== null) {
            $baseTime = $license->expires_at->isFuture() ? $license->expires_at->copy() : now();
            $license->expires_at = $baseTime->addDays($days);
        } else {
            $license->duration_days = (int) ($license->duration_days ?? 0) + $days;
        }

        if ($license->status === License::STATUS_EXPIRED) {
            $license->status = License::STATUS_ACTIVE;
        }

        $license->save();

        return back()->with('success', "Masa aktif {$license->license_key} berhasil diperpanjang {$days} hari.");
    }

    public function toggleStatus(License $license): RedirectResponse
    {
        if ($license->isRevoked()) {
            $license->forceFill([
                'status' => License::STATUS_ACTIVE,
            ])->save();

            return back()->with('success', "Lisensi {$license->license_key} berhasil diaktifkan kembali.");
        }

        $license->forceFill([
            'status' => License::STATUS_REVOKED,
            'session_token_hash' => null,
            'windows_session_token_hash' => null,
        ])->save();

        return back()->with('success', "Lisensi {$license->license_key} telah dicabut (revoked) dan sesi aktifnya dihentikan.");
    }
}
