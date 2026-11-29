@php
    $editing = isset($employee) && $employee->exists;
    $canEditBank = !$editing || auth()->user()->can('updateBankInfo', $employee);
@endphp

<div class="form-grid">
    <div class="section-divider" style="border-top:none;padding-top:0;margin-top:0;">Informasi Pribadi</div>

    <div class="form-group">
        <label class="form-label" for="employee_code">ID Karyawan <span class="required-mark">*</span></label>
        <input id="employee_code" type="text" name="employee_code" value="{{ old('employee_code', $employee->employee_code ?? '') }}" class="form-control" required placeholder="EMP-001">
        @error('employee_code') <div class="form-error">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="full_name">Nama Lengkap <span class="required-mark">*</span></label>
        <input id="full_name" type="text" name="full_name" value="{{ old('full_name', $employee->full_name ?? '') }}" class="form-control" required>
        @error('full_name') <div class="form-error">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="gender">Jenis Kelamin <span class="required-mark">*</span></label>
        <select id="gender" name="gender" class="form-control" required>
            <option value="male" @selected(old('gender', $employee->gender ?? 'male') === 'male')>Laki-laki</option>
            <option value="female" @selected(old('gender', $employee->gender ?? '') === 'female')>Perempuan</option>
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="date_of_birth">Tanggal Lahir</label>
        <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth', isset($employee->date_of_birth) ? $employee->date_of_birth->format('Y-m-d') : '') }}" class="form-control">
    </div>

    <div class="form-group">
        <label class="form-label" for="email">Email <span class="required-mark">*</span></label>
        <input id="email" type="email" name="email" value="{{ old('email', $employee->email ?? '') }}" class="form-control" required>
        @error('email') <div class="form-error">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="phone">Nomor Telepon</label>
        <input id="phone" type="text" name="phone" value="{{ old('phone', $employee->phone ?? '') }}" class="form-control">
    </div>

    <div class="form-group full-width">
        <label class="form-label" for="address">Alamat</label>
        <textarea id="address" name="address" rows="2" class="form-control">{{ old('address', $employee->address ?? '') }}</textarea>
    </div>

    <div class="form-group">
        <label class="form-label" for="profile_photo">Foto Profil (Opsional)</label>
        <input id="profile_photo" type="file" name="profile_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        <div class="form-help">Format JPG/PNG/WEBP, maks 2 MB. Bukan template biometrik.</div>
    </div>

    <div class="section-divider">Informasi Kepegawaian &amp; Organisasi</div>

    <div class="form-group">
        <label class="form-label" for="department_id">Departemen <span class="required-mark">*</span></label>
        <select id="department_id" name="department_id" class="form-control" required>
            <option value="">-- Pilih Departemen --</option>
            @foreach($departments as $dept)
                <option value="{{ $dept->id }}" @selected(old('department_id', $employee->department_id ?? '') == $dept->id)>{{ $dept->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="position_id">Jabatan <span class="required-mark">*</span></label>
        <select id="position_id" name="position_id" class="form-control" required>
            <option value="">-- Pilih Jabatan --</option>
            @foreach($positions as $pos)
                <option value="{{ $pos->id }}" @selected(old('position_id', $employee->position_id ?? '') == $pos->id)>{{ $pos->title }} ({{ $pos->department?->name }})</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="supervisor_id">Supervisor Langsung</label>
        <select id="supervisor_id" name="supervisor_id" class="form-control">
            <option value="">-- Tidak Ada / Top Level --</option>
            @foreach($supervisors as $sup)
                <option value="{{ $sup->id }}" @selected(old('supervisor_id', $employee->supervisor_id ?? '') == $sup->id)>{{ $sup->full_name }} ({{ $sup->position?->title }})</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="work_location_id">Lokasi Kerja Default</label>
        <select id="work_location_id" name="work_location_id" class="form-control">
            <option value="">-- Pilih Lokasi --</option>
            @foreach($workLocations as $loc)
                <option value="{{ $loc->id }}" @selected(old('work_location_id', $employee->work_location_id ?? '') == $loc->id)>{{ $loc->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="join_date">Tanggal Bergabung <span class="required-mark">*</span></label>
        <input id="join_date" type="date" name="join_date" value="{{ old('join_date', isset($employee->join_date) ? $employee->join_date->format('Y-m-d') : now()->format('Y-m-d')) }}" class="form-control" required>
    </div>

    <div class="form-group">
        <label class="form-label" for="employment_type">Tipe Kerja <span class="required-mark">*</span></label>
        <select id="employment_type" name="employment_type" class="form-control" required>
            @foreach(App\Models\Employee::TYPES as $key => $label)
                <option value="{{ $key }}" @selected(old('employment_type', $employee->employment_type ?? 'shift') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="employment_status">Status Kepegawaian <span class="required-mark">*</span></label>
        <select id="employment_status" name="employment_status" class="form-control" required>
            @foreach(App\Models\Employee::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(old('employment_status', $employee->employment_status ?? 'permanent') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="contract_start">Mulai Kontrak</label>
        <input id="contract_start" type="date" name="contract_start" value="{{ old('contract_start', isset($employee->contract_start) ? $employee->contract_start->format('Y-m-d') : '') }}" class="form-control">
    </div>

    <div class="form-group">
        <label class="form-label" for="contract_end">Akhir Kontrak</label>
        <input id="contract_end" type="date" name="contract_end" value="{{ old('contract_end', isset($employee->contract_end) ? $employee->contract_end->format('Y-m-d') : '') }}" class="form-control">
    </div>

    <div class="section-divider">Akun Login Terhubung</div>

    <div class="form-group">
        <label class="form-label" for="user_id">Hubungkan ke Akun Pengguna</label>
        <select id="user_id" name="user_id" class="form-control">
            <option value="">-- Belum Dihubungkan --</option>
            @foreach($availableUsers as $u)
                <option value="{{ $u->id }}" @selected(old('user_id', $employee->user_id ?? '') == $u->id)>{{ $u->name }} ({{ $u->email }} — {{ $u->roleLabel() }})</option>
            @endforeach
        </select>
    </div>

    @if(!$editing)
        <div class="form-group">
            <label class="form-label">Opsi Pembuatan Akun Otomatis</label>
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;margin-top:4px;">
                <input type="checkbox" name="create_user_account" value="1" @checked(old('create_user_account'))>
                <span>Buat akun login baru jika tidak memilih akun di samping</span>
            </label>
            <select name="user_role" class="form-control mt-2">
                <option value="employee">Role: Employee</option>
                <option value="supervisor">Role: Supervisor</option>
                <option value="hr_staff">Role: HR Staff</option>
            </select>
        </div>
    @endif

    <div class="section-divider">Kontak Darurat &amp; Pendidikan</div>

    <div class="form-group">
        <label class="form-label" for="emergency_contact_name">Nama Kontak Darurat</label>
        <input id="emergency_contact_name" type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $employee->emergency_contact_name ?? '') }}" class="form-control">
    </div>

    <div class="form-group">
        <label class="form-label" for="emergency_contact_relation">Hubungan</label>
        <input id="emergency_contact_relation" type="text" name="emergency_contact_relation" value="{{ old('emergency_contact_relation', $employee->emergency_contact_relation ?? '') }}" class="form-control">
    </div>

    <div class="form-group">
        <label class="form-label" for="emergency_contact_phone">Telepon Darurat</label>
        <input id="emergency_contact_phone" type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $employee->emergency_contact_phone ?? '') }}" class="form-control">
    </div>

    <div class="form-group">
        <label class="form-label" for="education_level">Pendidikan Terakhir</label>
        <input id="education_level" type="text" name="education_level" value="{{ old('education_level', $employee->education_level ?? '') }}" class="form-control" placeholder="SMK / D3 / S1">
    </div>

    <div class="form-group">
        <label class="form-label" for="education_institution">Institusi Pendidikan</label>
        <input id="education_institution" type="text" name="education_institution" value="{{ old('education_institution', $employee->education_institution ?? '') }}" class="form-control">
    </div>

    @if($canEditBank)
        <div class="section-divider">Informasi Rekening Bank (Terbatas HR Manager / Payroll)</div>

        <div class="form-group">
            <label class="form-label" for="bank_name">Nama Bank</label>
            <input id="bank_name" type="text" name="bank_name" value="{{ old('bank_name', $employee->bank_name ?? '') }}" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label" for="bank_account_number">Nomor Rekening</label>
            <input id="bank_account_number" type="text" name="bank_account_number" value="{{ old('bank_account_number', $employee->bank_account_number ?? '') }}" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label" for="bank_account_holder">Nama Pemilik Rekening</label>
            <input id="bank_account_holder" type="text" name="bank_account_holder" value="{{ old('bank_account_holder', $employee->bank_account_holder ?? '') }}" class="form-control">
        </div>
    @endif

    @if($editing)
        <div class="form-group full-width">
            <label class="form-label" for="change_notes">Catatan Perubahan (Opsional)</label>
            <input id="change_notes" type="text" name="change_notes" value="{{ old('change_notes') }}" class="form-control" placeholder="Alasan pembaruan data kepegawaian...">
        </div>
    @endif
</div>
