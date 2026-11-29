<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('hr_manager', 'hr_staff') ?? false;
    }

    public function rules(): array
    {
        return [
            'employee_code' => ['required', 'string', 'max:30', 'unique:employees,employee_code'],
            'full_name' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'email' => ['required', 'email', 'max:150', 'unique:employees,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'join_date' => ['required', 'date'],
            'employment_type' => ['required', Rule::in(['operator', 'office', 'shift', 'non_shift'])],
            'employment_status' => ['required', Rule::in(['probation', 'contract', 'permanent', 'resigned', 'terminated'])],
            'department_id' => ['required', 'exists:departments,id'],
            'position_id' => ['required', 'exists:positions,id'],
            'supervisor_id' => ['nullable', 'exists:employees,id'],
            'work_location_id' => ['nullable', 'exists:work_locations,id'],
            'contract_start' => ['nullable', 'date'],
            'contract_end' => ['nullable', 'date', 'after_or_equal:contract_start'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:60'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'education_level' => ['nullable', 'string', 'max:60'],
            'education_institution' => ['nullable', 'string', 'max:150'],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'bank_account_holder' => ['nullable', 'string', 'max:120'],
            'user_id' => ['nullable', 'exists:users,id', 'unique:employees,user_id'],
            'create_user_account' => ['nullable', 'boolean'],
            'user_role' => ['nullable', Rule::in(['employee', 'supervisor', 'hr_staff', 'hr_manager', 'payroll_officer', 'system_admin'])],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.required' => 'ID Karyawan wajib diisi.',
            'employee_code.unique' => 'ID Karyawan sudah digunakan.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'email.unique' => 'Email karyawan sudah terdaftar.',
            'profile_photo.image' => 'Foto profil harus berupa berkas gambar yang valid.',
            'profile_photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }
}
