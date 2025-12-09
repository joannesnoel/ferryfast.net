<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PlatformSetting;
use App\Models\Operator;
use App\Models\OperatorFeeConfig;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class OperatorController extends Controller
{
    /**
     * List all operators.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Operator::query()
            ->withCount(['vessels', 'routes', 'schedules', 'bookings']);

        // Search
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('slug', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        // Status filter
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // Sorting
        $sortBy = $request->input('sort_by', 'created_at');
        $sortDir = $request->input('sort_dir', 'desc');
        $query->orderBy($sortBy, $sortDir);

        $operators = $query->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $operators->items(),
            'meta' => [
                'current_page' => $operators->currentPage(),
                'last_page' => $operators->lastPage(),
                'per_page' => $operators->perPage(),
                'total' => $operators->total(),
            ],
        ]);
    }

    /**
     * Create a new operator.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:100|unique:operators,slug|regex:/^[a-z0-9-]+$/',
            'domain' => 'nullable|string|max:255|unique:operators,domain',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'status' => 'nullable|in:active,inactive,suspended',
            // Owner account
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|max:255|unique:users,email',
            'owner_password' => 'nullable|string|min:8',
            // Fee configuration
            'fee_type' => 'nullable|in:percentage,fixed,hybrid',
            'percentage_rate' => 'nullable|numeric|min:0|max:100',
            'fixed_fee' => 'nullable|numeric|min:0',
        ]);

        try {
            $operator = DB::transaction(function () use ($validated) {
                // Create operator
                $operator = Operator::create([
                    'name' => $validated['name'],
                    'slug' => $validated['slug'],
                    'domain' => $validated['domain'] ?? null,
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'status' => $validated['status'] ?? 'active',
                ]);

                // Create owner user
                User::create([
                    'operator_id' => $operator->id,
                    'name' => $validated['owner_name'],
                    'email' => $validated['owner_email'],
                    'password' => Hash::make($validated['owner_password'] ?? 'password'),
                    'role' => 'owner',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);

                // Create fee config if provided
                if (isset($validated['fee_type'])) {
                    OperatorFeeConfig::create([
                        'operator_id' => $operator->id,
                        'fee_type' => $validated['fee_type'],
                        'percentage_rate' => $validated['percentage_rate'] ?? 0,
                        'fixed_fee' => $validated['fixed_fee'] ?? 0,
                        'currency' => 'PHP',
                        'effective_from' => now(),
                    ]);
                }

                return $operator;
            });

            $operator->load(['users', 'feeConfig']);

            return response()->json([
                'success' => true,
                'message' => 'Operator created successfully',
                'data' => $this->formatOperator($operator),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create operator: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get operator details.
     */
    public function show(Operator $operator): JsonResponse
    {
        $operator->load(['users', 'feeConfig']);
        $operator->loadCount(['vessels', 'ports', 'routes', 'schedules', 'bookings']);

        return response()->json([
            'success' => true,
            'data' => $this->formatOperator($operator),
        ]);
    }

    /**
     * Update operator.
     */
    public function update(Request $request, Operator $operator): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => ['sometimes', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/', Rule::unique('operators')->ignore($operator->id)],
            'domain' => ['nullable', 'string', 'max:255', Rule::unique('operators')->ignore($operator->id)],
            'email' => 'sometimes|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'settings' => 'nullable|array',
        ]);

        $operator->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Operator updated successfully',
            'data' => $this->formatOperator($operator),
        ]);
    }

    /**
     * Update operator status.
     */
    public function updateStatus(Request $request, Operator $operator): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:active,inactive,suspended',
            'reason' => 'nullable|string|max:500',
        ]);

        $oldStatus = $operator->status;
        $operator->update(['status' => $validated['status']]);

        // Log status change
        // TODO: Add activity log

        return response()->json([
            'success' => true,
            'message' => "Operator status changed from {$oldStatus} to {$validated['status']}",
            'data' => $this->formatOperator($operator),
        ]);
    }

    /**
     * Delete operator.
     */
    public function destroy(Operator $operator): JsonResponse
    {
        // Check if operator has bookings
        if ($operator->bookings()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete operator with existing bookings. Consider suspending instead.',
            ], 400);
        }

        try {
            DB::transaction(function () use ($operator) {
                // Delete related data
                $operator->users()->delete();
                $operator->feeConfig()->delete();
                $operator->vessels()->delete();
                $operator->ports()->delete();
                $operator->routes()->delete();
                $operator->accommodationClasses()->delete();
                $operator->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Operator deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete operator: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get operator statistics.
     */
    public function stats(Request $request, Operator $operator): JsonResponse
    {
        $period = $request->input('period', '30');
        $startDate = Carbon::now()->subDays((int) $period)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        // Bookings stats
        $bookings = Booking::where('operator_id', $operator->id)
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate]);

        $totalBookings = $bookings->count();
        $totalRevenue = (clone $bookings)->sum('total_amount');
        $totalPassengers = (clone $bookings)->sum('total_passengers');
        $platformFees = (clone $bookings)->sum('platform_fee');

        // Bookings by day
        $bookingsByDay = Booking::where('operator_id', $operator->id)
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw("DATE(created_at) as date"),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total_amount) as revenue')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Top routes
        $topRoutes = Booking::where('bookings.operator_id', $operator->id)
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->whereBetween('bookings.created_at', [$startDate, $endDate])
            ->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')
            ->join('routes', 'schedules.route_id', '=', 'routes.id')
            ->select(
                'routes.id',
                'routes.name',
                DB::raw('COUNT(bookings.id) as bookings'),
                DB::raw('SUM(bookings.total_passengers) as passengers'),
                DB::raw('SUM(bookings.total_amount) as revenue')
            )
            ->groupBy('routes.id', 'routes.name')
            ->orderByDesc('bookings')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'bookings' => $totalBookings,
                    'revenue' => round($totalRevenue, 2),
                    'passengers' => $totalPassengers,
                    'platform_fees' => round($platformFees, 2),
                ],
                'bookings_by_day' => [
                    'labels' => $bookingsByDay->pluck('date')->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray(),
                    'bookings' => $bookingsByDay->pluck('count')->toArray(),
                    'revenue' => $bookingsByDay->pluck('revenue')->map(fn($v) => round((float) $v, 2))->toArray(),
                ],
                'top_routes' => $topRoutes,
                'counts' => [
                    'vessels' => $operator->vessels()->count(),
                    'ports' => $operator->ports()->count(),
                    'routes' => $operator->routes()->count(),
                    'staff' => $operator->users()->whereIn('role', ['owner', 'manager', 'agent', 'accountant'])->count(),
                ],
            ],
        ]);
    }

    /**
     * Get default fee configuration.
     */
    public function getDefaultFeeConfig(): JsonResponse
    {
        $config = [
            'fee_type' => PlatformSetting::get('default_fee_type', 'percentage'),
            'percentage_rate' => PlatformSetting::get('default_percentage_rate', 2.5),
            'fixed_fee' => PlatformSetting::get('default_fixed_fee', 0),
            'currency' => PlatformSetting::get('default_currency', 'PHP'),
        ];

        return response()->json([
            'success' => true,
            'data' => $config,
        ]);
    }

    /**
     * Update default fee configuration.
     */
    public function updateDefaultFeeConfig(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fee_type' => 'required|in:percentage,fixed,hybrid',
            'percentage_rate' => 'nullable|numeric|min:0|max:100',
            'fixed_fee' => 'nullable|numeric|min:0',
        ]);

        PlatformSetting::set('default_fee_type', $validated['fee_type']);
        PlatformSetting::set('default_percentage_rate', $validated['percentage_rate'] ?? 0);
        PlatformSetting::set('default_fixed_fee', $validated['fixed_fee'] ?? 0);

        return response()->json([
            'success' => true,
            'message' => 'Default fee configuration updated',
        ]);
    }

    /**
     * Update operator-specific fee configuration.
     */
    public function updateOperatorFeeConfig(Request $request, Operator $operator): JsonResponse
    {
        $validated = $request->validate([
            'fee_type' => 'required|in:percentage,fixed,hybrid',
            'percentage_rate' => 'nullable|numeric|min:0|max:100',
            'fixed_fee' => 'nullable|numeric|min:0',
            'effective_from' => 'nullable|date',
            'effective_until' => 'nullable|date|after:effective_from',
        ]);

        $config = OperatorFeeConfig::updateOrCreate(
            ['operator_id' => $operator->id],
            [
                'fee_type' => $validated['fee_type'],
                'percentage_rate' => $validated['percentage_rate'] ?? 0,
                'fixed_fee' => $validated['fixed_fee'] ?? 0,
                'currency' => 'PHP',
                'effective_from' => $validated['effective_from'] ?? now(),
                'effective_until' => $validated['effective_until'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Operator fee configuration updated',
            'data' => $config,
        ]);
    }

    /**
     * Format operator for response.
     */
    private function formatOperator(Operator $operator): array
    {
        $data = [
            'id' => $operator->id,
            'uuid' => $operator->uuid,
            'name' => $operator->name,
            'slug' => $operator->slug,
            'domain' => $operator->domain,
            'email' => $operator->email,
            'phone' => $operator->phone,
            'address' => $operator->address,
            'logo_path' => $operator->logo_path,
            'status' => $operator->status,
            'settings' => $operator->settings,
            'created_at' => $operator->created_at->toIso8601String(),
            'updated_at' => $operator->updated_at->toIso8601String(),
        ];

        // Include counts if loaded
        if (isset($operator->vessels_count)) {
            $data['counts'] = [
                'vessels' => $operator->vessels_count ?? 0,
                'ports' => $operator->ports_count ?? 0,
                'routes' => $operator->routes_count ?? 0,
                'schedules' => $operator->schedules_count ?? 0,
                'bookings' => $operator->bookings_count ?? 0,
            ];
        }

        // Include owner if loaded
        if ($operator->relationLoaded('users')) {
            $owner = $operator->users->firstWhere('role', 'owner');
            if ($owner) {
                $data['owner'] = [
                    'id' => $owner->id,
                    'name' => $owner->name,
                    'email' => $owner->email,
                ];
            }
        }

        // Include fee config if loaded
        if ($operator->relationLoaded('feeConfig') && $operator->feeConfig) {
            $data['fee_config'] = [
                'fee_type' => $operator->feeConfig->fee_type,
                'percentage_rate' => $operator->feeConfig->percentage_rate,
                'fixed_fee' => $operator->feeConfig->fixed_fee,
                'currency' => $operator->feeConfig->currency,
                'effective_from' => $operator->feeConfig->effective_from?->toIso8601String(),
                'effective_until' => $operator->feeConfig->effective_until?->toIso8601String(),
            ];
        }

        return $data;
    }
}
