<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\CompanyHoliday;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeSalaryComponent;
use App\Models\EmployeeShiftSchedule;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PayrollPeriod;
use App\Models\Position;
use App\Models\SalaryComponent;
use App\Models\Shift;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\PayrollService;
use App\Services\ShiftSchedulingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $configuredDemoPwd = env('SEED_DEMO_PASSWORD');
        $configuredAdminPwd = env('SEED_ADMIN_PASSWORD');

        $rawDemoPassword = is_string($configuredDemoPwd) && $configuredDemoPwd !== ''
            ? $configuredDemoPwd
            : Str::password(16);

        $rawAdminPassword = is_string($configuredAdminPwd) && $configuredAdminPwd !== ''
            ? $configuredAdminPwd
            : $rawDemoPassword;

        if (! $configuredDemoPwd) {
            $this->command?->warn("SEED_DEMO_PASSWORD tidak disetel di .env. Password acak dibuat untuk sesi lokal ini: {$rawDemoPassword}");
        }

        $demoPassword = Hash::make($rawDemoPassword);
        $adminPassword = Hash::make($rawAdminPassword);
        $year = (int) now()->year;

        // 1. System Settings
        $settings = [
            ['company_name', 'PT Manufaktur Nusantara', 'company', 'Nama perusahaan demonstrasi'],
            ['face_verification_threshold', '0.60', 'biometric', 'Ambang batas jarak Euclidean verifikasi wajah 1:1'],
            ['face_model_version', 'vladmandic-faceapi-1.7.15-tiny320', 'biometric', 'Versi model aktif face-api'],
            ['face_consent_version', 'v1.0', 'biometric', 'Versi persetujuan pemrosesan biometrik'],
            ['biometric_retention_days', '365', 'biometric', 'Kebijakan retensi template biometrik (hari)'],
            ['default_geofence_radius', '150', 'geofence', 'Radius geofence default (meter)'],
            ['default_max_gps_accuracy', '100', 'geofence', 'Akurasi GPS maksimum default (meter)'],
            ['default_overtime_hourly_rate', '25000', 'payroll', 'Tarif lembur per jam simulasi (Rp)'],
            ['default_absence_daily_deduction', '100000', 'payroll', 'Potongan alpa per hari simulasi (Rp)'],
        ];

        foreach ($settings as [$key, $val, $group, $desc]) {
            SystemSetting::setValue($key, $val, $group, $desc);
        }

        // 2. Departments & Positions
        $deptData = [
            'HR' => ['Human Resources', 'Pengelolaan SDM dan hubungan industrial'],
            'PROD' => ['Production', 'Operasional lini produksi manufaktur'],
            'WH' => ['Warehouse', 'Penyimpanan bahan baku dan barang jadi'],
            'QC' => ['Quality Control', 'Inspeksi kualitas produk dan material'],
            'MAINT' => ['Maintenance', 'Pemeliharaan mesin dan fasilitas pabrik'],
            'FIN' => ['Finance', 'Keuangan dan penggajian'],
        ];

        $departments = [];
        foreach ($deptData as $code => [$name, $desc]) {
            $departments[$code] = Department::create([
                'code' => $code,
                'name' => $name,
                'description' => $desc,
                'is_active' => true,
            ]);
        }

        $posDefs = [
            ['HR', 'HR-MGR', 'HR Manager', 'manager'],
            ['HR', 'HR-STF', 'HR Staff', 'staff'],
            ['PROD', 'PROD-MGR', 'Production Manager', 'manager'],
            ['PROD', 'PROD-SUP', 'Production Supervisor', 'supervisor'],
            ['PROD', 'PROD-OP', 'Production Operator', 'operator'],
            ['WH', 'WH-SUP', 'Warehouse Supervisor', 'supervisor'],
            ['WH', 'WH-STF', 'Warehouse Staff', 'staff'],
            ['QC', 'QC-SUP', 'QC Supervisor', 'supervisor'],
            ['QC', 'QC-INS', 'QC Inspector', 'staff'],
            ['MAINT', 'MAINT-SUP', 'Maintenance Supervisor', 'supervisor'],
            ['MAINT', 'MAINT-TECH', 'Technician', 'operator'],
            ['FIN', 'FIN-MGR', 'Finance Manager', 'manager'],
            ['FIN', 'PAY-OFF', 'Payroll Officer', 'staff'],
        ];

        $positions = [];
        foreach ($posDefs as [$deptCode, $code, $title, $level]) {
            $positions[$code] = Position::create([
                'department_id' => $departments[$deptCode]->id,
                'code' => $code,
                'title' => $title,
                'level' => $level,
                'is_active' => true,
            ]);
        }

        // 3. Configurable Work Locations (NO arbitrary real-world GPS coordinates seeded!)
        $plantLoc = WorkLocation::create([
            'code' => 'PLANT-01',
            'name' => 'Pabrik Utama (Plant 1)',
            'address' => 'Kawasan Industri Manufaktur Blok A-1',
            'latitude' => null,
            'longitude' => null,
            'geofence_radius_meters' => 150,
            'max_gps_accuracy_meters' => 100,
            'is_configured' => false,
            'is_active' => true,
        ]);

        $whLoc = WorkLocation::create([
            'code' => 'WH-01',
            'name' => 'Gudang Logistik Timur',
            'address' => 'Kawasan Industri Manufaktur Blok C-4',
            'latitude' => null,
            'longitude' => null,
            'geofence_radius_meters' => 150,
            'max_gps_accuracy_meters' => 100,
            'is_configured' => false,
            'is_active' => true,
        ]);

        // 4. Demo Users (6 primary roles)
        $adminUser = User::create([
            'name' => 'Raka Pratama',
            'email' => 'admin@hris.local',
            'password' => $adminPassword,
            'role' => 'system_admin',
            'is_active' => true,
            'can_access_payroll' => false,
            'can_access_biometrics' => false,
        ]);

        $hrManagerUser = User::create([
            'name' => 'Siti Rahmawati',
            'email' => 'hr.manager@hris.local',
            'password' => $demoPassword,
            'role' => 'hr_manager',
            'is_active' => true,
            'can_access_biometrics' => true,
        ]);

        $hrStaffUser = User::create([
            'name' => 'Dewi Lestari',
            'email' => 'hr.staff@hris.local',
            'password' => $demoPassword,
            'role' => 'hr_staff',
            'is_active' => true,
        ]);

        $supervisorUser = User::create([
            'name' => 'Budi Santoso',
            'email' => 'supervisor@hris.local',
            'password' => $demoPassword,
            'role' => 'supervisor',
            'is_active' => true,
        ]);

        $payrollUser = User::create([
            'name' => 'Hendra Wijaya',
            'email' => 'payroll@hris.local',
            'password' => $demoPassword,
            'role' => 'payroll_officer',
            'is_active' => true,
            'can_access_payroll' => true,
        ]);

        $employeeUser = User::create([
            'name' => 'Andi Kurniawan',
            'email' => 'employee@hris.local',
            'password' => $demoPassword,
            'role' => 'employee',
            'is_active' => true,
        ]);

        // 5. Employees (36 fictional employees across 6 departments)
        $createEmp = function (array $attrs) use ($plantLoc) {
            return Employee::create(array_merge([
                'gender' => 'male',
                'join_date' => now()->subMonths(14)->toDateString(),
                'employment_type' => 'shift',
                'employment_status' => 'permanent',
                'work_location_id' => $plantLoc->id,
                'is_active' => true,
                'bank_name' => 'Bank Mandiri',
                'bank_account_number' => '137000'.random_int(100000, 999999),
                'bank_account_holder' => $attrs['full_name'],
            ], $attrs));
        };

        $hrManagerEmp = $createEmp([
            'user_id' => $hrManagerUser->id,
            'employee_code' => 'EMP-001',
            'full_name' => 'Siti Rahmawati',
            'gender' => 'female',
            'email' => 'hr.manager@hris.local',
            'employment_type' => 'office',
            'department_id' => $departments['HR']->id,
            'position_id' => $positions['HR-MGR']->id,
        ]);

        $hrStaffEmp = $createEmp([
            'user_id' => $hrStaffUser->id,
            'employee_code' => 'EMP-002',
            'full_name' => 'Dewi Lestari',
            'gender' => 'female',
            'email' => 'hr.staff@hris.local',
            'employment_type' => 'office',
            'department_id' => $departments['HR']->id,
            'position_id' => $positions['HR-STF']->id,
            'supervisor_id' => $hrManagerEmp->id,
        ]);

        $prodManagerEmp = $createEmp([
            'employee_code' => 'EMP-003',
            'full_name' => 'Agus Setiawan',
            'email' => 'agus.setiawan@hris.local',
            'employment_type' => 'office',
            'department_id' => $departments['PROD']->id,
            'position_id' => $positions['PROD-MGR']->id,
        ]);

        $prodSupEmp = $createEmp([
            'user_id' => $supervisorUser->id,
            'employee_code' => 'EMP-004',
            'full_name' => 'Budi Santoso',
            'email' => 'supervisor@hris.local',
            'employment_type' => 'shift',
            'department_id' => $departments['PROD']->id,
            'position_id' => $positions['PROD-SUP']->id,
            'supervisor_id' => $prodManagerEmp->id,
        ]);

        $whSupEmp = $createEmp([
            'employee_code' => 'EMP-005',
            'full_name' => 'Taufik Hidayat',
            'email' => 'taufik.hidayat@hris.local',
            'employment_type' => 'shift',
            'department_id' => $departments['WH']->id,
            'position_id' => $positions['WH-SUP']->id,
            'work_location_id' => $whLoc->id,
        ]);

        $qcSupEmp = $createEmp([
            'employee_code' => 'EMP-006',
            'full_name' => 'Ratna Sari',
            'gender' => 'female',
            'email' => 'ratna.sari@hris.local',
            'employment_type' => 'shift',
            'department_id' => $departments['QC']->id,
            'position_id' => $positions['QC-SUP']->id,
        ]);

        $maintSupEmp = $createEmp([
            'employee_code' => 'EMP-007',
            'full_name' => 'Dedi Supriadi',
            'email' => 'dedi.supriadi@hris.local',
            'employment_type' => 'shift',
            'department_id' => $departments['MAINT']->id,
            'position_id' => $positions['MAINT-SUP']->id,
        ]);

        $finMgrEmp = $createEmp([
            'employee_code' => 'EMP-008',
            'full_name' => 'Kartika Putri',
            'gender' => 'female',
            'email' => 'kartika.putri@hris.local',
            'employment_type' => 'office',
            'department_id' => $departments['FIN']->id,
            'position_id' => $positions['FIN-MGR']->id,
        ]);

        $payrollEmp = $createEmp([
            'user_id' => $payrollUser->id,
            'employee_code' => 'EMP-009',
            'full_name' => 'Hendra Wijaya',
            'email' => 'payroll@hris.local',
            'employment_type' => 'office',
            'department_id' => $departments['FIN']->id,
            'position_id' => $positions['PAY-OFF']->id,
            'supervisor_id' => $finMgrEmp->id,
        ]);

        $demoEmployee = $createEmp([
            'user_id' => $employeeUser->id,
            'employee_code' => 'EMP-010',
            'full_name' => 'Andi Kurniawan',
            'email' => 'employee@hris.local',
            'employment_type' => 'operator',
            'department_id' => $departments['PROD']->id,
            'position_id' => $positions['PROD-OP']->id,
            'supervisor_id' => $prodSupEmp->id,
        ]);

        $fictionalNames = [
            ['Eko Prasetyo', 'male', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'permanent'],
            ['Fajar Nugroho', 'male', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'permanent'],
            ['Gilang Ramadhan', 'male', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'contract'],
            ['Harianto Wibowo', 'male', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'permanent'],
            ['Indra Gunawan', 'male', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'probation'],
            ['Joko Susilo', 'male', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'permanent'],
            ['Lina Marlina', 'female', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'contract'],
            ['Miftah Farid', 'male', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'permanent'],
            ['Nadia Permata', 'female', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'permanent'],
            ['Oki Saputra', 'male', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'contract'],
            ['Putri Wulandari', 'female', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'permanent'],
            ['Rendi Mahendra', 'male', 'PROD', 'PROD-OP', $prodSupEmp->id, 'operator', 'permanent'],
            ['Surya Darmawan', 'male', 'WH', 'WH-STF', $whSupEmp->id, 'shift', 'permanent'],
            ['Teguh Santika', 'male', 'WH', 'WH-STF', $whSupEmp->id, 'shift', 'contract'],
            ['Umar Bakri', 'male', 'WH', 'WH-STF', $whSupEmp->id, 'shift', 'permanent'],
            ['Vina Oktaviani', 'female', 'WH', 'WH-STF', $whSupEmp->id, 'shift', 'probation'],
            ['Wahyu Hidayat', 'male', 'WH', 'WH-STF', $whSupEmp->id, 'shift', 'permanent'],
            ['Yogi Pratama', 'male', 'QC', 'QC-INS', $qcSupEmp->id, 'shift', 'permanent'],
            ['Zainal Abidin', 'male', 'QC', 'QC-INS', $qcSupEmp->id, 'shift', 'permanent'],
            ['Ayu Kartini', 'female', 'QC', 'QC-INS', $qcSupEmp->id, 'shift', 'contract'],
            ['Bagas Aditya', 'male', 'QC', 'QC-INS', $qcSupEmp->id, 'shift', 'permanent'],
            ['Citra Kirana', 'female', 'QC', 'QC-INS', $qcSupEmp->id, 'shift', 'permanent'],
            ['Dimas Anggara', 'male', 'MAINT', 'MAINT-TECH', $maintSupEmp->id, 'shift', 'permanent'],
            ['Edi Kurnia', 'male', 'MAINT', 'MAINT-TECH', $maintSupEmp->id, 'shift', 'permanent'],
            ['Firman Syahputra', 'male', 'MAINT', 'MAINT-TECH', $maintSupEmp->id, 'shift', 'contract'],
            ['Galih Permana', 'male', 'MAINT', 'MAINT-TECH', $maintSupEmp->id, 'shift', 'permanent'],
        ];

        $allEmployees = collect([
            $hrManagerEmp, $hrStaffEmp, $prodManagerEmp, $prodSupEmp, $whSupEmp,
            $qcSupEmp, $maintSupEmp, $finMgrEmp, $payrollEmp, $demoEmployee,
        ]);

        foreach ($fictionalNames as $idx => [$fullName, $gender, $deptCode, $posCode, $supId, $type, $status]) {
            $num = str_pad((string) ($idx + 11), 3, '0', STR_PAD_LEFT);
            $slug = strtolower(str_replace(' ', '.', $fullName));
            $allEmployees->push($createEmp([
                'employee_code' => "EMP-{$num}",
                'full_name' => $fullName,
                'gender' => $gender,
                'email' => "{$slug}@hris.local",
                'employment_type' => $type,
                'employment_status' => $status,
                'department_id' => $departments[$deptCode]->id,
                'position_id' => $positions[$posCode]->id,
                'supervisor_id' => $supId,
                'work_location_id' => $deptCode === 'WH' ? $whLoc->id : $plantLoc->id,
                'join_date' => $status === 'probation' ? now()->startOfMonth()->toDateString() : now()->subMonths(random_int(4, 36))->toDateString(),
            ]));
        }

        // 6. Shifts
        $schedulingService = app(ShiftSchedulingService::class);
        $morningShift = $schedulingService->createShift([
            'code' => 'MORNING',
            'name' => 'Shift Pagi',
            'start_time' => '07:00',
            'end_time' => '15:00',
            'break_start' => '12:00',
            'break_end' => '13:00',
            'grace_period_minutes' => 15,
            'early_check_in_minutes' => 60,
        ]);
        $afternoonShift = $schedulingService->createShift([
            'code' => 'AFTERNOON',
            'name' => 'Shift Siang',
            'start_time' => '15:00',
            'end_time' => '23:00',
            'break_start' => '18:00',
            'break_end' => '19:00',
            'grace_period_minutes' => 15,
            'early_check_in_minutes' => 60,
        ]);
        $nightShift = $schedulingService->createShift([
            'code' => 'NIGHT',
            'name' => 'Shift Malam',
            'start_time' => '23:00',
            'end_time' => '07:00',
            'break_start' => '03:00',
            'break_end' => '04:00',
            'grace_period_minutes' => 15,
            'early_check_in_minutes' => 60,
        ]);
        $officeShift = $schedulingService->createShift([
            'code' => 'OFFICE',
            'name' => 'Office Non-Shift',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'break_start' => '12:00',
            'break_end' => '13:00',
            'grace_period_minutes' => 15,
            'early_check_in_minutes' => 60,
        ]);

        // 7. Shift Schedules & Historical Attendance
        $today = now()->startOfDay();
        for ($offset = -5; $offset <= 3; $offset++) {
            $date = $today->copy()->addDays($offset)->toDateString();

            foreach ($allEmployees as $index => $emp) {
                $shift = match (true) {
                    $emp->employment_type === 'office' => $officeShift,
                    $emp->id === $demoEmployee->id => $morningShift,
                    $index % 3 === 0 => $nightShift,
                    $index % 2 === 0 => $afternoonShift,
                    default => $morningShift,
                };

                $schedule = $schedulingService->assignSchedule(
                    $emp,
                    $shift,
                    $date,
                    $emp->work_location_id,
                    null,
                    $hrStaffUser
                );

                // Seed historical attendance for past days (not today for demoEmployee so user can test live check-in)
                if ($offset < 0) {
                    $status = 'present';
                    $lateMin = 0;
                    $checkIn = $schedule->starts_at->copy()->subMinutes(5);
                    $checkOut = $schedule->ends_at->copy()->addMinutes(3);
                    $duration = (int) $checkIn->diffInMinutes($checkOut);

                    if ($index % 7 === 0) {
                        $status = 'late';
                        $lateMin = 22;
                        $checkIn = $schedule->starts_at->copy()->addMinutes(22);
                        $duration = (int) $checkIn->diffInMinutes($checkOut);
                    } elseif ($index % 13 === 0 && $offset === -2) {
                        $status = 'absent';
                        $checkIn = null;
                        $checkOut = null;
                        $duration = 0;
                    }

                    Attendance::create([
                        'employee_id' => $emp->id,
                        'schedule_id' => $schedule->id,
                        'work_location_id' => $emp->work_location_id,
                        'work_date' => $date,
                        'status' => $status,
                        'check_in_at' => $checkIn,
                        'check_out_at' => $checkOut,
                        'late_minutes' => $lateMin,
                        'work_duration_minutes' => $duration,
                        'check_in_face_verified' => $checkIn !== null,
                        'check_in_gps_verified' => $checkIn !== null,
                        'check_out_face_verified' => $checkOut !== null,
                        'check_out_gps_verified' => $checkOut !== null,
                    ]);
                }
            }
        }

        // 8. Company Holidays
        CompanyHoliday::create([
            'holiday_date' => now()->addDays(25)->toDateString(),
            'name' => 'Hari Libur Nasional Demo',
            'description' => 'Hari libur nasional terjadwal',
            'is_national' => true,
        ]);

        // 9. Leave Types, Balances & Sample Requests
        $leaveTypes = [
            'ANNUAL' => LeaveType::create(['code' => 'ANNUAL', 'name' => 'Cuti Tahunan', 'default_annual_quota' => 12, 'deducts_balance' => true, 'is_paid' => true, 'requires_document' => false]),
            'SICK' => LeaveType::create(['code' => 'SICK', 'name' => 'Cuti Sakit', 'default_annual_quota' => 14, 'deducts_balance' => true, 'is_paid' => true, 'requires_document' => true]),
            'UNPAID' => LeaveType::create(['code' => 'UNPAID', 'name' => 'Cuti Tanpa Bayar', 'default_annual_quota' => 0, 'deducts_balance' => false, 'is_paid' => false, 'requires_document' => false]),
            'SPECIAL' => LeaveType::create(['code' => 'SPECIAL', 'name' => 'Cuti Khusus', 'default_annual_quota' => 5, 'deducts_balance' => true, 'is_paid' => true, 'requires_document' => false]),
            'PERMISSION' => LeaveType::create(['code' => 'PERMISSION', 'name' => 'Izin Keperluan Mendesak', 'default_annual_quota' => 6, 'deducts_balance' => true, 'is_paid' => true, 'requires_document' => false]),
        ];

        foreach ($allEmployees as $emp) {
            foreach ($leaveTypes as $lt) {
                if (! $lt->deducts_balance) {
                    continue;
                }
                LeaveBalance::create([
                    'employee_id' => $emp->id,
                    'leave_type_id' => $lt->id,
                    'year' => $year,
                    'allocated_days' => $lt->default_annual_quota,
                    'used_days' => 0,
                    'remaining_days' => $lt->default_annual_quota,
                ]);
            }
        }

        LeaveRequest::create([
            'employee_id' => $demoEmployee->id,
            'leave_type_id' => $leaveTypes['ANNUAL']->id,
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'total_days' => 2,
            'reason' => 'Keperluan keluarga di luar kota',
            'status' => 'pending_supervisor',
            'balance_deducted' => false,
        ]);

        LeaveRequest::create([
            'employee_id' => $allEmployees[10]->id,
            'leave_type_id' => $leaveTypes['ANNUAL']->id,
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'total_days' => 1,
            'reason' => 'Urusan administrasi perbankan',
            'status' => 'pending_hr',
            'supervisor_id' => $supervisorUser->id,
            'supervisor_action_at' => now()->subHours(5),
            'balance_deducted' => false,
        ]);

        // 10. Overtime Sample Requests
        OvertimeRequest::create([
            'employee_id' => $demoEmployee->id,
            'overtime_date' => now()->subDays(3)->toDateString(),
            'planned_start' => '15:00',
            'planned_end' => '18:00',
            'planned_minutes' => 180,
            'actual_start' => '15:00',
            'actual_end' => '18:00',
            'actual_minutes' => 180,
            'reason' => 'Penyelesaian target produksi batch #402',
            'status' => 'validated',
            'supervisor_id' => $supervisorUser->id,
            'supervisor_action_at' => now()->subDays(2),
            'hr_validator_id' => $hrManagerUser->id,
            'hr_validated_at' => now()->subDay(),
        ]);

        OvertimeRequest::create([
            'employee_id' => $allEmployees[11]->id,
            'overtime_date' => now()->subDay()->toDateString(),
            'planned_start' => '15:00',
            'planned_end' => '17:30',
            'planned_minutes' => 150,
            'reason' => 'Kalibrasi mesin CNC line 2',
            'status' => 'pending',
        ]);

        // 11. Salary Components & Employee Compensations
        $basicComp = SalaryComponent::create(['code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'income', 'is_fixed' => true, 'default_amount' => 5000000]);
        $fixedComp = SalaryComponent::create(['code' => 'FIXED_ALLOW', 'name' => 'Tunjangan Tetap', 'type' => 'income', 'is_fixed' => true, 'default_amount' => 750000]);
        $mealComp = SalaryComponent::create(['code' => 'MEAL_ALLOW', 'name' => 'Tunjangan Makan', 'type' => 'income', 'is_fixed' => true, 'default_amount' => 500000]);
        $transComp = SalaryComponent::create(['code' => 'TRANS_ALLOW', 'name' => 'Tunjangan Transportasi', 'type' => 'income', 'is_fixed' => true, 'default_amount' => 400000]);
        SalaryComponent::create(['code' => 'OTHER_INC', 'name' => 'Pendapatan Lain', 'type' => 'income', 'is_fixed' => false, 'default_amount' => 0]);
        SalaryComponent::create(['code' => 'OTHER_DED', 'name' => 'Potongan Lain', 'type' => 'deduction', 'is_fixed' => false, 'default_amount' => 0]);

        foreach ($allEmployees as $emp) {
            $level = $emp->position?->level ?? 'operator';
            $basic = match ($level) {
                'manager' => 12000000,
                'supervisor' => 8000000,
                'staff' => 6000000,
                default => 5000000,
            };

            EmployeeSalaryComponent::create(['employee_id' => $emp->id, 'salary_component_id' => $basicComp->id, 'amount' => $basic, 'effective_from' => now()->startOfYear()->toDateString(), 'is_active' => true]);
            EmployeeSalaryComponent::create(['employee_id' => $emp->id, 'salary_component_id' => $fixedComp->id, 'amount' => $level === 'manager' ? 2000000 : 750000, 'effective_from' => now()->startOfYear()->toDateString(), 'is_active' => true]);
            EmployeeSalaryComponent::create(['employee_id' => $emp->id, 'salary_component_id' => $mealComp->id, 'amount' => 500000, 'effective_from' => now()->startOfYear()->toDateString(), 'is_active' => true]);
            EmployeeSalaryComponent::create(['employee_id' => $emp->id, 'salary_component_id' => $transComp->id, 'amount' => 400000, 'effective_from' => now()->startOfYear()->toDateString(), 'is_active' => true]);
        }

        // 12. Payroll Periods (1 Published previous month + 1 Draft current month)
        $payrollService = app(PayrollService::class);
        $prevStart = now()->subMonthNoOverflow()->startOfMonth();
        $prevEnd = now()->subMonthNoOverflow()->endOfMonth();

        $publishedPeriod = PayrollPeriod::create([
            'code' => 'PAY-'.$prevStart->format('Y-m'),
            'name' => 'Payroll '.$prevStart->format('F Y'),
            'start_date' => $prevStart->toDateString(),
            'end_date' => $prevEnd->toDateString(),
            'pay_date' => $prevEnd->toDateString(),
            'status' => 'draft',
            'overtime_hourly_rate' => 25000,
            'absence_daily_deduction' => 100000,
        ]);
        $payrollService->generateDraft($publishedPeriod, $payrollUser);
        $payrollService->publish($publishedPeriod, $payrollUser);

        $currStart = now()->startOfMonth();
        $currEnd = now()->endOfMonth();
        $draftPeriod = PayrollPeriod::create([
            'code' => 'PAY-'.$currStart->format('Y-m'),
            'name' => 'Payroll '.$currStart->format('F Y'),
            'start_date' => $currStart->toDateString(),
            'end_date' => $currEnd->toDateString(),
            'pay_date' => $currEnd->toDateString(),
            'status' => 'draft',
            'overtime_hourly_rate' => 25000,
            'absence_daily_deduction' => 100000,
        ]);
        $payrollService->generateDraft($draftPeriod, $payrollUser);

        // 13. Notifications & Audit Log
        AppNotification::create([
            'user_id' => $employeeUser->id,
            'type' => 'system_info',
            'title' => 'Selamat Datang di Manufacturing HRIS',
            'message' => 'Silakan lakukan Registrasi Wajah sebelum mencoba absensi biometrik & GPS.',
            'action_url' => route('face.enrollment', [], false),
        ]);

        AuditLog::create([
            'actor_user_id' => $adminUser->id,
            'action' => 'demo_data_seeded',
            'entity_type' => 'System',
            'entity_id' => null,
            'description' => 'Local demonstration dataset initialized without fake biometric templates or GPS coordinates.',
            'created_at' => now(),
        ]);
    }
}
