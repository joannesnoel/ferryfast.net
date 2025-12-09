<?php

namespace App\Http\Controllers\Api\V1\Operator;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Passenger;
use App\Models\Schedule;
use App\Providers\OperatorServiceProvider;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    /**
     * Get reports overview/summary.
     */
    public function index(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();

        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        // Summary stats
        $summary = $this->getSummaryStats($operator->id, $startDate, $endDate);

        // Bookings by status
        $bookingsByStatus = $this->getBookingsByStatus($operator->id, $startDate, $endDate);

        // Revenue by route
        $revenueByRoute = $this->getRevenueByRoute($operator->id, $startDate, $endDate);

        // Bookings trend
        $bookingsTrend = $this->getBookingsTrend($operator->id, $startDate, $endDate);

        // Revenue trend
        $revenueTrend = $this->getRevenueTrend($operator->id, $startDate, $endDate);

        // Top routes
        $topRoutes = $this->getTopRoutes($operator->id, $startDate, $endDate);

        // Passenger demographics
        $passengerDemographics = $this->getPassengerDemographics($operator->id, $startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'bookings_by_status' => $bookingsByStatus,
                'revenue_by_route' => $revenueByRoute,
                'bookings_trend' => $bookingsTrend,
                'revenue_trend' => $revenueTrend,
                'top_routes' => $topRoutes,
                'passenger_demographics' => $passengerDemographics,
                'period' => [
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                ],
            ],
        ]);
    }

    /**
     * Get sales report with detailed breakdown.
     */
    public function sales(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();

        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        $groupBy = $request->input('group_by', 'day'); // day, week, month

        $sales = Booking::where('operator_id', $operator->id)
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw($this->getDateGroupSql($groupBy)),
                DB::raw('COUNT(*) as bookings'),
                DB::raw('SUM(total_passengers) as passengers'),
                DB::raw('SUM(subtotal) as subtotal'),
                DB::raw('SUM(discount_amount) as discounts'),
                DB::raw('SUM(platform_fee) as platform_fees'),
                DB::raw('SUM(total_amount) as total_revenue'),
                DB::raw('AVG(total_amount) as avg_booking_value')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        // Calculate totals
        $totals = [
            'bookings' => $sales->sum('bookings'),
            'passengers' => $sales->sum('passengers'),
            'subtotal' => round($sales->sum('subtotal'), 2),
            'discounts' => round($sales->sum('discounts'), 2),
            'platform_fees' => round($sales->sum('platform_fees'), 2),
            'total_revenue' => round($sales->sum('total_revenue'), 2),
            'avg_booking_value' => $sales->count() > 0
                ? round($sales->sum('total_revenue') / $sales->sum('bookings'), 2)
                : 0,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'records' => $sales->map(fn($row) => [
                    'period' => $row->period,
                    'bookings' => (int) $row->bookings,
                    'passengers' => (int) $row->passengers,
                    'subtotal' => round((float) $row->subtotal, 2),
                    'discounts' => round((float) $row->discounts, 2),
                    'platform_fees' => round((float) $row->platform_fees, 2),
                    'total_revenue' => round((float) $row->total_revenue, 2),
                    'avg_booking_value' => round((float) $row->avg_booking_value, 2),
                ]),
                'totals' => $totals,
                'group_by' => $groupBy,
            ],
        ]);
    }

    /**
     * Get route performance report.
     */
    public function routes(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();

        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        $routes = Booking::where('bookings.operator_id', $operator->id)
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->whereBetween('bookings.created_at', [$startDate, $endDate])
            ->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')
            ->join('routes', 'schedules.route_id', '=', 'routes.id')
            ->join('ports as origin', 'routes.origin_port_id', '=', 'origin.id')
            ->join('ports as destination', 'routes.destination_port_id', '=', 'destination.id')
            ->select(
                'routes.id',
                'origin.name as origin_name',
                'destination.name as destination_name',
                DB::raw('COUNT(bookings.id) as bookings'),
                DB::raw('SUM(bookings.total_passengers) as passengers'),
                DB::raw('SUM(bookings.total_amount) as revenue'),
                DB::raw('AVG(bookings.total_amount) as avg_booking_value')
            )
            ->groupBy('routes.id', 'origin.name', 'destination.name')
            ->orderByDesc('revenue')
            ->get();

        $totalRevenue = $routes->sum('revenue');

        return response()->json([
            'success' => true,
            'data' => $routes->map(fn($route) => [
                'route_id' => $route->id,
                'route_name' => "{$route->origin_name} → {$route->destination_name}",
                'origin' => $route->origin_name,
                'destination' => $route->destination_name,
                'bookings' => (int) $route->bookings,
                'passengers' => (int) $route->passengers,
                'revenue' => round((float) $route->revenue, 2),
                'avg_booking_value' => round((float) $route->avg_booking_value, 2),
                'revenue_percentage' => $totalRevenue > 0
                    ? round(($route->revenue / $totalRevenue) * 100, 1)
                    : 0,
            ]),
        ]);
    }

    /**
     * Get schedule occupancy report.
     */
    public function occupancy(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();

        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : Carbon::now()->startOfDay();

        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->endOfDay()
            : Carbon::now()->addDays(7)->endOfDay();

        $schedules = Schedule::with(['route.originPort', 'route.destinationPort', 'vessel', 'accommodations'])
            ->where('operator_id', $operator->id)
            ->whereBetween('departure_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->orderBy('departure_date')
            ->orderBy('departure_time')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules->map(function ($schedule) {
                $totalCapacity = $schedule->accommodations->sum('total_slots');
                $totalBooked = $totalCapacity - $schedule->accommodations->sum('available_slots');
                $occupancyRate = $totalCapacity > 0 ? round(($totalBooked / $totalCapacity) * 100, 1) : 0;

                return [
                    'schedule_id' => $schedule->id,
                    'date' => $schedule->departure_date->format('Y-m-d'),
                    'departure_time' => $schedule->departure_time?->format('H:i'),
                    'route' => $schedule->route
                        ? "{$schedule->route->originPort->name} → {$schedule->route->destinationPort->name}"
                        : null,
                    'vessel' => $schedule->vessel?->name,
                    'total_capacity' => $totalCapacity,
                    'total_booked' => $totalBooked,
                    'available' => $totalCapacity - $totalBooked,
                    'occupancy_rate' => $occupancyRate,
                    'status' => $schedule->status->value ?? $schedule->status,
                    'accommodations' => $schedule->accommodations->map(fn($acc) => [
                        'class' => $acc->vesselAccommodation?->accommodationClass?->name,
                        'total' => $acc->total_slots,
                        'booked' => $acc->total_slots - $acc->available_slots,
                        'available' => $acc->available_slots,
                        'occupancy' => $acc->total_slots > 0
                            ? round((($acc->total_slots - $acc->available_slots) / $acc->total_slots) * 100, 1)
                            : 0,
                    ]),
                ];
            }),
        ]);
    }

    /**
     * Get summary statistics.
     */
    private function getSummaryStats(int $operatorId, Carbon $startDate, Carbon $endDate): array
    {
        $bookings = Booking::where('operator_id', $operatorId)
            ->whereBetween('created_at', [$startDate, $endDate]);

        $confirmedBookings = (clone $bookings)->whereIn('status', ['confirmed', 'completed']);

        return [
            'total_bookings' => $confirmedBookings->count(),
            'total_passengers' => $confirmedBookings->sum('total_passengers'),
            'total_revenue' => round($confirmedBookings->sum('total_amount'), 2),
            'avg_booking_value' => round($confirmedBookings->avg('total_amount') ?? 0, 2),
            'cancelled_bookings' => (clone $bookings)->where('status', 'cancelled')->count(),
            'pending_bookings' => (clone $bookings)->where('status', 'pending')->count(),
            'total_schedules' => Schedule::where('operator_id', $operatorId)
                ->whereBetween('departure_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                ->count(),
        ];
    }

    /**
     * Get bookings by status.
     */
    private function getBookingsByStatus(int $operatorId, Carbon $startDate, Carbon $endDate): array
    {
        return Booking::where('operator_id', $operatorId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn($row) => [$row->status->value ?? $row->status => (int) $row->count])
            ->toArray();
    }

    /**
     * Get revenue by route.
     */
    private function getRevenueByRoute(int $operatorId, Carbon $startDate, Carbon $endDate): array
    {
        return Booking::where('bookings.operator_id', $operatorId)
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->whereBetween('bookings.created_at', [$startDate, $endDate])
            ->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')
            ->join('routes', 'schedules.route_id', '=', 'routes.id')
            ->join('ports as origin', 'routes.origin_port_id', '=', 'origin.id')
            ->join('ports as destination', 'routes.destination_port_id', '=', 'destination.id')
            ->select(
                DB::raw("CONCAT(origin.name, ' → ', destination.name) as route"),
                DB::raw('SUM(bookings.total_amount) as revenue')
            )
            ->groupBy('route')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn($row) => [
                'route' => $row->route,
                'revenue' => round((float) $row->revenue, 2),
            ])
            ->toArray();
    }

    /**
     * Get bookings trend.
     */
    private function getBookingsTrend(int $operatorId, Carbon $startDate, Carbon $endDate): array
    {
        $days = $startDate->diffInDays($endDate);
        $groupBy = $days > 60 ? 'week' : 'day';

        $bookings = Booking::where('operator_id', $operatorId)
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw($this->getDateGroupSql($groupBy)),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return [
            'labels' => $bookings->pluck('period')->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray(),
            'data' => $bookings->pluck('count')->map(fn($v) => (int) $v)->toArray(),
        ];
    }

    /**
     * Get revenue trend.
     */
    private function getRevenueTrend(int $operatorId, Carbon $startDate, Carbon $endDate): array
    {
        $days = $startDate->diffInDays($endDate);
        $groupBy = $days > 60 ? 'week' : 'day';

        $revenue = Booking::where('operator_id', $operatorId)
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw($this->getDateGroupSql($groupBy)),
                DB::raw('SUM(total_amount) as total')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return [
            'labels' => $revenue->pluck('period')->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray(),
            'data' => $revenue->pluck('total')->map(fn($v) => round((float) $v, 2))->toArray(),
        ];
    }

    /**
     * Get top routes.
     */
    private function getTopRoutes(int $operatorId, Carbon $startDate, Carbon $endDate): array
    {
        return Booking::where('bookings.operator_id', $operatorId)
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->whereBetween('bookings.created_at', [$startDate, $endDate])
            ->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')
            ->join('routes', 'schedules.route_id', '=', 'routes.id')
            ->join('ports as origin', 'routes.origin_port_id', '=', 'origin.id')
            ->join('ports as destination', 'routes.destination_port_id', '=', 'destination.id')
            ->select(
                'origin.name as origin',
                'destination.name as destination',
                DB::raw('COUNT(bookings.id) as bookings'),
                DB::raw('SUM(bookings.total_passengers) as passengers')
            )
            ->groupBy('origin.name', 'destination.name')
            ->orderByDesc('passengers')
            ->limit(5)
            ->get()
            ->map(fn($row) => [
                'route' => "{$row->origin} → {$row->destination}",
                'bookings' => (int) $row->bookings,
                'passengers' => (int) $row->passengers,
            ])
            ->toArray();
    }

    /**
     * Get passenger demographics.
     */
    private function getPassengerDemographics(int $operatorId, Carbon $startDate, Carbon $endDate): array
    {
        $passengerTypes = Passenger::whereHas('booking', function ($query) use ($operatorId, $startDate, $endDate) {
            $query->where('operator_id', $operatorId)
                ->whereIn('status', ['confirmed', 'completed'])
                ->whereBetween('created_at', [$startDate, $endDate]);
        })
            ->select('type', DB::raw('COUNT(*) as count'))
            ->groupBy('type')
            ->get()
            ->mapWithKeys(fn($row) => [$row->type->value ?? $row->type => (int) $row->count])
            ->toArray();

        return [
            'by_type' => $passengerTypes,
            'total' => array_sum($passengerTypes),
        ];
    }

    /**
     * Get SQL for date grouping.
     */
    private function getDateGroupSql(string $groupBy): string
    {
        return match ($groupBy) {
            'week' => "DATE_TRUNC('week', created_at) as period",
            'month' => "DATE_TRUNC('month', created_at) as period",
            default => "DATE(created_at) as period",
        };
    }
}
