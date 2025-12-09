<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Http\Controllers\Controller;
use App\Providers\OperatorServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /**
     * Get all operator settings.
     */
    public function index(): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        $settings = $operator->settings ?? [];

        return response()->json([
            'success' => true,
            'data' => [
                'company' => [
                    'name' => $operator->name,
                    'email' => $operator->email,
                    'phone' => $operator->phone,
                    'address' => $operator->address,
                    'logo' => $operator->logo_path ? Storage::url($operator->logo_path) : null,
                ],
                'booking' => [
                    'advance_booking_days' => $settings['advance_booking_days'] ?? 90,
                    'min_booking_hours' => $settings['min_booking_hours'] ?? 2,
                    'max_passengers_per_booking' => $settings['max_passengers_per_booking'] ?? 10,
                    'allow_infant_without_seat' => $settings['allow_infant_without_seat'] ?? true,
                    'require_id_verification' => $settings['require_id_verification'] ?? true,
                    'auto_cancel_pending_hours' => $settings['auto_cancel_pending_hours'] ?? 24,
                ],
                'notifications' => [
                    'booking_confirmation' => $settings['notifications']['booking_confirmation'] ?? true,
                    'payment_reminder' => $settings['notifications']['payment_reminder'] ?? true,
                    'trip_reminder' => $settings['notifications']['trip_reminder'] ?? true,
                    'trip_reminder_hours' => $settings['notifications']['trip_reminder_hours'] ?? 24,
                    'cancellation_notice' => $settings['notifications']['cancellation_notice'] ?? true,
                    'schedule_changes' => $settings['notifications']['schedule_changes'] ?? true,
                ],
                'terms' => [
                    'cancellation_policy' => $settings['cancellation_policy'] ?? '',
                    'refund_policy' => $settings['refund_policy'] ?? '',
                    'terms_conditions' => $settings['terms_conditions'] ?? '',
                    'privacy_policy' => $settings['privacy_policy'] ?? '',
                ],
            ],
        ]);
    }

    /**
     * Update company settings.
     */
    public function updateCompany(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $operator->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Company settings updated successfully',
            'data' => [
                'name' => $operator->name,
                'email' => $operator->email,
                'phone' => $operator->phone,
                'address' => $operator->address,
            ],
        ]);
    }

    /**
     * Upload company logo.
     */
    public function uploadLogo(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        ]);

        // Delete old logo if exists
        if ($operator->logo_path) {
            Storage::delete($operator->logo_path);
        }

        $path = $request->file('logo')->store("operators/{$operator->id}/logos", 'public');
        $operator->update(['logo_path' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Logo uploaded successfully',
            'data' => [
                'logo' => Storage::url($path),
            ],
        ]);
    }

    /**
     * Update booking settings.
     */
    public function updateBooking(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $validated = $request->validate([
            'advance_booking_days' => ['required', 'integer', 'min:1', 'max:365'],
            'min_booking_hours' => ['required', 'integer', 'min:0', 'max:48'],
            'max_passengers_per_booking' => ['required', 'integer', 'min:1', 'max:50'],
            'allow_infant_without_seat' => ['required', 'boolean'],
            'require_id_verification' => ['required', 'boolean'],
            'auto_cancel_pending_hours' => ['required', 'integer', 'min:1', 'max:72'],
        ]);

        $settings = $operator->settings ?? [];
        $settings = array_merge($settings, $validated);
        $operator->update(['settings' => $settings]);

        return response()->json([
            'success' => true,
            'message' => 'Booking settings updated successfully',
            'data' => $validated,
        ]);
    }

    /**
     * Update notification settings.
     */
    public function updateNotifications(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $validated = $request->validate([
            'booking_confirmation' => ['required', 'boolean'],
            'payment_reminder' => ['required', 'boolean'],
            'trip_reminder' => ['required', 'boolean'],
            'trip_reminder_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'cancellation_notice' => ['required', 'boolean'],
            'schedule_changes' => ['required', 'boolean'],
        ]);

        $settings = $operator->settings ?? [];
        $settings['notifications'] = $validated;
        $operator->update(['settings' => $settings]);

        return response()->json([
            'success' => true,
            'message' => 'Notification settings updated successfully',
            'data' => $validated,
        ]);
    }

    /**
     * Update terms and policies.
     */
    public function updateTerms(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $validated = $request->validate([
            'cancellation_policy' => ['nullable', 'string', 'max:10000'],
            'refund_policy' => ['nullable', 'string', 'max:10000'],
            'terms_conditions' => ['nullable', 'string', 'max:50000'],
            'privacy_policy' => ['nullable', 'string', 'max:50000'],
        ]);

        $settings = $operator->settings ?? [];
        $settings = array_merge($settings, $validated);
        $operator->update(['settings' => $settings]);

        return response()->json([
            'success' => true,
            'message' => 'Terms and policies updated successfully',
            'data' => $validated,
        ]);
    }
}
