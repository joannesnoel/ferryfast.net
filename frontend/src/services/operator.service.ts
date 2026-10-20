import api from './api';
import type {
  ApiResponse,
  PaginatedResponse,
  Vessel,
  VesselSection,
  VesselAccommodation,
  Port,
  Route,
  Schedule,
  AccommodationClass,
  Booking,
  CreateVesselForm,
  CreatePortForm,
  CreateRouteForm,
  CreateScheduleForm,
  CreateAccommodationClassForm,
  VesselAccommodationForm,
  BookingListParams,
  CheckInLookupResponse,
  CheckInRequest,
  CheckInResponse,
} from '@/types';

export const operatorService = {
  // Dashboard
  async getDashboard(): Promise<Record<string, unknown>> {
    const response = await api.get<ApiResponse<Record<string, unknown>>>('/operator/dashboard');
    return response.data.data;
  },

  // Accommodation Classes
  async getAccommodationClasses(): Promise<AccommodationClass[]> {
    const response = await api.get<ApiResponse<AccommodationClass[]>>(
      '/operator/accommodation-classes'
    );
    return response.data.data;
  },

  async createAccommodationClass(data: CreateAccommodationClassForm): Promise<AccommodationClass> {
    const response = await api.post<ApiResponse<AccommodationClass>>(
      '/operator/accommodation-classes',
      data
    );
    return response.data.data;
  },

  async updateAccommodationClass(
    id: number,
    data: Partial<CreateAccommodationClassForm>
  ): Promise<AccommodationClass> {
    const response = await api.put<ApiResponse<AccommodationClass>>(
      `/operator/accommodation-classes/${id}`,
      data
    );
    return response.data.data;
  },

  async deleteAccommodationClass(id: number): Promise<void> {
    await api.delete(`/operator/accommodation-classes/${id}`);
  },

  // Vessels
  async getVessels(): Promise<Vessel[]> {
    const response = await api.get<ApiResponse<Vessel[]>>('/operator/vessels');
    return response.data.data;
  },

  async getVessel(id: number): Promise<Vessel> {
    const response = await api.get<ApiResponse<Vessel>>(`/operator/vessels/${id}`);
    return response.data.data;
  },

  async createVessel(data: CreateVesselForm): Promise<Vessel> {
    const response = await api.post<ApiResponse<Vessel>>('/operator/vessels', data);
    return response.data.data;
  },

  async updateVessel(id: number, data: Partial<CreateVesselForm>): Promise<Vessel> {
    const response = await api.put<ApiResponse<Vessel>>(`/operator/vessels/${id}`, data);
    return response.data.data;
  },

  async deleteVessel(id: number): Promise<void> {
    await api.delete(`/operator/vessels/${id}`);
  },

  // Vessel Sections
  async createVesselSection(
    vesselId: number,
    data: Partial<VesselSection>
  ): Promise<VesselSection> {
    const response = await api.post<ApiResponse<VesselSection>>(
      `/operator/vessels/${vesselId}/sections`,
      data
    );
    return response.data.data;
  },

  async updateVesselSection(
    vesselId: number,
    sectionId: number,
    data: Partial<VesselSection>
  ): Promise<VesselSection> {
    const response = await api.put<ApiResponse<VesselSection>>(
      `/operator/vessels/${vesselId}/sections/${sectionId}`,
      data
    );
    return response.data.data;
  },

  async deleteVesselSection(vesselId: number, sectionId: number): Promise<void> {
    await api.delete(`/operator/vessels/${vesselId}/sections/${sectionId}`);
  },

  // Vessel Accommodations
  async createVesselAccommodation(
    vesselId: number,
    data: VesselAccommodationForm
  ): Promise<VesselAccommodation> {
    const response = await api.post<ApiResponse<VesselAccommodation>>(
      `/operator/vessels/${vesselId}/accommodations`,
      data
    );
    return response.data.data;
  },

  async updateVesselAccommodation(
    vesselId: number,
    accommodationId: number,
    data: Partial<VesselAccommodationForm>
  ): Promise<VesselAccommodation> {
    const response = await api.put<ApiResponse<VesselAccommodation>>(
      `/operator/vessels/${vesselId}/accommodations/${accommodationId}`,
      data
    );
    return response.data.data;
  },

  async deleteVesselAccommodation(vesselId: number, accommodationId: number): Promise<void> {
    await api.delete(`/operator/vessels/${vesselId}/accommodations/${accommodationId}`);
  },

  // Ports
  async getPorts(): Promise<Port[]> {
    const response = await api.get<ApiResponse<Port[]>>('/operator/ports');
    return response.data.data;
  },

  async getPort(id: number): Promise<Port> {
    const response = await api.get<ApiResponse<Port>>(`/operator/ports/${id}`);
    return response.data.data;
  },

  async createPort(data: CreatePortForm): Promise<Port> {
    const response = await api.post<ApiResponse<Port>>('/operator/ports', data);
    return response.data.data;
  },

  async updatePort(id: number, data: Partial<CreatePortForm>): Promise<Port> {
    const response = await api.put<ApiResponse<Port>>(`/operator/ports/${id}`, data);
    return response.data.data;
  },

  async deletePort(id: number): Promise<void> {
    await api.delete(`/operator/ports/${id}`);
  },

  // Routes
  async getRoutes(): Promise<Route[]> {
    const response = await api.get<ApiResponse<Route[]>>('/operator/routes');
    return response.data.data;
  },

  async getRoute(id: number): Promise<Route> {
    const response = await api.get<ApiResponse<Route>>(`/operator/routes/${id}`);
    return response.data.data;
  },

  async createRoute(data: CreateRouteForm): Promise<Route> {
    const response = await api.post<ApiResponse<Route>>('/operator/routes', data);
    return response.data.data;
  },

  async updateRoute(id: number, data: Partial<CreateRouteForm>): Promise<Route> {
    const response = await api.put<ApiResponse<Route>>(`/operator/routes/${id}`, data);
    return response.data.data;
  },

  async deleteRoute(id: number): Promise<void> {
    await api.delete(`/operator/routes/${id}`);
  },

  // Schedules
  async getSchedules(params?: {
    date_from?: string;
    date_to?: string;
    route_id?: number;
    vessel_id?: number;
    status?: string;
    upcoming?: boolean;
    page?: number;
    per_page?: number;
  }): Promise<{ data: Schedule[]; meta: { current_page: number; last_page: number; per_page: number; total: number } }> {
    const response = await api.get<{ success: boolean; data: Schedule[]; meta: { current_page: number; last_page: number; per_page: number; total: number } }>('/operator/schedules', { params });
    return { data: response.data.data, meta: response.data.meta };
  },

  async getSchedule(id: number): Promise<Schedule> {
    const response = await api.get<ApiResponse<Schedule>>(`/operator/schedules/${id}`);
    return response.data.data;
  },

  async createSchedule(data: CreateScheduleForm): Promise<Schedule> {
    const response = await api.post<ApiResponse<Schedule>>('/operator/schedules', data);
    return response.data.data;
  },

  async updateSchedule(id: number, data: Partial<CreateScheduleForm>): Promise<Schedule> {
    const response = await api.put<ApiResponse<Schedule>>(`/operator/schedules/${id}`, data);
    return response.data.data;
  },

  async deleteSchedule(id: number): Promise<void> {
    await api.delete(`/operator/schedules/${id}`);
  },

  async updateSchedulePricing(
    id: number,
    accommodations: { id: number; adult_price: number; child_price?: number; infant_price?: number }[]
  ): Promise<Schedule> {
    const response = await api.put<ApiResponse<Schedule>>(`/operator/schedules/${id}/pricing`, {
      accommodations,
    });
    return response.data.data;
  },

  async updateScheduleStatus(id: number, status: string): Promise<Schedule> {
    const response = await api.put<ApiResponse<Schedule>>(`/operator/schedules/${id}/status`, {
      status,
    });
    return response.data.data;
  },

  async getScheduleManifest(id: number): Promise<Booking[]> {
    const response = await api.get<ApiResponse<Booking[]>>(`/operator/schedules/${id}/manifest`);
    return response.data.data;
  },

  // Bookings
  async getBookings(params?: BookingListParams): Promise<PaginatedResponse<Booking>> {
    const response = await api.get<PaginatedResponse<Booking>>('/operator/bookings', { params });
    return response.data;
  },

  async getBooking(id: number): Promise<Booking> {
    const response = await api.get<ApiResponse<Booking>>(`/operator/bookings/${id}`);
    return response.data.data;
  },

  async cancelBooking(id: number, reason?: string): Promise<Booking> {
    const response = await api.put<ApiResponse<Booking>>(`/operator/bookings/${id}/cancel`, {
      reason,
    });
    return response.data.data;
  },

  async refundBooking(id: number, amount?: number): Promise<Booking> {
    const response = await api.post<ApiResponse<Booking>>(`/operator/bookings/${id}/refund`, {
      amount,
    });
    return response.data.data;
  },

  // Check-in
  async lookupCheckIn(query: string): Promise<CheckInLookupResponse> {
    const response = await api.get<ApiResponse<CheckInLookupResponse>>('/operator/check-in/lookup', {
      params: { q: query },
    });
    return response.data.data;
  },

  async processCheckIn(data: CheckInRequest): Promise<CheckInResponse> {
    const response = await api.post<ApiResponse<CheckInResponse>>('/operator/check-in', data);
    return response.data.data;
  },

  async getCheckInManifest(scheduleId: number): Promise<CheckInManifest> {
    const response = await api.get<ApiResponse<CheckInManifest>>(`/operator/check-in/manifest/${scheduleId}`);
    return response.data.data;
  },

  // Settings
  async getSettings(): Promise<OperatorSettings> {
    const response = await api.get<ApiResponse<OperatorSettings>>('/operator/settings');
    return response.data.data;
  },

  async updateCompanySettings(data: CompanySettings): Promise<CompanySettings> {
    const response = await api.put<ApiResponse<CompanySettings>>('/operator/settings/company', data);
    return response.data.data;
  },

  async uploadLogo(file: File): Promise<{ logo: string }> {
    const formData = new FormData();
    formData.append('logo', file);
    const response = await api.post<ApiResponse<{ logo: string }>>('/operator/settings/logo', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return response.data.data;
  },

  async updateBookingSettings(data: BookingSettings): Promise<BookingSettings> {
    const response = await api.put<ApiResponse<BookingSettings>>('/operator/settings/booking', data);
    return response.data.data;
  },

  async updateNotificationSettings(data: NotificationSettings): Promise<NotificationSettings> {
    const response = await api.put<ApiResponse<NotificationSettings>>('/operator/settings/notifications', data);
    return response.data.data;
  },

  async updateTermsSettings(data: TermsSettings): Promise<TermsSettings> {
    const response = await api.put<ApiResponse<TermsSettings>>('/operator/settings/terms', data);
    return response.data.data;
  },

  // Staff Management
  async getStaff(params?: StaffListParams): Promise<PaginatedResponse<StaffMember>> {
    const response = await api.get<PaginatedResponse<StaffMember>>('/operator/staff', { params });
    return response.data;
  },

  async getStaffMember(id: number): Promise<StaffMember> {
    const response = await api.get<ApiResponse<StaffMember>>(`/operator/staff/${id}`);
    return response.data.data;
  },

  async createStaffMember(data: CreateStaffForm): Promise<StaffMember> {
    const response = await api.post<ApiResponse<StaffMember>>('/operator/staff', data);
    return response.data.data;
  },

  async updateStaffMember(id: number, data: UpdateStaffForm): Promise<StaffMember> {
    const response = await api.put<ApiResponse<StaffMember>>(`/operator/staff/${id}`, data);
    return response.data.data;
  },

  async updateStaffPassword(id: number, password: string, password_confirmation: string): Promise<void> {
    await api.put(`/operator/staff/${id}/password`, { password, password_confirmation });
  },

  async deleteStaffMember(id: number): Promise<void> {
    await api.delete(`/operator/staff/${id}`);
  },

  async getRolesAndPermissions(): Promise<RolesPermissionsResponse> {
    const response = await api.get<ApiResponse<RolesPermissionsResponse>>('/operator/staff/roles-permissions');
    return response.data.data;
  },

  // Reports
  async getReports(params?: ReportParams): Promise<ReportsData> {
    const response = await api.get<ApiResponse<ReportsData>>('/operator/reports', { params });
    return response.data.data;
  },

  async getSalesReport(params?: ReportParams & { group_by?: string }): Promise<SalesReportData> {
    const response = await api.get<ApiResponse<SalesReportData>>('/operator/reports/sales', { params });
    return response.data.data;
  },

  async getRoutesReport(params?: ReportParams): Promise<RouteReportData[]> {
    const response = await api.get<ApiResponse<RouteReportData[]>>('/operator/reports/routes', { params });
    return response.data.data;
  },

  async getOccupancyReport(params?: ReportParams): Promise<OccupancyReportData[]> {
    const response = await api.get<ApiResponse<OccupancyReportData[]>>('/operator/reports/occupancy', { params });
    return response.data.data;
  },
};

// Types for settings, staff, and reports
export interface CheckInManifestPassenger {
  id: number;
  booking_reference: string;
  name: string;
  type: string;
  accommodation_class: string | null;
  ticket_number: string | null;
  boarding_status: string;
  checked_in_at: string | null;
}

export interface CheckInManifest {
  schedule: Schedule;
  summary: {
    total_bookings: number;
    total_passengers: number;
    checked_in: number;
    pending: number;
    by_type: { adult: number; child: number; infant: number };
    by_class: { class: string; count: number; checked_in: number }[];
  };
  passengers: CheckInManifestPassenger[];
}

export interface OperatorSettings {
  company: CompanySettings;
  booking: BookingSettings;
  notifications: NotificationSettings;
  terms: TermsSettings;
}

export interface CompanySettings {
  name: string;
  email: string;
  phone: string | null;
  address: string | null;
  logo: string | null;
}

export interface BookingSettings {
  advance_booking_days: number;
  min_booking_hours: number;
  max_passengers_per_booking: number;
  allow_infant_without_seat: boolean;
  require_id_verification: boolean;
  auto_cancel_pending_hours: number;
}

export interface NotificationSettings {
  booking_confirmation: boolean;
  payment_reminder: boolean;
  trip_reminder: boolean;
  trip_reminder_hours: number;
  cancellation_notice: boolean;
  schedule_changes: boolean;
}

export interface TermsSettings {
  cancellation_policy: string;
  refund_policy: string;
  terms_conditions: string;
  privacy_policy: string;
}

export interface StaffMember {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  role: string;
  role_label: string;
  permissions: string[];
  status: string;
  last_login_at: string | null;
  created_at: string;
}

export interface StaffListParams {
  search?: string;
  role?: string;
  status?: string;
  per_page?: number;
  page?: number;
}

export interface CreateStaffForm {
  name: string;
  email: string;
  phone?: string;
  password: string;
  role: string;
  permissions?: string[];
}

export interface UpdateStaffForm {
  name: string;
  email: string;
  phone?: string;
  role: string;
  permissions?: string[];
  status?: string;
}

export interface RolesPermissionsResponse {
  roles: { value: string; label: string; description: string }[];
  permissions: {
    group: string;
    items: { value: string; label: string }[];
  }[];
}

export interface ReportParams {
  start_date?: string;
  end_date?: string;
}

export interface ReportsData {
  summary: {
    total_bookings: number;
    total_passengers: number;
    total_revenue: number;
    avg_booking_value: number;
    cancelled_bookings: number;
    pending_bookings: number;
    total_schedules: number;
  };
  bookings_by_status: Record<string, number>;
  revenue_by_route: { route: string; revenue: number }[];
  bookings_trend: { labels: string[]; data: number[] };
  revenue_trend: { labels: string[]; data: number[] };
  top_routes: { route: string; bookings: number; passengers: number }[];
  passenger_demographics: { by_type: Record<string, number>; total: number };
  period: { start_date: string; end_date: string };
}

export interface SalesReportData {
  records: {
    period: string;
    bookings: number;
    passengers: number;
    subtotal: number;
    discounts: number;
    platform_fees: number;
    total_revenue: number;
    avg_booking_value: number;
  }[];
  totals: {
    bookings: number;
    passengers: number;
    subtotal: number;
    discounts: number;
    platform_fees: number;
    total_revenue: number;
    avg_booking_value: number;
  };
  group_by: string;
}

export interface RouteReportData {
  route_id: number;
  route_name: string;
  origin: string;
  destination: string;
  bookings: number;
  passengers: number;
  revenue: number;
  avg_booking_value: number;
  revenue_percentage: number;
}

export interface OccupancyReportData {
  schedule_id: number;
  date: string;
  departure_time: string;
  route: string;
  vessel: string;
  total_capacity: number;
  total_booked: number;
  available: number;
  occupancy_rate: number;
  status: string;
  accommodations: {
    class: string;
    total: number;
    booked: number;
    available: number;
    occupancy: number;
  }[];
}
