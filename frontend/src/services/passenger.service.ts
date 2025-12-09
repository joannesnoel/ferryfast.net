import api from './api';
import type {
  ApiResponse,
  Port,
  Route,
  Schedule,
  Booking,
  ScheduleSearchParams,
  CreateBookingForm,
  PassengerForm,
} from '@/types';

export const passengerService = {
  // Ports
  async getPorts(): Promise<Port[]> {
    const response = await api.get<ApiResponse<Port[]>>('/passenger/ports');
    return response.data.data;
  },

  // Routes
  async getRoutes(): Promise<Route[]> {
    const response = await api.get<ApiResponse<Route[]>>('/passenger/routes');
    return response.data.data;
  },

  // Schedules
  async searchSchedules(params: ScheduleSearchParams): Promise<Schedule[]> {
    const response = await api.get<ApiResponse<Schedule[]>>('/passenger/schedules', { params });
    return response.data.data;
  },

  async getSchedule(id: number): Promise<Schedule> {
    const response = await api.get<ApiResponse<Schedule>>(`/passenger/schedules/${id}`);
    return response.data.data;
  },

  // Bookings
  async createBooking(data: CreateBookingForm): Promise<{ booking_reference: string; expires_at: string; total_amount: number; booking: Booking }> {
    const response = await api.post<ApiResponse<{ booking_reference: string; expires_at: string; total_amount: number; booking: Booking }>>('/passenger/bookings', data);
    return response.data.data;
  },

  async getBooking(reference: string): Promise<Booking> {
    const response = await api.get<ApiResponse<Booking>>(`/passenger/bookings/${reference}`);
    return response.data.data;
  },

  async addPassengers(
    reference: string,
    passengers: (PassengerForm & { schedule_accommodation_id: number })[]
  ): Promise<{ passengers: Array<{ id: number; type: string; full_name: string }> }> {
    const response = await api.post<ApiResponse<{ passengers: Array<{ id: number; type: string; full_name: string }> }>>(
      `/passenger/bookings/${reference}/passengers`,
      { passengers }
    );
    return response.data.data;
  },

  async uploadPassengerId(
    reference: string,
    passengerId: number,
    data: FormData
  ): Promise<{ id_document_url: string }> {
    const response = await api.post<ApiResponse<{ id_document_url: string }>>(
      `/passenger/bookings/${reference}/passengers/${passengerId}/id`,
      data,
      {
        headers: {
          'Content-Type': 'multipart/form-data',
        },
      }
    );
    return response.data.data;
  },

  async confirmBooking(reference: string, paymentMethod: string): Promise<Booking> {
    const response = await api.post<ApiResponse<Booking>>(
      `/passenger/bookings/${reference}/confirm`,
      { payment_method: paymentMethod }
    );
    return response.data.data;
  },

  // PayMongo Checkout
  async createCheckoutSession(
    reference: string,
    successUrl: string,
    cancelUrl: string
  ): Promise<{ checkout_url: string; checkout_session_id: string }> {
    const response = await api.post<ApiResponse<{ checkout_url: string; checkout_session_id: string }>>(
      `/passenger/bookings/${reference}/checkout`,
      { success_url: successUrl, cancel_url: cancelUrl }
    );
    return response.data.data;
  },

  async verifyPaymentStatus(reference: string): Promise<PaymentStatus> {
    const response = await api.get<ApiResponse<PaymentStatus>>(
      `/passenger/bookings/${reference}/payment-status`
    );
    return response.data.data;
  },

  async cancelBooking(reference: string, reason?: string): Promise<Booking> {
    const response = await api.post<ApiResponse<Booking>>(
      `/passenger/bookings/${reference}/cancel`,
      { reason }
    );
    return response.data.data;
  },

  // My Bookings (authenticated)
  async getMyBookings(): Promise<Booking[]> {
    const response = await api.get<ApiResponse<Booking[]>>('/passenger/my-bookings');
    return response.data.data;
  },

  // Tickets
  async downloadTicket(ticketId: number): Promise<Blob> {
    const response = await api.get(`/passenger/tickets/${ticketId}/download`, {
      responseType: 'blob',
    });
    return response.data;
  },

  // Dashboard (authenticated)
  async getDashboard(): Promise<PassengerDashboard> {
    const response = await api.get<ApiResponse<PassengerDashboard>>('/passenger/dashboard');
    return response.data.data;
  },
};

// Types
export interface PassengerDashboard {
  stats: {
    total_bookings: number;
    upcoming_trips: number;
    completed_trips: number;
    total_passengers: number;
    total_spent: number;
  };
  upcoming_bookings: PassengerBookingSummary[];
  recent_bookings: PassengerBookingSummary[];
  travel_history: {
    routes_traveled: number;
    ports_visited: number;
    favorite_route: { name: string; trips: number } | null;
  };
  user: {
    name: string;
    email: string;
    member_since: string;
  };
}

export interface PassengerBookingSummary {
  id: number;
  booking_reference: string;
  status: string;
  payment_status: string;
  total_passengers: number;
  total_amount: number;
  created_at: string;
  schedule: {
    id: number;
    departure_date: string;
    departure_time: string;
    arrival_time: string;
    route: {
      origin_port: { name: string; code: string };
      destination_port: { name: string; code: string };
    };
    vessel: { name: string } | null;
  } | null;
}

export interface PaymentStatus {
  booking_reference: string;
  booking_status: string;
  payment_status: string;
  is_paid: boolean;
  is_confirmed: boolean;
  payment: {
    status: string;
    payment_method: string;
    paid_at: string | null;
  } | null;
}
