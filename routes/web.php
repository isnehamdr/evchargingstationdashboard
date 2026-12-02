<?php

use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RevenuePaymentController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SignupController;
use App\Http\Controllers\StationController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\CommissionController;
use App\Http\Controllers\DashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

/*
| 1. Any logged-in user
*/
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
| 2. Super admin only: operators, driver management, announcements
*/
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/admin-tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::post('/admin-tenants', [TenantController::class, 'store'])->name('tenants.store');
    Route::put('/admin-tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');

    Route::post('/ourdrivers', [DriverController::class, 'store'])->name('ourdrivers.store');
    Route::put('/ourdrivers/{driver}', [DriverController::class, 'updateStatus'])->name('ourdrivers.update');
    Route::delete('/ourdrivers/{driver}', [DriverController::class, 'destroy'])->name('ourdrivers.destroy');

    Route::get('/admin-commission', [CommissionController::class, 'index'])->name('commission.index');
Route::post('/admin-commission/{tenant}/settle', [CommissionController::class, 'settle'])->name('commission.settle');

    Route::post('/ournotifications', [AdminNotificationController::class, 'store'])->name('ournotifications.store');
});

/*
| 3. Operations pages: super admin and the whole operator team
*/
Route::middleware(['auth', 'tenant.active', 'role:super_admin,owner,manager,staff'])->group(function () {

    // Route::get('/dashboard', function () {
    //     return Inertia::render('Dashboard');
    // })->middleware('verified')->name('dashboard');

    // inside the operations middleware group, replace the old dashboard route with:
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('verified')
    ->name('dashboard');

    // Stations Map
Route::get('/admin-station/map', [StationController::class, 'map'])->name('stations.map');

    // Stations
    Route::get('/admin-station', function () {
        return Inertia::render('AdminPages/Station');
    });
    Route::get('/ourstation', [StationController::class, 'index'])->name('ourstation.index');
    Route::post('/ourstation', [StationController::class, 'store'])->name('ourstation.store');
    Route::post('/ourstation/images', [StationController::class, 'uploadImage'])->name('ourstation.images');
    Route::get('/ourstation/{station}', [StationController::class, 'manage'])->name('ourstation.manage');
    Route::put('/ourstation/{station}', [StationController::class, 'update'])->name('ourstation.update');
    Route::delete('/ourstation/{station}', [StationController::class, 'destroy'])->name('ourstation.destroy');

    
// Bookings (created by drivers in the app; operators view and update status)
Route::get('/admin-booking', [BookingController::class, 'index'])->name('ourbooking.index');
Route::put('/ourbooking/{booking}', [BookingController::class, 'update'])->name('ourbooking.update');

    // Drivers (read-only list)
    Route::get('/admin-drivers', [DriverController::class, 'index'])->name('ourdrivers.index');

    // Notifications
    Route::get('/admin-notifications', [AdminNotificationController::class, 'index'])->name('ournotifications.index');
    Route::put('/ournotifications/read-all', [AdminNotificationController::class, 'markAllRead'])->name('ournotifications.readAll');
    Route::delete('/ournotifications/clear-read', [AdminNotificationController::class, 'clearRead'])->name('ournotifications.clearRead');
    Route::put('/ournotifications/{notification}/read', [AdminNotificationController::class, 'markRead'])->name('ournotifications.read');
    Route::delete('/ournotifications/{notification}', [AdminNotificationController::class, 'destroy'])->name('ournotifications.destroy');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::put('/settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications');

    Route::put('/ourstation/{station}/connectors/{connector}/status', [StationController::class, 'updateConnectorStatus'])
    ->name('ourstation.connector.status');

});

/*
| 4. Money pages: not for staff
*/
Route::middleware(['auth', 'tenant.active', 'role:super_admin,owner,manager'])->group(function () {
    Route::get('/admin-revenue', [RevenuePaymentController::class, 'index'])->name('ourrevenue.index');
});

Route::get('/admin-revenue/export', [RevenuePaymentController::class, 'export'])
    ->name('ourrevenue.export');
/*
| 5. Owner only: team and company settings
*/
Route::middleware(['auth', 'tenant.active', 'role:owner'])->group(function () {
    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::post('/team', [TeamController::class, 'store'])->name('team.store');
    Route::put('/team/{member}', [TeamController::class, 'update'])->name('team.update');
    Route::delete('/team/{member}', [TeamController::class, 'destroy'])->name('team.destroy');

Route::post('/settings/plan/upgrade', [SettingsController::class, 'requestUpgrade'])
    ->middleware('throttle:3,60')
    ->name('settings.plan.upgrade');

    Route::put('/settings/organization', [SettingsController::class, 'updateOrganization'])->name('settings.organization');
    Route::put('/settings/payments', [SettingsController::class, 'updatePayments'])->name('settings.payments');
});


Route::get('/pay/khalti/return', [PaymentCallbackController::class, 'khaltiReturn'])->name('pay.khalti.return');
Route::get('/pay/esewa/success', [PaymentCallbackController::class, 'esewaSuccess'])->name('pay.esewa.success');
Route::get('/pay/esewa/failure', [PaymentCallbackController::class, 'esewaFailure'])->name('pay.esewa.failure');
Route::get('/pay/esewa/{reference}/form', [PaymentCallbackController::class, 'esewaForm'])
    ->name('pay.esewa.form')->middleware('signed');

// Public sign-up for new operators
Route::middleware('guest')->group(function () {
    Route::get('/signup', [SignupController::class, 'show'])->name('signup');
    Route::post('/signup', [SignupController::class, 'store'])->middleware('throttle:5,60')->name('signup.store');
});

Route::redirect('/register', '/signup')->name('register');

require __DIR__.'/auth.php';