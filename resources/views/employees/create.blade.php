@extends('layouts.app')

@section('title', 'Tambah Karyawan')

@section('breadcrumbs')
    <a href="{{ route('employees.index') }}">Karyawan</a> / <span>Tambah Baru</span>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Formulir Karyawan Baru</h2>
        <a href="{{ route('employees.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data">
            @csrf
            @include('employees._form')
            <div class="mt-4 flex-gap">
                <button type="submit" class="btn btn-primary">Simpan Data Karyawan</button>
                <a href="{{ route('employees.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
