<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Passenger\ScheduleController as PassengerScheduleController;
use App\Http\Controllers\Api\V1\Passenger\BookingController as PassengerBookingController;
use App\Http\Controllers\Api\V1\Passenger\DashboardController as PassengerDashboardController;
use App\Http\Controllers\Api\V1\Passenger\PaymentController as PassengerPaymentController;
use App\Http\Controllers\Api\V1\Operator\DashboardController as OperatorDashboardController;
use App\Http\Controllers\Api\V1\Operator\VesselController;
use App\Http\Controllers\Api\V1\Operator\PortController;
use App\Http\Controllers\Api\V1\Operator\RouteController;
use App\Http\Controllers\Api\V1\Operator\ScheduleController;
use App\Http\Controllers\Api\V1\Operator\AccommodationClassController;
use App\Http\Controllers\Api\V1\Operator\BookingController as OperatorBookingController;
use App\Http\Controllers\Api\V1\Operator\CheckInController;
use App\Http\Controllers\Api\V1\Operator\SettingsController as OperatorSettingsController;
use App\Http\Controllers\Api\V1\Operator\StaffController as OperatorStaffController;
use App\Http\Controllers\Api\V1\Operator\ReportsController as OperatorReportsController;
use App\Http\Controllers\Api\V1\Admin\OperatorController;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboardController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    
    // Health check
    Route::get('/health', fn() => response()->json(['status' => 'ok', 'timestamp' => now()]));

    /*
    |--------------------------------------------------------------------------
    | Webhook Routes (No authentication required)
    |--------------------------------------------------------------------------
    */
    Route::post('/webhooks/paymongo', [PassengerPaymentController::class, 'handleWebhook'])
        ->withoutMiddleware(['throttle:api']);

    /*
    |--------------------------------------------------------------------------
    | Authentication Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::put('/profile', [AuthController::class, 'updateProfile']);
            Route::put('/password', [AuthController::class, 'updatePassword']);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Passenger Routes (Public + Optional Operator)
    |--------------------------------------------------------------------------
    */
    Route::prefix('passenger')->middleware(['operator.optional'])->group(function () {
        // Public routes - can work with or without operator
        Route::get('/ports', [PassengerScheduleController::class, 'ports']);
        Route::get('/routes', [PassengerScheduleController::class, 'routes']);
        Route::get('/schedules', [PassengerScheduleController::class, 'search']);
        Route::get('/schedules/{schedule}', [PassengerScheduleController::class, 'show']);

        // Booking routes - require operator context
        Route::middleware(['operator'])->group(function () {
            Route::post('/bookings', [PassengerBookingController::class, 'store']);
            Route::get('/bookings/{reference}', [PassengerBookingController::class, 'show']);
            Route::post('/bookings/{reference}/passengers', [PassengerBookingController::class, 'addPassengers']);
            Route::post('/bookings/{reference}/passengers/{passenger}/id', [PassengerBookingController::class, 'uploadId']);
            Route::post('/bookings/{reference}/confirm', [PassengerBookingController::class, 'confirm']);
            Route::post('/bookings/{reference}/cancel', [PassengerBookingController::class, 'cancel']);
            
            // PayMongo payment routes
            Route::post('/bookings/{reference}/checkout', [PassengerPaymentController::class, 'createCheckoutSession']);
            Route::get('/bookings/{reference}/payment-status', [PassengerPaymentController::class, 'verifyPayment']);
        });

        // Authenticated passenger routes
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/dashboard', [PassengerDashboardController::class, 'index']);
            Route::get('/my-bookings', [PassengerBookingController::class, 'myBookings']);
            Route::get('/tickets/{ticket}/download', [PassengerBookingController::class, 'downloadTicket']);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Operator Routes (Operator Admin)
    |--------------------------------------------------------------------------
    */
    Route::prefix('operator')->middleware(['auth:sanctum', 'operator', 'role:owner,manager,agent,accountant'])->group(function () {
        // Dashboard
        Route::get('/dashboard', [OperatorDashboardController::class, 'index']);

        // Accommodation Classes
        Route::apiResource('accommodation-classes', AccommodationClassController::class);

        // Vessels
        Route::apiResource('vessels', VesselController::class);
        Route::prefix('vessels/{vessel}')->group(function () {
            Route::apiResource('sections', VesselController::class . '@sections');
            Route::get('/accommodations', [VesselController::class, 'accommodations']);
            Route::post('/accommodations', [VesselController::class, 'storeAccommodation']);
            Route::put('/accommodations/{accommodation}', [VesselController::class, 'updateAccommodation']);
            Route::delete('/accommodations/{accommodation}', [VesselController::class, 'destroyAccommodation']);
        });

        // Ports
        Route::apiResource('ports', PortController::class);

        // Routes
        Route::apiResource('routes', RouteController::class);

        // Schedules
        Route::apiResource('schedules', ScheduleController::class);
        Route::prefix('schedules/{schedule}')->group(function () {
            Route::put('/pricing', [ScheduleController::class, 'updatePricing']);
            Route::put('/status', [ScheduleController::class, 'updateStatus']);
            Route::get('/manifest', [ScheduleController::class, 'manifest']);
        });

        // Bookings
        Route::get('/bookings', [OperatorBookingController::class, 'index']);
        Route::get('/bookings/{booking}', [OperatorBookingController::class, 'show']);
        Route::put('/bookings/{booking}/cancel', [OperatorBookingController::class, 'cancel']);
        Route::post('/bookings/{booking}/refund', [OperatorBookingController::class, 'refund']);

        // Check-in
        Route::get('/check-in/lookup', [CheckInController::class, 'lookup']);
        Route::post('/check-in', [CheckInController::class, 'checkIn']);
        Route::get('/check-in/manifest/{schedule}', [CheckInController::class, 'manifest']);

        // Settings (owner/manager only for editing)
        Route::prefix('settings')->group(function () {
            Route::get('/', [OperatorSettingsController::class, 'index']);
            Route::put('/company', [OperatorSettingsController::class, 'updateCompany']);
            Route::post('/logo', [OperatorSettingsController::class, 'uploadLogo']);
            Route::put('/booking', [OperatorSettingsController::class, 'updateBooking']);
            Route::put('/notifications', [OperatorSettingsController::class, 'updateNotifications']);
            Route::put('/terms', [OperatorSettingsController::class, 'updateTerms']);
        });

        // Staff Management (owner/manager only)
        Route::prefix('staff')->group(function () {
            Route::get('/roles-permissions', [OperatorStaffController::class, 'getRolesAndPermissions']);
            Route::get('/', [OperatorStaffController::class, 'index']);
            Route::post('/', [OperatorStaffController::class, 'store']);
            Route::get('/{staff}', [OperatorStaffController::class, 'show']);
            Route::put('/{staff}', [OperatorStaffController::class, 'update']);
            Route::put('/{staff}/password', [OperatorStaffController::class, 'updatePassword']);
            Route::delete('/{staff}', [OperatorStaffController::class, 'destroy']);
        });

        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('/', [OperatorReportsController::class, 'index']);
            Route::get('/sales', [OperatorReportsController::class, 'sales']);
            Route::get('/routes', [OperatorReportsController::class, 'routes']);
            Route::get('/occupancy', [OperatorReportsController::class, 'occupancy']);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Super Admin Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->middleware(['auth:sanctum', 'role:super_admin'])->group(function () {
        // Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);

        // Operators
        Route::apiResource('operators', OperatorController::class);
        Route::put('/operators/{operator}/status', [OperatorController::class, 'updateStatus']);
        Route::get('/operators/{operator}/stats', [OperatorController::class, 'stats']);

        // Fee Configuration
        Route::get('/fee-config/default', [OperatorController::class, 'getDefaultFeeConfig']);
        Route::put('/fee-config/default', [OperatorController::class, 'updateDefaultFeeConfig']);
        Route::put('/fee-config/{operator}', [OperatorController::class, 'updateOperatorFeeConfig']);

        // Commissions
        Route::get('/commissions', [AdminDashboardController::class, 'commissions']);
        Route::get('/commissions/summary', [AdminDashboardController::class, 'commissionsSummary']);
        Route::put('/commissions/{commission}/collect', [AdminDashboardController::class, 'collectCommission']);
    });

});
