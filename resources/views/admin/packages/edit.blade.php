@extends('layouts.admin')

@section('title', "Edit Paket {$package->name} — ArcMove Admin")
@section('page_title', "Edit Paket: {$package->name}")

@section('header_actions')
    <a href="{{ route('admin.packages.index') }}" class="btn-secondary px-3 py-2 text-xs">&larr; Kembali</a>
@endsection

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="card">
            <form method="POST" action="{{ route('admin.packages.update', $package) }}">
                @csrf
                @method('PUT')
                @include('admin.packages._form')

                <div class="mt-6 flex flex-col-reverse gap-2.5 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end sm:gap-3">
                    <a href="{{ route('admin.packages.index') }}" class="btn-secondary w-full text-center sm:w-auto">Batal</a>
                    <button type="submit" class="btn-primary w-full sm:w-auto">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
