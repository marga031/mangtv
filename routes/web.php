<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerNotificationController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\OwnerStaffDashboardController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\PaymentHistoryController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RecordArchiveController;
use App\Http\Controllers\ReservationPaymentController;
use App\Http\Controllers\ReservationSlotController;
use App\Http\Controllers\ShopSettingsController;
use App\Http\Controllers\StaffInvitationController;
use App\Http\Middleware\LogOwnerStaffActivity;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('home');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [RegistrationController::class, 'register'])->name('register.store');
    Route::post('/password/forgot', [PasswordRecoveryController::class, 'requestOtp'])
        ->middleware('throttle:10,1')
        ->name('password.otp.request');
    Route::post('/password/verify-otp', [PasswordRecoveryController::class, 'verifyOtp'])
        ->middleware('throttle:20,1')
        ->name('password.otp.verify');
    Route::post('/password/update', [PasswordRecoveryController::class, 'updatePassword'])
        ->middleware('throttle:10,1')
        ->name('password.update');
    Route::get('/staff/setup/{token}', [StaffInvitationController::class, 'show'])->name('staff.setup');
    Route::post('/staff/setup/{token}', [StaffInvitationController::class, 'complete'])->name('staff.setup.complete');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
Route::get('/ownerstaff/dashboard', [OwnerStaffDashboardController::class, 'index'])
    ->middleware(['auth', 'role:staff,owner'])
    ->name('ownerstaff.dashboard');

Route::middleware(['auth', 'role:owner', LogOwnerStaffActivity::class])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [OwnerStaffDashboardController::class, 'index'])->name('dashboard');
    Route::get('/reservations', [ManagementController::class, 'reservations'])->name('reservations.index');
    Route::patch('/reservations/{reservationId}', [ManagementController::class, 'updateReservation'])->name('reservations.update');
    Route::get('/payments', [ReservationPaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/quote', [ReservationPaymentController::class, 'quote'])->name('payments.quote');
    Route::post('/payments/{reservationId}', [ReservationPaymentController::class, 'store'])->whereNumber('reservationId')->name('payments.store');
    Route::get('/slots', [ReservationSlotController::class, 'index'])->name('slots.index');
    Route::post('/slots', [ReservationSlotController::class, 'store'])->name('slots.store');
    Route::patch('/slots/{slotId}', [ReservationSlotController::class, 'update'])->name('slots.update');
    Route::delete('/slots/{slotId}', [ReservationSlotController::class, 'destroy'])->name('slots.destroy');
    Route::get('/customers', [ManagementController::class, 'customers'])->name('customers.index');
    Route::get('/customers/{customerId}', [ManagementController::class, 'customer'])->name('customers.show');
    Route::get('/services', [OwnerController::class, 'services'])->name('services.index');
    Route::post('/services', [OwnerController::class, 'storeService'])->name('services.store');
    Route::put('/services/{serviceId}', [OwnerController::class, 'updateService'])->name('services.update');
    Route::delete('/services/{serviceId}', [OwnerController::class, 'deleteService'])->name('services.delete');
    Route::get('/expenses', [OwnerController::class, 'expenses'])->name('expenses.index');
    Route::post('/expenses', [OwnerController::class, 'storeExpense'])->name('expenses.store');
    Route::put('/expenses/{expenseId}', [OwnerController::class, 'updateExpense'])->whereNumber('expenseId')->name('expenses.update');
    Route::delete('/expenses/{expenseId}', [OwnerController::class, 'deleteExpense'])->whereNumber('expenseId')->name('expenses.delete');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/settings', [ShopSettingsController::class, 'edit'])->name('settings.edit');
    Route::get('/archives', [RecordArchiveController::class, 'index'])->name('archives.index');
    Route::post('/archives/{archiveId}/restore', [RecordArchiveController::class, 'restore'])->whereNumber('archiveId')->name('archives.restore');
    Route::put('/settings', [ShopSettingsController::class, 'update'])->name('settings.update');
    Route::get('/team', [AccountController::class, 'index'])->name('team.index');
    Route::post('/team', [AccountController::class, 'store'])->name('team.store');
    Route::patch('/team/{userId}/status', [AccountController::class, 'updateStatus'])->name('team.status');
    Route::patch('/team/{userId}/password', [AccountController::class, 'updatePassword'])->name('team.password');
    Route::patch('/account/password', [AccountController::class, 'updateOwnPassword'])->name('account.password');
});

Route::middleware(['auth', 'role:customer'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/dashboard', [CustomerController::class, 'dashboard'])->name('dashboard');
    Route::get('/reservations/create', [CustomerController::class, 'createReservation'])->name('reservations.create');
    Route::get('/reservations/book', [CustomerController::class, 'createReservationBook'])->name('reservations.book');
    Route::get('/reservations', [CustomerController::class, 'reservations'])->name('reservations.index');
    Route::get('/reservations/availability', [CustomerController::class, 'reservationAvailability'])->name('reservations.availability');
    Route::post('/reservations/quote', [CustomerController::class, 'quoteReservation'])->name('reservations.quote');
    Route::post('/reservations', [CustomerController::class, 'storeReservation'])->name('reservations.store');
    Route::patch('/reservations/{reservation}/cancel', [CustomerController::class, 'cancelReservation'])->name('reservations.cancel');
    Route::get('/profile-picture', [CustomerController::class, 'profilePicture'])->name('profile-picture');
    Route::post('/profile-picture', [CustomerController::class, 'updateProfilePicture'])->name('profile-picture.update');
    Route::get('/notifications', [CustomerController::class, 'notifications'])->name('notifications.index');
    Route::patch('/notifications/read', [CustomerController::class, 'markNotificationsRead'])->name('notifications.read');
    Route::patch('/notifications/{notification}/read', [CustomerNotificationController::class, 'markOne'])->whereNumber('notification')->name('notifications.read.one');
    Route::get('/payments', [PaymentHistoryController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}/receipt', [PaymentHistoryController::class, 'receipt'])->whereNumber('payment')->name('payments.receipt');
    Route::get('/settings', [CustomerController::class, 'settings'])->name('settings');
    Route::put('/settings', [CustomerController::class, 'updateSettings'])->name('settings.update');
    Route::delete('/account', [CustomerController::class, 'deleteAccount'])->name('account.delete');
});

Route::middleware(['auth', 'role:staff,owner', LogOwnerStaffActivity::class])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/dashboard', [OwnerStaffDashboardController::class, 'index'])->name('dashboard');
    Route::get('/reservations', [ManagementController::class, 'reservations'])->name('reservations.index');
    Route::patch('/reservations/{reservationId}/status', [ManagementController::class, 'updateReservation'])->name('reservations.update');
    Route::get('/payments', [ReservationPaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/quote', [ReservationPaymentController::class, 'quote'])->name('payments.quote');
    Route::post('/payments/{reservationId}', [ReservationPaymentController::class, 'store'])->whereNumber('reservationId')->name('payments.store');
    Route::get('/customers', [ManagementController::class, 'customers'])->name('customers.index');
    Route::get('/customers/{customerId}', [ManagementController::class, 'customer'])->name('customers.show');
});
