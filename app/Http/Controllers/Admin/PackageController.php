<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePackageRequest;
use App\Http\Requests\Admin\UpdatePackageRequest;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = Package::query()
            ->withCount('orders')
            ->ordered()
            ->get();

        return view('admin.packages.index', [
            'packages' => $packages,
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.create', [
            'package' => new Package([
                'is_active' => true,
                'is_lifetime' => false,
                'sort_order' => (int) Package::query()->max('sort_order') + 1,
            ]),
        ]);
    }

    public function store(StorePackageRequest $request): RedirectResponse
    {
        $package = Package::query()->create($request->validated());

        return redirect()->route('admin.packages.index')
            ->with('success', "Paket \"{$package->name}\" berhasil ditambahkan.");
    }

    public function edit(Package $package): View
    {
        return view('admin.packages.edit', [
            'package' => $package,
        ]);
    }

    public function update(UpdatePackageRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->validated());

        return redirect()->route('admin.packages.index')
            ->with('success', "Paket \"{$package->name}\" berhasil diperbarui.");
    }

    public function toggleActive(Package $package): RedirectResponse
    {
        $package->forceFill([
            'is_active' => ! $package->is_active,
        ])->save();

        $stateLabel = $package->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Paket \"{$package->name}\" berhasil {$stateLabel}.");
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->orders()->exists()) {
            return back()->with('error', "Paket \"{$package->name}\" tidak dapat dihapus karena sudah memiliki riwayat transaksi. Nonaktifkan saja agar tidak tampil di storefront.");
        }

        $name = $package->name;
        $package->delete();

        return redirect()->route('admin.packages.index')
            ->with('success', "Paket \"{$name}\" berhasil dihapus.");
    }
}
