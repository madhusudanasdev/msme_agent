<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\CashFlowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GovernmentSchemeController;
use App\Http\Controllers\MonthlyCashFlowController;
use App\Http\Controllers\MonthlyComparisonController;
use App\Http\Controllers\PaymentRecordController;
use App\Http\Controllers\SchemeDocumentAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:access-business-area')->group(function () {
    Route::get('/', [CashFlowController::class, 'show'])->name('cash-flow.show');
    Route::post('/', [CashFlowController::class, 'analyze']);
    Route::post('/analyze', [CashFlowController::class, 'analyze'])->name('cash-flow.analyze');
});

Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth', ['registering' => true])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::view('/login', 'auth', ['registering' => false])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', function (string $token) {
        return response()->view('auth.reset-password', ['token' => $token], headers: [
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store',
        ]);
    })->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'can:manage-scheme-documents'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::put('/users/{user}/status', [AdminUserController::class, 'update'])->whereNumber('user')->name('users.update');
    Route::prefix('scheme-documents')->name('scheme-documents.')
        ->controller(SchemeDocumentAdminController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'upload')->name('upload');
            Route::get('/{draft}', 'preview')->whereNumber('draft')->name('preview');
            Route::get('/{draft}/pdf', 'download')->whereNumber('draft')->name('download');
            Route::put('/{draft}', 'update')->whereNumber('draft')->name('update');
            Route::put('/{draft}/publish', 'publish')->whereNumber('draft')->name('publish');
        });
});

Route::middleware(['auth', 'can:access-business-area'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [BusinessProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/personal', [BusinessProfileController::class, 'updatePersonal'])->name('profile.personal.update');
    Route::put('/profile', [BusinessProfileController::class, 'update'])->name('profile.update');

    Route::get('/schemes', [GovernmentSchemeController::class, 'show'])->name('schemes.show');
    Route::post('/schemes/search', [GovernmentSchemeController::class, 'search'])->name('schemes.search');

    Route::prefix('/payments/{type}')->controller(PaymentRecordController::class)->name('payments.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{record}/edit', 'edit')->whereNumber('record')->name('edit');
        Route::put('/{record}', 'update')->whereNumber('record')->name('update');
        Route::post('/{record}/paid', 'markPaid')->whereNumber('record')->name('paid');
        Route::post('/{record}/unpaid', 'markUnpaid')->whereNumber('record')->name('unpaid');
    });

    Route::get('/months', [MonthlyCashFlowController::class, 'index'])->name('months.index');
    Route::get('/months/compare', [MonthlyComparisonController::class, 'show'])->name('months.compare');
    Route::post('/months/compare/explain', [MonthlyComparisonController::class, 'explain'])->name('months.compare.explain');
    Route::get('/months/create', [MonthlyCashFlowController::class, 'create'])->name('months.create');
    Route::post('/months', [MonthlyCashFlowController::class, 'store'])->name('months.store');

    Route::prefix('/months/{month}')->where(['month' => '[1-9][0-9]{0,18}'])->group(function () {
        Route::get('/', [MonthlyCashFlowController::class, 'show'])->name('months.show');
        Route::get('/edit', [MonthlyCashFlowController::class, 'edit'])->name('months.edit');
        Route::put('/', [MonthlyCashFlowController::class, 'update'])->name('months.update');
        Route::post('/analyze', [MonthlyCashFlowController::class, 'analyze'])->name('months.analyze');
    });
});

Route::get('/deployment-test', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Automatic CI/CD deployment is working',
        'version' => '1.0.1'
    ]);
});
