<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PlatformCommission;
use App\Models\Operator;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Get platform dashboard statistics.
     */
    public function index(Request $request): JsonResponse
    {
        $period = $request->input('period', '30'); // days
        $startDate = Carbon::now()->subDays((int) $period)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        // Summary statistics
        $stats = $this->getSummaryStats($startDate, $endDate);

        // Recent activity
        $recentBookings = $this->getRecentBookings();
        $recentOperators = $this->getRecentOperators();

        // Charts data
        $bookingsTrend = $this->getBookingsTrend($startDate, $endDate);
        $revenueTrend = $this->getRevenueTrend($startDate, $endDate);
        $operatorPerformance = $this->getOperatorPerformance($startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'recent_bookings' => $recentBookings,
                'recent_operators' => $recentOperators,
                'charts' => [
                    'bookings_trend' => $bookingsTrend,
                    'revenue_trend' => $revenueTrend,
                    'operator_performance' => $operatorPerformance,
                ],
            ],
        ]);
    }

    /**
     * Get summary statistics.
     */
    private function getSummaryStats(Carbon $startDate, Carbon $endDate): array
    {
        // Total operators
        $totalOperators = Operator::count();
        $activeOperators = Operator::where('status', 'active')->count();
        $newOperators = Operator::whereBetween('created_at', [$startDate, $endDate])->count();

        // Total bookings (confirmed/completed)
        $totalBookings = Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $previousPeriodStart = $startDate->copy()->subDays($startDate->diffInDays($endDate));
        $previousBookings = Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$previousPeriodStart, $startDate])
            ->count();

        $bookingsGrowth = $previousBookings > 0
            ? round((($totalBookings - $previousBookings) / $previousBookings) * 100, 1)
            : 0;

        // Total revenue (platform fees)
        $totalRevenue = Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('platform_fee');

        $previousRevenue = Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$previousPeriodStart, $startDate])
            ->sum('platform_fee');

        $revenueGrowth = $previousRevenue > 0
            ? round((($totalRevenue - $previousRevenue) / $previousRevenue) * 100, 1)
            : 0;

        // Total passengers
        $totalPassengers = Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('total_passengers');

        // Pending commissions
        $pendingCommissions = PlatformCommission::where('status', 'pending')->sum('commission_amount');
        $collectedCommissions = PlatformCommission::where('status', 'collected')
            ->whereBetween('collected_at', [$startDate, $endDate])
            ->sum('commission_amount');

        // Total users
        $totalUsers = User::count();
        $totalPassengerUsers = User::where('role', 'passenger')->count();

        return [
            'operators' => [
                'total' => $totalOperators,
                'active' => $activeOperators,
                'new' => $newOperators,
            ],
            'bookings' => [
                'total' => $totalBookings,
                'growth' => $bookingsGrowth,
            ],
            'revenue' => [
                'total' => round($totalRevenue, 2),
                'growth' => $revenueGrowth,
                'currency' => 'PHP',
            ],
            'passengers' => [
                'total' => $totalPassengers,
            ],
            'commissions' => [
                'pending' => round($pendingCommissions, 2),
                'collected' => round($collectedCommissions, 2),
            ],
            'users' => [
                'total' => $totalUsers,
                'passengers' => $totalPassengerUsers,
            ],
        ];
    }

    /**
     * Get recent bookings across all operators.
     */
    private function getRecentBookings(): array
    {
        return Booking::with(['operator', 'schedule.route.originPort', 'schedule.route.destinationPort'])
            ->whereIn('status', ['confirmed', 'completed', 'pending'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn($booking) => [
                'id' => $booking->id,
                'reference' => $booking->booking_reference,
                'operator' => $booking->operator->name,
                'route' => $booking->schedule?->route
                    ? "{$booking->schedule->route->originPort->code} - {$booking->schedule->route->destinationPort->code}"
                    : 'N/A',
                'passengers' => $booking->total_passengers,
                'amount' => $booking->total_amount,
                'platform_fee' => $booking->platform_fee,
                'status' => $booking->status->value,
                'created_at' => $booking->created_at->toIso8601String(),
            ])
            ->toArray();
    }

    /**
     * Get recent operators.
     */
    private function getRecentOperators(): array
    {
        return Operator::orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(fn($operator) => [
                'id' => $operator->id,
                'name' => $operator->name,
                'slug' => $operator->slug,
                'status' => $operator->status,
                'created_at' => $operator->created_at->toIso8601String(),
            ])
            ->toArray();
    }

    /**
     * Get bookings trend data for chart.
     */
    private function getBookingsTrend(Carbon $startDate, Carbon $endDate): array
    {
        $days = $startDate->diffInDays($endDate);
        $groupBy = $days > 60 ? 'week' : 'day';

        $bookings = Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw($groupBy === 'week'
                    ? "DATE_TRUNC('week', created_at) as period"
                    : "DATE(created_at) as period"),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total_passengers) as passengers')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return [
            'labels' => $bookings->pluck('period')->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray(),
            'bookings' => $bookings->pluck('count')->toArray(),
            'passengers' => $bookings->pluck('passengers')->toArray(),
        ];
    }

    /**
     * Get revenue trend data for chart.
     */
    private function getRevenueTrend(Carbon $startDate, Carbon $endDate): array
    {
        $days = $startDate->diffInDays($endDate);
        $groupBy = $days > 60 ? 'week' : 'day';

        $revenue = Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw($groupBy === 'week'
                    ? "DATE_TRUNC('week', created_at) as period"
                    : "DATE(created_at) as period"),
                DB::raw('SUM(total_amount) as gross'),
                DB::raw('SUM(platform_fee) as commission')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return [
            'labels' => $revenue->pluck('period')->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray(),
            'gross' => $revenue->pluck('gross')->map(fn($v) => round((float) $v, 2))->toArray(),
            'commission' => $revenue->pluck('commission')->map(fn($v) => round((float) $v, 2))->toArray(),
        ];
    }

    /**
     * Get operator performance data for chart.
     */
    private function getOperatorPerformance(Carbon $startDate, Carbon $endDate): array
    {
        $operators = Operator::withCount(['bookings as confirmed_bookings' => function ($query) use ($startDate, $endDate) {
                $query->whereIn('status', ['confirmed', 'completed'])
                    ->whereBetween('created_at', [$startDate, $endDate]);
            }])
            ->withSum(['bookings as total_revenue' => function ($query) use ($startDate, $endDate) {
                $query->whereIn('status', ['confirmed', 'completed'])
                    ->whereBetween('created_at', [$startDate, $endDate]);
            }], 'total_amount')
            ->withSum(['bookings as platform_revenue' => function ($query) use ($startDate, $endDate) {
                $query->whereIn('status', ['confirmed', 'completed'])
                    ->whereBetween('created_at', [$startDate, $endDate]);
            }], 'platform_fee')
            ->orderByDesc('confirmed_bookings')
            ->limit(10)
            ->get();

        return $operators->map(fn($operator) => [
            'id' => $operator->id,
            'name' => $operator->name,
            'bookings' => $operator->confirmed_bookings ?? 0,
            'revenue' => round((float) ($operator->total_revenue ?? 0), 2),
            'commission' => round((float) ($operator->platform_revenue ?? 0), 2),
        ])->toArray();
    }

    /**
     * Get commission summary.
     */
    public function commissions(Request $request): JsonResponse
    {
        $status = $request->input('status');
        $operatorId = $request->input('operator_id');

        $query = PlatformCommission::with(['operator', 'booking'])
            ->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        if ($operatorId) {
            $query->where('operator_id', $operatorId);
        }

        if ($from = $request->input('from_date')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->input('to_date')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $commissions = $query->paginate((int) $request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $commissions->items(),
            'meta' => [
                'current_page' => $commissions->currentPage(),
                'last_page' => $commissions->lastPage(),
                'per_page' => $commissions->perPage(),
                'total' => $commissions->total(),
            ],
        ]);
    }

    /**
     * Get commission summary by operator.
     */
    public function commissionsSummary(Request $request): JsonResponse
    {
        $summary = Operator::select('operators.id', 'operators.name', 'operators.slug')
            ->leftJoin('platform_commissions', 'operators.id', '=', 'platform_commissions.operator_id')
            ->selectRaw('COALESCE(SUM(CASE WHEN platform_commissions.status = \'pending\' THEN platform_commissions.commission_amount ELSE 0 END), 0) as pending_amount')
            ->selectRaw('COALESCE(SUM(CASE WHEN platform_commissions.status = \'collected\' THEN platform_commissions.commission_amount ELSE 0 END), 0) as collected_amount')
            ->selectRaw('COUNT(CASE WHEN platform_commissions.status = \'pending\' THEN 1 END) as pending_count')
            ->groupBy('operators.id', 'operators.name', 'operators.slug')
            ->orderByDesc('pending_amount')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'total_pending' => round((float) $summary->sum('pending_amount'), 2),
                'total_collected' => round((float) $summary->sum('collected_amount'), 2),
                'by_operator' => $summary
                    ->filter(fn ($row) => (float) $row->pending_amount > 0)
                    ->map(fn ($row) => [
                        'operator_id' => $row->id,
                        'operator_name' => $row->name,
                        'amount' => round((float) $row->pending_amount, 2),
                        'pending_count' => (int) $row->pending_count,
                    ])
                    ->values(),
            ],
        ]);
    }

    /**
     * Mark commission as collected.
     */
    public function collectCommission(Request $request, PlatformCommission $commission): JsonResponse
    {
        if ($commission->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Commission is not in pending status',
            ], 400);
        }

        $commission->update([
            'status' => 'collected',
            'collected_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Commission marked as collected',
            'data' => $commission,
        ]);
    }
}
