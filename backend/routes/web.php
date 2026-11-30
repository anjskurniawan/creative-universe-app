<?php

use App\Http\Controllers\DirectMessagesController;
use App\Http\Controllers\NotificationCenterController;
use App\Http\Controllers\Auth\AccountActivityController;
use App\Http\Controllers\Auth\AccountManagementController;
use App\Http\Controllers\Auth\AccountSettingsController;
use App\Http\Controllers\Auth\DepartmentChangeController;
use App\Http\Controllers\Auth\DoranSessionController;
use App\Http\Controllers\Auth\LocalSessionController;
use App\Http\Controllers\Auth\OnboardingController;
use App\Http\Controllers\Auth\OwnAccountController;
use App\Http\Middleware\EnsureAccountAccess;
use App\Http\Middleware\EnsureOnboardingComplete;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::prefix('api/auth')->group(function () {
    Route::post('/doran/login', [DoranSessionController::class, 'store'])->middleware('throttle:5,1,doran-login');
    Route::post('/local/login', [LocalSessionController::class, 'store'])->middleware('throttle:5,1,local-login');

    Route::middleware(['auth:web', EnsureAccountAccess::class])->group(function () {
        Route::get('/me', [LocalSessionController::class, 'show']);
        Route::get('/account/preferences', [AccountSettingsController::class, 'preferences'])->middleware(EnsureOnboardingComplete::class);
        Route::patch('/account/preferences', [AccountSettingsController::class, 'updatePreferences'])->middleware(EnsureOnboardingComplete::class);
        Route::post('/account/password', [AccountSettingsController::class, 'changePassword'])->middleware(EnsureOnboardingComplete::class);
        Route::get('/account/photo', [AccountSettingsController::class, 'photo'])->middleware(EnsureOnboardingComplete::class);
        Route::post('/account/photo', [AccountSettingsController::class, 'uploadPhoto'])->middleware(EnsureOnboardingComplete::class);
        Route::delete('/account/photo', [AccountSettingsController::class, 'removePhoto'])->middleware(EnsureOnboardingComplete::class);
        Route::get('/account', [OwnAccountController::class, 'show']);
        Route::patch('/account', [OwnAccountController::class, 'update']);
        Route::post('/logout-all', [OwnAccountController::class, 'logoutAll']);
        Route::get('/account/sessions', [AccountActivityController::class, 'sessions'])->middleware(EnsureOnboardingComplete::class);
        Route::delete('/account/sessions/{session}', [AccountActivityController::class, 'revoke'])->whereNumber('session')->middleware(EnsureOnboardingComplete::class);
        Route::get('/account/login-history', [AccountActivityController::class, 'history'])->middleware(EnsureOnboardingComplete::class);
        Route::get('/local/accounts', [LocalSessionController::class, 'accounts']);
        Route::get('/local/accounts/{user}', [LocalSessionController::class, 'account'])->whereNumber('user');
        Route::patch('/local/accounts/{user}/access', [LocalSessionController::class, 'updateAccess'])->whereNumber('user');
        Route::post('/local/accounts/{user}/management', [AccountManagementController::class, 'update'])->whereNumber('user');
        Route::get('/local/accounts/{user}/history', [AccountManagementController::class, 'history'])->whereNumber('user');
        Route::post('/logout', [LocalSessionController::class, 'destroy']);

        Route::get('/role-accounts', [AccountManagementController::class, 'roleDirectory']);
        Route::get('/departments', [DepartmentChangeController::class, 'index']);
        Route::patch('/department', [DepartmentChangeController::class, 'update']);
        Route::patch('/local/accounts/{user}/department', [DepartmentChangeController::class, 'update'])->whereNumber('user');
        Route::get('/onboarding', [OnboardingController::class, 'show']);
        Route::post('/onboarding', [OnboardingController::class, 'store'])->block();
        Route::get('/creative-approvals', [OnboardingController::class, 'index']);
        Route::get('/creative-approvals/{application}', [OnboardingController::class, 'review'])->whereNumber('application');
        Route::post('/creative-approvals/{application}/decision', [OnboardingController::class, 'decide'])->whereNumber('application');
    });
});

Route::get('/', function () {
    return view('welcome');
});

Route::get('/api/admin/dashboard', [LocalSessionController::class, 'dashboard'])
    ->middleware(['auth:web', EnsureAccountAccess::class]);

Route::get('/api/admin/dashboard/activity', [LocalSessionController::class, 'dashboardActivity'])
    ->middleware(['auth:web', EnsureAccountAccess::class]);

Route::get('/api/admin/dashboard/operations', [LocalSessionController::class, 'operationalOverview'])
    ->middleware(['auth:web', EnsureAccountAccess::class]);

Route::post('/api/admin/dashboard/operations', [LocalSessionController::class, 'runOperationalChecks'])
    ->middleware(['auth:web', EnsureAccountAccess::class, 'throttle:6,1']);

Route::get('/api/admin/dashboard/maintenance/{reference?}', [LocalSessionController::class, 'maintenanceOverview'])
    ->whereUuid('reference')->middleware(['auth:web', EnsureAccountAccess::class]);

Route::post('/api/admin/dashboard/maintenance', [LocalSessionController::class, 'runMaintenanceAction'])
    ->middleware(['auth:web', EnsureAccountAccess::class, 'throttle:12,1,maintenance-actions']);

Route::get('/api/creative-leadership/dashboard', [OnboardingController::class, 'leadershipDashboard'])
    ->middleware(['auth:web', EnsureAccountAccess::class, EnsureOnboardingComplete::class]);

Route::get('/api/home', \App\Http\Controllers\PortalHomeController::class)
    ->middleware(['auth:web', EnsureAccountAccess::class]);

Route::prefix('api/messages')->middleware(['auth:web', EnsureAccountAccess::class, EnsureOnboardingComplete::class])->group(function () {
    Route::get('/contacts', [DirectMessagesController::class, 'contacts']);
    Route::get('/conversations', [DirectMessagesController::class, 'index']);
    Route::post('/conversations', [DirectMessagesController::class, 'open']);
    Route::patch('/conversations/{conversation}/preferences', [DirectMessagesController::class, 'preferences'])->whereNumber('conversation');
    Route::post('/conversations/{conversation}/read', [DirectMessagesController::class, 'markRead'])->whereNumber('conversation');
    Route::get('/conversations/{conversation}/media', [DirectMessagesController::class, 'media'])->whereNumber('conversation');
    Route::get('/conversations/{conversation}/attachments/{attachment}', [DirectMessagesController::class, 'download'])->whereNumber('conversation')->whereNumber('attachment');
    Route::post('/conversations/{conversation}/attachments', [DirectMessagesController::class, 'sendAttachment'])->whereNumber('conversation');
    Route::get('/conversations/{conversation}/messages', [DirectMessagesController::class, 'history'])->whereNumber('conversation');
    Route::post('/conversations/{conversation}/messages', [DirectMessagesController::class, 'send'])->whereNumber('conversation');
});

Route::prefix('api/notifications')->middleware(['auth:web', EnsureAccountAccess::class, EnsureOnboardingComplete::class])->group(function () {
    Route::get('/', [NotificationCenterController::class, 'index']);
    Route::post('/read-all', [NotificationCenterController::class, 'readAll']);
    Route::post('/{notification}/read', [NotificationCenterController::class, 'read'])->whereNumber('notification');
    Route::post('/{notification}/open', [NotificationCenterController::class, 'open'])->whereNumber('notification');
});
