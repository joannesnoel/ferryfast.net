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

class DashboardController extends Controller
{
    /**
     * Get operator dashboard statistics.
     */
    public function index(Request $request): JsonResponse
    {
        $operator = OperatorServiceProvider::getOperator();
        $period = $request->input('period', '30'); // days
        $startDate = Carbon::now()->subDays((int) $period)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        // Get today's stats for the frontend expected format
        $todayStats = $this->getTodayStats($operator->id);

        // Recent bookings with full details for table display
        $recentBookings = $this->getRecentBookings($operator->id);

        // Today's schedules
        $todaySchedules = $this->getTodaySchedules($operator->id);

        // Charts data
        $bookingsTrend = $this->getBookingsTrend($operator->id, $startDate, $endDate);
        $revenueTrend = $this->getRevenueTrend($operator->id, $startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => [
                // Frontend expected format
                'stats' => $todayStats,
                'recentBookings' => $recentBookings,
                'todaySchedules' => $todaySchedules,
                // Additional data for charts
                'charts' => [
                    'bookings_trend' => $bookingsTrend,
                    'revenue_trend' => $revenueTrend,
                ],
            ],
        ]);
    }

    /**
     * Get today's statistics in frontend expected format.
     */
    private function getTodayStats(int $operatorId): array
    {
        $today = today();

        // Today's bookings
        $todayBookings = Booking::where('operator_id', $operatorId)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['confirmed', 'completed', 'pending'])
            ->count();

        // Today's revenue
        $todayRevenue = Booking::where('operator_id', $operatorId)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['confirmed', 'completed'])
            ->sum('total_amount');

        // Today's passengers
        $todayPassengers = Booking::where('operator_id', $operatorId)
            ->whereDate('created_at', $today)
            ->whereIn('status', ['confirmed', 'completed'])
            ->sum('total_passengers');

        // Pending check-ins (passengers on today's schedules not yet checked in)
        $todayScheduleIds = Schedule::where('operator_id', $operatorId)
            ->whereDate('departure_date', $today)
            ->pluck('id');

        $pendingCheckIns = Passenger::whereHas('booking', function ($query) use ($operatorId, $todayScheduleIds) {
            $query->where('operator_id', $operatorId)
                ->whereIn('schedule_id', $todayScheduleIds)
                ->whereIn('status', ['confirmed', 'completed']);
        })
            ->where('boarding_status', 'pending')
            ->count();

        return [
            'todayBookings' => $todayBookings,
            'todayRevenue' => round($todayRevenue, 2),
            'todayPassengers' => $todayPassengers,
            'pendingCheckIns' => $pendingCheckIns,
        ];
    }

    /**
     * Get recent bookings with full details.
     */
    private function getRecentBookings(int $operatorId): array
    {
        return Booking::with(['schedule.route.originPort', 'schedule.route.destinationPort', 'user'])
            ->where('operator_id', $operatorId)
            ->whereIn('status', ['confirmed', 'completed', 'pending'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn($booking) => [
                'id' => $booking->id,
                'booking_reference' => $booking->booking_reference,
                'contact_name' => $booking->contact_name,
                'contact_email' => $booking->contact_email,
                'total_passengers' => $booking->total_passengers,
                'total_amount' => $booking->total_amount,
                'status' => $booking->status->value ?? $booking->status,
                'created_at' => $booking->created_at->toIso8601String(),
                'schedule' => $booking->schedule ? [
                    'id' => $booking->schedule->id,
                    'departure_date' => $booking->schedule->departure_date->format('Y-m-d'),
                    'departure_time' => $booking->schedule->departure_time?->format('H:i'),
                    'route' => $booking->schedule->route ? [
                        'origin_port' => [
                            'name' => $booking->schedule->route->originPort->name,
                            'code' => $booking->schedule->route->originPort->code,
                        ],
                        'destination_port' => [
                            'name' => $booking->schedule->route->destinationPort->name,
                            'code' => $booking->schedule->route->destinationPort->code,
                        ],
                    ] : null,
                ] : null,
            ])
            ->toArray();
    }

    /**
     * Get today's schedules.
     */
    private function getTodaySchedules(int $operatorId): array
    {
        return Schedule::with(['route.originPort', 'route.destinationPort', 'vessel'])
            ->where('operator_id', $operatorId)
            ->whereDate('departure_date', today())
            ->orderBy('departure_time')
            ->get()
            ->map(fn($schedule) => [
                'id' => $schedule->id,
                'departure_date' => $schedule->departure_date->format('Y-m-d'),
                'departure_time' => $schedule->departure_time?->format('H:i'),
                'arrival_time' => $schedule->arrival_time?->format('H:i'),
                'status' => $schedule->status->value ?? $schedule->status,
                'route' => $schedule->route ? [
                    'id' => $schedule->route->id,
                    'origin_port' => [
                        'id' => $schedule->route->originPort->id,
                        'name' => $schedule->route->originPort->name,
                        'code' => $schedule->route->originPort->code,
                    ],
                    'destination_port' => [
                        'id' => $schedule->route->destinationPort->id,
                        'name' => $schedule->route->destinationPort->name,
                        'code' => $schedule->route->destinationPort->code,
                    ],
                ] : null,
                'vessel' => $schedule->vessel ? [
                    'id' => $schedule->vessel->id,
                    'name' => $schedule->vessel->name,
                    'code' => $schedule->vessel->code,
                ] : null,
            ])
            ->toArray();
    }

    /**
     * Get bookings trend data for chart.
     */
    private function getBookingsTrend(int $operatorId, Carbon $startDate, Carbon $endDate): array
    {
        $days = $startDate->diffInDays($endDate);
        $groupBy = $days > 60 ? 'week' : 'day';

        $bookings = Booking::where('operator_id', $operatorId)
            ->whereIn('status', ['confirmed', 'completed'])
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
    private function getRevenueTrend(int $operatorId, Carbon $startDate, Carbon $endDate): array
    {
        $days = $startDate->diffInDays($endDate);
        $groupBy = $days > 60 ? 'week' : 'day';

        $revenue = Booking::where('operator_id', $operatorId)
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw($groupBy === 'week'
                    ? "DATE_TRUNC('week', created_at) as period"
                    : "DATE(created_at) as period"),
                DB::raw('SUM(total_amount) as total'),
                DB::raw('SUM(platform_fee) as fees')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return [
            'labels' => $revenue->pluck('period')->map(fn($d) => Carbon::parse($d)->format('M d'))->toArray(),
            'total' => $revenue->pluck('total')->map(fn($v) => round((float) $v, 2))->toArray(),
            'fees' => $revenue->pluck('fees')->map(fn($v) => round((float) $v, 2))->toArray(),
        ];
    }
}
