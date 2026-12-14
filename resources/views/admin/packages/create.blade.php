@extends('layouts.admin')

@section('title', 'Tambah Paket Harga — ArcMove Admin')
@section('page_title', 'Tambah Paket Harga')

@section('header_actions')
    <a href="{{ route('admin.packages.index') }}" class="btn-secondary px-3 py-2 text-xs">&larr; Kembali</a>
@endsection

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="card">
            <form method="POST" action="{{ route('admin.packages.store') }}">
                @csrf
                @include('admin.packages._form')

                <div class="mt-6 flex justify-end gap-3 border-t border-slate-200 pt-5">
                    <a href="{{ route('admin.packages.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">Simpan Paket</button>
                </div>
            </form>
        </div>
    </div>
@endsection
