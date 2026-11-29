<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('hr_manager', 'hr_staff') ?? false;
    }

    public function rules(): array
    {
        $employee = $this->route('employee');
        $employeeId = $employee?->id;

        return [
            'employee_code' => ['required', 'string', 'max:30', Rule::unique('employees', 'employee_code')->ignore($employeeId)],
            'full_name' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'email' => ['required', 'email', 'max:150', Rule::unique('employees', 'email')->ignore($employeeId)],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'join_date' => ['required', 'date'],
            'employment_type' => ['required', Rule::in(['operator', 'office', 'shift', 'non_shift'])],
            'employment_status' => ['required', Rule::in(['probation', 'contract', 'permanent', 'resigned', 'terminated'])],
            'department_id' => ['required', 'exists:departments,id'],
            'position_id' => ['required', 'exists:positions,id'],
            'supervisor_id' => ['nullable', 'exists:employees,id', Rule::notIn([$employeeId])],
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
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('employees', 'user_id')->ignore($employeeId)],
            'change_notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_code.unique' => 'ID Karyawan sudah digunakan.',
            'email.unique' => 'Email karyawan sudah terdaftar.',
            'supervisor_id.not_in' => 'Karyawan tidak dapat menjadi supervisor bagi dirinya sendiri.',
        ];
    }
}
