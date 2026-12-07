<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollRecord;
use App\Models\SystemSetting;
use App\Policies\EmployeePolicy;
use App\Policies\FaceProfilePolicy;
use App\Policies\LeaveRequestPolicy;
use App\Policies\OvertimeRequestPolicy;
use App\Policies\PayrollRecordPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('partials.pagination');

        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(PayrollRecord::class, PayrollRecordPolicy::class);
        Gate::policy(LeaveRequest::class, LeaveRequestPolicy::class);
        Gate::policy(OvertimeRequest::class, OvertimeRequestPolicy::class);
        Gate::policy(EmployeeFaceProfile::class, FaceProfilePolicy::class);

        View::composer('layouts.app', function ($view) {
            $unreadCount = 0;
            $companyName = config('app.name', 'Manufacturing HRIS');

            if (Auth::check() && Schema::hasTable('notifications')) {
                $unreadCount = AppNotification::query()
                    ->where('user_id', Auth::id())
                    ->where('is_read', false)
                    ->count();
            }

            if (Schema::hasTable('system_settings')) {
                $companyName = SystemSetting::getValue('company_name', $companyName);
            }

            $view->with([
                'unreadNotificationCount' => $unreadCount,
                'companyName' => $companyName,
            ]);
        });
    }
}
