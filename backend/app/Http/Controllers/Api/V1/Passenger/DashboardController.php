<?php

namespace App\Http\Controllers\Api\V1\Passenger;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Get passenger dashboard data.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Get booking statistics
        $stats = $this->getBookingStats($user->id);

        // Get upcoming bookings (next 5)
        $upcomingBookings = $this->getUpcomingBookings($user->id, 5);

        // Get recent bookings (last 5)
        $recentBookings = $this->getRecentBookings($user->id, 5);

        // Travel history summary
        $travelHistory = $this->getTravelHistory($user->id);

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'upcoming_bookings' => $upcomingBookings,
                'recent_bookings' => $recentBookings,
                'travel_history' => $travelHistory,
                'user' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'member_since' => $user->created_at->format('F Y'),
                ],
            ],
        ]);
    }

    /**
     * Get booking statistics for user.
     */
    private function getBookingStats(int $userId): array
    {
        $now = Carbon::now();

        // Total bookings
        $totalBookings = Booking::where('user_id', $userId)
            ->whereIn('status', ['confirmed', 'completed'])
            ->count();

        // Upcoming trips
        $upcomingTrips = Booking::where('user_id', $userId)
            ->whereIn('status', ['confirmed'])
            ->whereHas('schedule', function ($query) use ($now) {
                $query->where('departure_date', '>=', $now->format('Y-m-d'));
            })
            ->count();

        // Completed trips
        $completedTrips = Booking::where('user_id', $userId)
            ->where('status', 'completed')
            ->count();

        // Total passengers traveled
        $totalPassengers = Booking::where('user_id', $userId)
            ->whereIn('status', ['confirmed', 'completed'])
            ->sum('total_passengers');

        // Total spent
        $totalSpent = Booking::where('user_id', $userId)
            ->whereIn('status', ['confirmed', 'completed'])
            ->sum('total_amount');

        return [
            'total_bookings' => $totalBookings,
            'upcoming_trips' => $upcomingTrips,
            'completed_trips' => $completedTrips,
            'total_passengers' => $totalPassengers,
            'total_spent' => round($totalSpent, 2),
        ];
    }

    /**
     * Get upcoming bookings.
     */
    private function getUpcomingBookings(int $userId, int $limit): array
    {
        $now = Carbon::now();

        return Booking::with(['schedule.route.originPort', 'schedule.route.destinationPort', 'schedule.vessel'])
            ->where('user_id', $userId)
            ->whereIn('status', ['confirmed', 'pending'])
            ->whereHas('schedule', function ($query) use ($now) {
                $query->where('departure_date', '>=', $now->format('Y-m-d'));
            })
            ->orderBy(
                Booking::select('departure_date')
                    ->from('schedules')
                    ->whereColumn('schedules.id', 'bookings.schedule_id')
                    ->limit(1)
            )
            ->limit($limit)
            ->get()
            ->map(fn($booking) => $this->formatBooking($booking))
            ->toArray();
    }

    /**
     * Get recent bookings.
     */
    private function getRecentBookings(int $userId, int $limit): array
    {
        return Booking::with(['schedule.route.originPort', 'schedule.route.destinationPort', 'schedule.vessel'])
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(fn($booking) => $this->formatBooking($booking))
            ->toArray();
    }

    /**
     * Get travel history summary.
     */
    private function getTravelHistory(int $userId): array
    {
        // Routes visited
        $routesVisited = Booking::where('bookings.user_id', $userId)
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')
            ->distinct('schedules.route_id')
            ->count('schedules.route_id');

        // Ports visited
        $portsVisited = Booking::where('bookings.user_id', $userId)
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')
            ->join('routes', 'schedules.route_id', '=', 'routes.id')
            ->selectRaw('COUNT(DISTINCT routes.origin_port_id) + COUNT(DISTINCT routes.destination_port_id) as port_count')
            ->first()
            ->port_count ?? 0;

        // Favorite route
        $favoriteRoute = Booking::where('bookings.user_id', $userId)
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->join('schedules', 'bookings.schedule_id', '=', 'schedules.id')
            ->join('routes', 'schedules.route_id', '=', 'routes.id')
            ->join('ports as origin', 'routes.origin_port_id', '=', 'origin.id')
            ->join('ports as destination', 'routes.destination_port_id', '=', 'destination.id')
            ->selectRaw('CONCAT(origin.name, \' → \', destination.name) as route_name, COUNT(*) as trip_count')
            ->groupBy('route_name')
            ->orderByDesc('trip_count')
            ->first();

        return [
            'routes_traveled' => $routesVisited,
            'ports_visited' => $portsVisited,
            'favorite_route' => $favoriteRoute ? [
                'name' => $favoriteRoute->route_name,
                'trips' => $favoriteRoute->trip_count,
            ] : null,
        ];
    }

    /**
     * Format booking for response.
     */
    private function formatBooking(Booking $booking): array
    {
        return [
            'id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'status' => $booking->status->value ?? $booking->status,
            'payment_status' => $booking->payment_status->value ?? $booking->payment_status,
            'total_passengers' => $booking->total_passengers,
            'total_amount' => $booking->total_amount,
            'created_at' => $booking->created_at->toIso8601String(),
            'schedule' => $booking->schedule ? [
                'id' => $booking->schedule->id,
                'departure_date' => $booking->schedule->departure_date->format('Y-m-d'),
                'departure_time' => $booking->schedule->departure_time?->format('H:i'),
                'arrival_time' => $booking->schedule->arrival_time?->format('H:i'),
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
                'vessel' => $booking->schedule->vessel ? [
                    'name' => $booking->schedule->vessel->name,
                ] : null,
            ] : null,
        ];
    }
}
