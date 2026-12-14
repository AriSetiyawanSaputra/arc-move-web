<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAppConfigRequest;
use App\Models\AppConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'appConfig' => AppConfig::current(),
        ]);
    }

    public function update(UpdateAppConfigRequest $request): RedirectResponse
    {
        $config = AppConfig::current();
        $config->update($request->validated());

        return back()->with('success', 'Konfigurasi aplikasi global & kontak resmi berhasil diperbarui.');
    }
}
