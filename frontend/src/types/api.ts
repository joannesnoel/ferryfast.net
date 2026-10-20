// API Response Types

export interface ApiResponse<T = unknown> {
  success: boolean;
  message: string | null;
  data: T;
}

export interface ApiError {
  success: false;
  message: string;
  errors?: Record<string, string[]>;
}

export interface PaginatedResponse<T> {
  data: T[];
  meta: {
    current_page: number;
    from: number;
    last_page: number;
    per_page: number;
    to: number;
    total: number;
  };
  links: {
    first: string;
    last: string;
    prev: string | null;
    next: string | null;
  };
}

// Search & Filter Types
export interface ScheduleSearchParams {
  origin_port_id: number;
  destination_port_id: number;
  date: string;
  adults?: number;
  children?: number;
  infants?: number;
}

export interface BookingListParams {
  page?: number;
  per_page?: number;
  status?: string;
  search?: string;
  from_date?: string;
  to_date?: string;
  schedule_id?: number;
}

// Form Data Types
export interface LoginForm {
  email: string;
  password: string;
}

export interface RegisterForm {
  name: string;
  email: string;
  phone?: string;
  password: string;
  password_confirmation: string;
}

export interface CreateBookingForm {
  schedule_id: number;
  contact_name: string;
  contact_email: string;
  contact_phone: string;
  adult_count: number;
  child_count: number;
  infant_count: number;
  accommodations: { 
    schedule_accommodation_id: number; 
    adult_quantity: number;
    child_quantity: number;
    infant_quantity: number;
  }[];
}

export interface PassengerForm {
  type: 'adult' | 'child' | 'infant';
  accommodation_class_id: number;
  first_name: string;
  last_name: string;
  gender?: 'male' | 'female';
  birthdate?: string;
  nationality?: string;
  special_requests?: string;
  requires_assistance?: boolean;
}

export interface CreateVesselForm {
  name: string;
  code: string;
  type?: string;
  description?: string;
  amenities?: string[];
}

export interface CreatePortForm {
  name: string;
  code: string;
  city?: string;
  province?: string;
  country?: string;
  address?: string;
  latitude?: number | null;
  longitude?: number | null;
  timezone?: string;
  facilities?: string[];
  status?: string;
}

export interface CreateRouteForm {
  origin_port_id: number | null;
  destination_port_id: number | null;
  name?: string;
  code?: string;
  distance_km?: number | null;
  base_duration_minutes?: number | null;
  description?: string;
  status?: string;
}

export interface CreateScheduleForm {
  route_id: number | null;
  vessel_id: number | null;
  departure_date: string;
  departure_time: string;
  arrival_time: string;
  status?: string;
  booking_open_until?: string;
  notes?: string;
  accommodations?: ScheduleAccommodationForm[];
}

export interface VesselAccommodationForm {
  accommodation_class_id: number | null;
  vessel_section_id?: number | null;
  capacity: number;
  default_price?: number | null;
  has_seat_numbers?: boolean;
  seat_prefix?: string;
}

export interface ScheduleAccommodationForm {
  vessel_accommodation_id: number;
  price: number;
  available_slots?: number;
}

export interface CreateAccommodationClassForm {
  name: string;
  code: string;
  description?: string;
  amenities?: string[];
  default_price?: number | null;
  color_code?: string;
  icon?: string;
  sort_order?: number;
  is_active?: boolean;
}

export interface CreateOperatorForm {
  name: string;
  slug: string;
  domain?: string | null;
  email: string;
  phone?: string | null;
  address?: string | null;
  status?: 'active' | 'suspended' | 'inactive';
  owner_name?: string;
  owner_email?: string;
  owner_password?: string;
  fee_type?: 'percentage' | 'fixed' | 'hybrid';
  percentage_rate?: number | null;
  fixed_fee?: number | null;
}

export interface UpdateFeeConfigForm {
  fee_type: 'percentage' | 'fixed' | 'hybrid';
  percentage_rate?: number | null;
  fixed_fee?: number | null;
  currency?: string;
}

// Check-in Types
export interface CheckInLookupResponse {
  booking: {
    reference: string;
    status: string;
    payment_status: string;
    schedule: {
      id: number;
      route: {
        origin: string;
        destination: string;
      };
      departure_at: string;
      vessel: {
        name: string;
      };
    };
  };
  passengers: CheckInPassenger[];
  summary: {
    total: number;
    checked_in: number;
    pending: number;
  };
}

export interface CheckInPassenger {
  id: number;
  ticket_number: string;
  name: string;
  type: 'adult' | 'child' | 'infant';
  accommodation_class: string;
  boarding_status: 'pending' | 'checked_in' | 'boarded' | 'no_show';
  checked_in_at: string | null;
  id_type: string | null;
  id_number: string | null;
  id_document_url: string | null;
}

export interface CheckInRequest {
  booking_reference: string;
  passenger_ids: number[];
  id_verified?: boolean;
}

export interface CheckInResponse {
  success: boolean;
  checked_in: {
    passenger_id: number;
    ticket_number: string;
    checked_in_at: string;
  }[];
  summary: {
    total: number;
    checked_in: number;
    pending: number;
  };
}
