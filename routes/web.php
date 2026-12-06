<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\FinancialTransactionController;
use App\Http\Controllers\GeneralSettingsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PhysicalAssessmentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UnitExportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkoutPlanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('home')
        : app(AuthenticatedSessionController::class)->create();
})->name('login');

Route::view('/api/docs', 'api.docs')->name('api.docs');
Route::get('/api/openapi.yaml', function () {
    return response(file_get_contents(base_path('openapi.yaml')), 200, [
        'Content-Type' => 'application/yaml; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
    ]);
})->name('api.openapi');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/home', HomeController::class)->name('home');
    Route::get('/panel', PanelController::class)->name('panel');
    Route::get('/dashboard', DashboardController::class)->middleware('can:view-dashboard')->name('dashboard');

    Route::get('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/meus-dados', [StudentController::class, 'myData'])->name('students.me');
    Route::get('/minha-matricula', [EnrollmentController::class, 'myHistory'])->middleware('can:view-student-enrollment')->name('student-enrollment.history');
    Route::get('/meu-treino', [WorkoutPlanController::class, 'myHistory'])->middleware('can:view-student-workout')->name('student-workout.history');
    Route::get('/minha-frequencia', [AttendanceController::class, 'myHistory'])->middleware('can:view-student-attendance')->name('student-attendance.history');
    Route::get('/minhas-avaliacoes', [PhysicalAssessmentController::class, 'myHistory'])->name('assessments.mine');

    Route::middleware('can:view-student-attendance')->group(function (): void {
        Route::get('/meu-treino/presenca', [AttendanceController::class, 'studentCreate'])->name('student-attendance.create');
        Route::post('/meu-treino/presenca', [AttendanceController::class, 'studentStore'])->name('student-attendance.store');
    });

    Route::resource('students', StudentController::class)->middleware('can:view-students');

    Route::middleware('can:view-teachers')->group(function (): void {
        Route::resource('teachers', TeacherController::class);
        Route::get('/teachers/{teacher}/students', [TeacherController::class, 'students'])->name('teachers.students');
    });
    Route::get('/meus-alunos', [TeacherController::class, 'myStudents'])->middleware('can:view-teacher-students')->name('teachers.my-students');

    Route::middleware('can:view-units')->group(function (): void {
        Route::resource('units', UnitController::class);
        Route::post('/units/{unit}', [UnitController::class, 'update'])->name('units.update.post');
    });
    Route::get('/units/{unit}/export', UnitExportController::class)->middleware('can:manage-settings')->name('units.export');

    Route::resource('employees', EmployeeController::class)->middleware('can:view-employees');
    Route::resource('users', UserController::class)->middleware('can:manage-users');

    Route::middleware('can:manage-settings')->group(function (): void {
        Route::get('/configuracoes', [GeneralSettingsController::class, 'index'])->name('settings.index');
        Route::put('/configuracoes', [GeneralSettingsController::class, 'update'])->name('settings.update');
    });
    Route::get('/configuracoes/theme', [GeneralSettingsController::class, 'theme'])->name('settings.theme');

    Route::resource('plans', PlanController::class)->middleware('can:view-plans');

    Route::middleware('can:view-enrollments')->group(function (): void {
        Route::resource('enrollments', EnrollmentController::class);
        Route::get('/students/{student}/enrollments/history', [EnrollmentController::class, 'history'])->name('students.enrollments.history');
    });

    Route::middleware('can:view-financial')->group(function (): void {
        Route::get('/financial/cash-flow', [FinancialTransactionController::class, 'cashFlow'])->name('financial.cash-flow');
        Route::resource('financial', FinancialTransactionController::class)->parameters(['financial' => 'financial']);
        Route::post('/financial/{financial}/mark-paid', [FinancialTransactionController::class, 'markPaid'])->name('financial.mark-paid');
        Route::get('/financial/{financial}/receipt', [FinancialTransactionController::class, 'receipt'])->name('financial.receipt');
        Route::get('/financial/{financial}/receive', [FinancialTransactionController::class, 'receive'])->name('financial.receive');
        Route::get('/financial/{financial}/audit', [FinancialTransactionController::class, 'audit'])->name('financial.audit');
        Route::post('/financial/{financial}/reverse', [FinancialTransactionController::class, 'reversePayment'])->name('financial.reverse');
    });
    Route::middleware('can:view-student-financial')->group(function (): void {
        Route::get('/meu-financeiro', [FinancialTransactionController::class, 'studentIndex'])->name('student-financial.index');
        Route::get('/meu-financeiro/{financial}', [FinancialTransactionController::class, 'studentShow'])->name('student-financial.show');
    });

    Route::middleware('can:view-attendances')->group(function (): void {
        Route::resource('attendances', AttendanceController::class)->only(['index', 'create', 'store']);
        Route::get('/students/{student}/attendances', [AttendanceController::class, 'studentHistory'])->name('attendances.student-history');
    });

    Route::resource('exercises', ExerciseController::class)->middleware('can:view-exercises');

    Route::middleware('can:view-workout-plans')->group(function (): void {
        Route::resource('workout-plans', WorkoutPlanController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
        Route::get('/students/{student}/workout-plans/history', [WorkoutPlanController::class, 'studentHistory'])->name('workout-plans.student-history');
    });

    Route::middleware('can:view-assessments')->group(function (): void {
        Route::resource('assessments', PhysicalAssessmentController::class)->only(['index', 'create', 'store']);
        Route::get('/assessments/{student}/history', [PhysicalAssessmentController::class, 'history'])->name('assessments.history');
        Route::get('/assessments/{student}/comparison', [PhysicalAssessmentController::class, 'comparison'])->name('assessments.comparison');
    });

    Route::resource('announcements', AnnouncementController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::resource('announcements', AnnouncementController::class)->only(['index', 'show'])->middleware('can:view-announcements');

    Route::middleware('can:view-messages')->group(function (): void {
        Route::resource('messages', MessageController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('/messages/{message}/reply', [MessageController::class, 'reply'])->name('messages.reply');
    });

    Route::middleware('can:view-reports')->group(function (): void {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('/reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
    });
});

require __DIR__.'/auth.php';
