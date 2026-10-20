// User & Auth Types
export interface User {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  role: UserRole;
  role_label: string;
  permissions: string[];
  operator_id: number | null;
  email_verified: boolean;
  last_login_at: string | null;
  operator?: { id: number; name: string; slug: string; logo_url: string | null } | null;
}

export type UserRole = 'super_admin' | 'owner' | 'manager' | 'agent' | 'accountant' | 'passenger';

export interface AuthResponse {
  user: User;
  token: string;
}

// Operator
export interface Operator {
  id: number;
  uuid: string;
  name: string;
  slug: string;
  domain: string | null;
  logo_path: string | null;
  email: string | null;
  phone: string | null;
  address?: string | null;
  status: 'active' | 'suspended' | 'inactive';
  settings: Record<string, unknown>;
  created_at: string;
  counts?: { vessels: number; ports: number; routes: number; schedules: number; bookings: number };
  owner?: { id: number; name: string; email: string };
  fee_config?: {
    fee_type: FeeType;
    percentage_rate: number | string | null;
    fixed_fee: number | string | null;
    currency: string;
    effective_from: string | null;
    effective_until: string | null;
  } | null;
}

// Port
export interface Port {
  id: number;
  name: string;
  code: string;
  city: string | null;
  province: string | null;
  country: string;
  address: string | null;
  latitude: number | null;
  longitude: number | null;
  timezone: string;
  facilities: string[];
  status: 'active' | 'inactive';
}

// Route
export interface Route {
  id: number;
  origin_port_id: number;
  destination_port_id: number;
  origin_port: Port;
  destination_port: Port;
  name: string | null;
  code: string | null;
  distance_km: number | null;
  base_duration_minutes: number | null;
  status: 'active' | 'inactive';
}

// Vessel
export interface Vessel {
  id: number;
  name: string;
  code: string;
  type: string | null;
  description: string | null;
  total_capacity: number;
  amenities: string[];
  images: string[];
  status: 'active' | 'inactive' | 'maintenance';
  sections: VesselSection[];
  accommodations: VesselAccommodation[];
}

export interface VesselSection {
  id: number;
  vessel_id: number;
  name: string;
  code: string;
  deck_level: number | null;
  description: string | null;
  sort_order: number;
}

export interface VesselAccommodation {
  id: number;
  vessel_id: number;
  accommodation_class_id: number;
  vessel_section_id: number | null;
  accommodation_class: AccommodationClass;
  section: VesselSection | null;
  capacity: number;
  default_price: number | null;
  has_seat_numbers: boolean;
}

// Accommodation Class
export interface AccommodationClass {
  id: number;
  name: string;
  code: string;
  description: string | null;
  amenities: string[];
  default_price: number | null;
  color_code: string | null;
  icon: string | null;
  sort_order: number;
  is_active: boolean;
}

// Schedule
export interface Schedule {
  id: number;
  route_id: number;
  vessel_id: number;
  route: Route;
  vessel: Vessel;
  departure_date: string;
  departure_time: string;
  arrival_time: string;
  status: ScheduleStatus;
  booking_open_until: string | null;
  notes: string | null;
  accommodations: ScheduleAccommodation[];
  lowest_price?: number;
  total_available?: number;
}

export type ScheduleStatus =
  | 'scheduled'
  | 'boarding'
  | 'departed'
  | 'arrived'
  | 'cancelled'
  | 'delayed';

export interface ScheduleAccommodation {
  id: number;
  schedule_id: number;
  vessel_accommodation_id: number;
  vessel_accommodation: VesselAccommodation;
  adult_price: number;
  child_price: number;
  infant_price: number;
  price: number; // Alias for adult_price (backwards compatibility)
  available_slots: number;
  total_slots: number;
  total_capacity?: number;
  status: 'available' | 'limited' | 'sold_out' | 'closed';
  accommodation_class?: AccommodationClass;
}

// Booking
export interface Booking {
  id: number;
  booking_reference: string;
  schedule_id: number;
  schedule: Schedule;
  user_id: number | null;
  contact_name: string;
  contact_email: string;
  contact_phone: string;
  adult_count: number;
  child_count: number;
  infant_count: number;
  total_passengers: number;
  subtotal: number;
  discount_amount: number;
  platform_fee: number;
  total_amount: number;
  currency: string;
  status: BookingStatus;
  payment_status: PaymentStatus;
  payment_method: string | null;
  expires_at: string | null;
  booked_at: string | null;
  confirmed_at: string | null;
  cancelled_at: string | null;
  passengers: Passenger[];
  tickets: Ticket[];
  created_at: string;
}

export type BookingStatus = 'pending' | 'confirmed' | 'cancelled' | 'completed' | 'expired';
export type PaymentStatus = 'pending' | 'paid' | 'refunded' | 'partial_refund' | 'failed';

// Passenger
export interface Passenger {
  id: number;
  booking_id: number;
  type: PassengerType;
  accommodation_class_id: number;
  accommodation_class: AccommodationClass;
  fare_amount: number;
  first_name: string;
  last_name: string;
  gender: 'male' | 'female' | null;
  birthdate: string | null;
  age_at_travel: number | null;
  nationality: string | null;
  id_type: IdType | null;
  id_number: string | null;
  id_document_path: string | null;
  id_document_url?: string;
  id_verified_at: string | null;
  boarding_status: BoardingStatus;
  checked_in_at: string | null;
  special_requests: string | null;
  requires_assistance: boolean;
  ticket?: Ticket;
}

export type PassengerType = 'adult' | 'child' | 'infant';
export type BoardingStatus = 'pending' | 'checked_in' | 'boarded' | 'no_show';

export type IdType =
  | 'passport'
  | 'national_id'
  | 'drivers_license'
  | 'postal_id'
  | 'voters_id'
  | 'prc_id'
  | 'senior_citizen_id'
  | 'pwd_id'
  | 'company_id'
  | 'school_id'
  | 'other';

// Ticket
export interface Ticket {
  id: number;
  booking_id: number;
  passenger_id: number;
  ticket_number: string;
  qr_code_path: string | null;
  qr_code_url?: string;
  status: 'valid' | 'used' | 'cancelled' | 'expired';
  validated_at: string | null;
}

// Platform Commission
export interface PlatformCommission {
  id: number;
  operator_id: number;
  operator: Operator | null;
  booking_id: number;
  booking?: { id: number; booking_reference: string; created_at: string; total_amount: number | string } | null;
  booking_reference: string;
  passenger_count: number;
  gross_amount: number | string;
  commission_amount: number | string;
  fee_calculation: { type?: string; rate?: number } & Record<string, unknown>;
  status: 'pending' | 'collected' | 'paid_out';
  collected_at: string | null;
  created_at: string;
}

// Fee Configuration
export interface OperatorFeeConfig {
  id: number;
  operator_id: number;
  fee_type: FeeType;
  percentage_rate: number | null;
  fixed_fee: number | null;
  currency: string;
  effective_from: string | null;
  effective_until: string | null;
}

export type FeeType = 'percentage' | 'fixed' | 'hybrid';
