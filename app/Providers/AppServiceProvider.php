<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Http\Middleware\ApiJwtMiddleware;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Policies\AttendancePolicy;
use App\Policies\EnrollmentPolicy;
use App\Policies\PlanPolicy;
use App\Policies\StudentPolicy;
use App\Policies\TeacherPolicy;
use App\Policies\UserPolicy;
use App\Services\BrandingService;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(BrandingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        View::composer('*', function (ViewInstance $view): void {
            $systemSettings = app(BrandingService::class)->forUser(auth()->user());
            $view->with('systemSettings', $systemSettings);

            if (filled($systemSettings['brand_logo_path'] ?? null)) {
                $logoPath = 'storage/'.ltrim((string) $systemSettings['brand_logo_path'], '/');

                config([
                    'adminlte.logo_img' => $logoPath,
                    'adminlte.auth_logo.img.path' => $logoPath,
                ]);
            }
        });

        Gate::policy(StudentProfile::class, StudentPolicy::class);
        Gate::policy(TeacherProfile::class, TeacherPolicy::class);
        Gate::policy(Enrollment::class, EnrollmentPolicy::class);
        Gate::policy(Attendance::class, AttendancePolicy::class);
        Gate::policy(Plan::class, PlanPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        $this->defineGates();

        RateLimiter::for('api', static fn (Request $request): Limit => $request->attributes->has(ApiJwtMiddleware::INTERNAL_USER_ATTRIBUTE)
            ? Limit::none()
            : Limit::perMinute(120)->by($request->user()?->getKey() ?: $request->ip()));
    }

    /**
     * Register the role-based abilities used by routes, menus and views.
     */
    private function defineGates(): void
    {
        $allow = static fn (UserRole ...$roles): Closure => static fn (User $user): bool => in_array($user->role, $roles, true);

        Gate::define('view-dashboard', $allow(UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER, UserRole::STUDENT));
        Gate::define('view-cadastros', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('view-students', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('delete-students', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('students-show', $allow(UserRole::STUDENT));
        Gate::define('view-teachers', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('delete-teachers', $allow(UserRole::ADMIN));
        Gate::define('view-units', $allow(UserRole::ADMIN));
        Gate::define('view-employees', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('delete-employees', $allow(UserRole::ADMIN));
        Gate::define('view-plans', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('view-enrollments', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('view-financial', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('reverse-financial-payments', $allow(UserRole::ADMIN));
        Gate::define('view-student-financial', $allow(UserRole::STUDENT));
        Gate::define('view-attendances', $allow(UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER));
        Gate::define('view-exercises', $allow(UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER));
        Gate::define('manage-exercises', $allow(UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER));
        Gate::define('view-workout-plans', $allow(UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER));
        Gate::define('view-assessments', $allow(UserRole::ADMIN, UserRole::MANAGER, UserRole::TEACHER));
        Gate::define('view-teacher-students', $allow(UserRole::TEACHER));
        Gate::define('view-student-enrollment', $allow(UserRole::STUDENT));
        Gate::define('view-student-workout', $allow(UserRole::STUDENT));
        Gate::define('view-student-attendance', $allow(UserRole::STUDENT));
        Gate::define('view-announcements', $allow(...UserRole::cases()));
        Gate::define('manage-announcements', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('view-messages', $allow(...UserRole::cases()));
        Gate::define('view-reports', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('manage-users', $allow(UserRole::ADMIN, UserRole::MANAGER));
        Gate::define('manage-settings', $allow(UserRole::ADMIN));
    }
}
