@extends('layouts.app')

@section('title', 'Edit Karyawan: ' . $employee->full_name)

@section('breadcrumbs')
    <a href="{{ route('employees.index') }}">Karyawan</a> / <a href="{{ route('employees.show', $employee) }}">{{ $employee->employee_code }}</a> / <span>Edit</span>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Perbarui Data Karyawan</h2>
        <a href="{{ route('employees.show', $employee) }}" class="btn btn-secondary btn-sm">Kembali ke Detail</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('employees.update', $employee) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('employees._form')
            <div class="mt-4 flex-gap">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('employees.show', $employee) }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
