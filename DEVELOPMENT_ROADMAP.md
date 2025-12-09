# Ferry Ticketing System - Development Roadmap

> Multi-tenant ferry ticketing platform with PWA support  
> **Stack:** Laravel 11 (API) + Quasar Framework (Vue 3 PWA)

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Architecture](#2-architecture)
3. [Technology Stack](#3-technology-stack)
4. [Multi-Tenancy Strategy](#4-multi-tenancy-strategy)
5. [User Roles & Portals](#5-user-roles--portals)
6. [Revenue Model](#6-revenue-model)
7. [Database Schema](#7-database-schema)
8. [Accommodation System](#8-accommodation-system)
9. [Booking Flow](#9-booking-flow)
10. [Ticketing & Check-in](#10-ticketing--check-in)
11. [API Structure](#11-api-structure)
12. [Frontend Structure (Quasar)](#12-frontend-structure-quasar)
13. [Performance & Scaling](#13-performance--scaling)
14. [Development Phases](#14-development-phases)
15. [Deployment Architecture](#15-deployment-architecture)

---

## 1. Project Overview

### Business Requirements

| Requirement | Description |
|-------------|-------------|
| Multi-tenant | Multiple ferry operators on single platform |
| Revenue Model | Commission/processing fee per ticket (no subscriptions) |
| Scale Target | Thousands of bookings per day |
| Platforms | Web (PWA), installable on mobile devices |
| User Types | Super Admin, Operator Staff, Passengers |

### Key Features

- **Passengers:** Search, book, pay, receive QR tickets
- **Operators:** Manage vessels, schedules, pricing, check-in passengers
- **Super Admin:** Manage tenants, configure platform fees, view analytics

---

## 2. Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                        CDN (CloudFlare)                         │
│                    Static assets + PWA shell                    │
├─────────────────────────────────────────────────────────────────┤
│                     Load Balancer (Nginx)                       │
├───────────────────────┬─────────────────────────────────────────┤
│                       │                                         │
│   Quasar PWA (SPA)    │         Laravel API (Stateless)         │
│   ─────────────────   │         ────────────────────────        │
│   • Super Admin App   │         • Sanctum Token Auth            │
│   • Operator App      │         • RESTful JSON API              │
│   • Passenger App     │         • Horizontal Scaling            │
│                       │         • Queue Workers (Horizon)       │
│                       │                                         │
├───────────────────────┴─────────────────────────────────────────┤
│                         Redis Cluster                           │
│          (Cache, Sessions, Queues, Rate Limiting, Locks)        │
├─────────────────────────────────────────────────────────────────┤
│              PostgreSQL (Primary + Read Replicas)               │
│                    Tenant ID Partitioning                       │
├─────────────────────────────────────────────────────────────────┤
│                      S3 / MinIO Storage                         │
│              (ID Documents, Tickets, QR Codes)                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Technology Stack

### Backend

| Component | Technology | Purpose |
|-----------|------------|---------|
| Framework | Laravel 11 | API-only, stateless |
| Auth | Laravel Sanctum | API token authentication |
| Database | PostgreSQL 15+ | Primary data store |
| Cache | Redis | Caching, session, queues |
| Queue | Laravel Horizon | Job processing & monitoring |
| Storage | S3 / MinIO | File uploads (ID docs, tickets) |
| Search | Meilisearch | Fast search (optional) |

### Frontend

| Component | Technology | Purpose |
|-----------|------------|---------|
| Framework | Quasar 2.x (Vue 3) | PWA framework |
| Build Tool | Vite | Fast builds |
| State | Pinia | State management |
| HTTP | Axios | API communication |
| UI Components | Quasar Components | Material Design UI |
| Icons | Material Icons + MDI | Icon sets |
| PWA | Quasar PWA Mode | Service worker, offline |

### Why Quasar Framework?

| Feature | Benefit |
|---------|---------|
| **Built-in PWA support** | Service workers, manifest, offline mode out of the box |
| **Rich component library** | 70+ Material Design components, no extra UI library needed |
| **Single codebase** | Same code for SPA, PWA, SSR, Mobile (Capacitor), Desktop (Electron) |
| **Responsive utilities** | Built-in responsive CSS classes and breakpoint handling |
| **Dark mode** | Native dark mode support |
| **RTL support** | Right-to-left language support built-in |
| **Form validation** | Built-in validation rules |
| **Quasar CLI** | Powerful dev tools and build optimization |

---

## 4. Multi-Tenancy Strategy

### Approach: Single Database with Tenant ID

```
┌─────────────────────────────────────────────────────────────┐
│                    Single Database                           │
├─────────────────────────────────────────────────────────────┤
│  All tables include `tenant_id` column                      │
│  Global scopes automatically filter by tenant               │
│  Indexes: (tenant_id, ...) for all queries                  │
└─────────────────────────────────────────────────────────────┘
```

### Tenant Resolution

| Method | URL Pattern | Use Case |
|--------|-------------|----------|
| Subdomain | `{tenant}.ferrytickets.com` | Operator & passenger portals |
| Custom Domain | `bookings.operatorname.com` | White-label option |
| Header | `X-Tenant-ID` | API calls |

### Implementation

```php
// Middleware: ResolveTenant
public function handle($request, Closure $next)
{
    $tenant = $this->resolveTenant($request);
    
    if (!$tenant) {
        abort(404, 'Tenant not found');
    }
    
    app()->instance('tenant', $tenant);
    
    return $next($request);
}

// Model: Trait for automatic scoping
trait BelongsToTenant
{
    protected static function bootBelongsToTenant()
    {
        static::addGlobalScope('tenant', function ($query) {
            if ($tenant = app('tenant')) {
                $query->where('tenant_id', $tenant->id);
            }
        });
        
        static::creating(function ($model) {
            if ($tenant = app('tenant')) {
                $model->tenant_id = $tenant->id;
            }
        });
    }
}
```

---

## 5. User Roles & Portals

### Portal Structure

| Portal | URL | Framework Mode | Users |
|--------|-----|----------------|-------|
| Super Admin | `admin.ferrytickets.com` | Quasar SPA | Platform administrators |
| Operator | `{tenant}.ferrytickets.com/manage` | Quasar SPA | Ferry company staff |
| Passenger | `{tenant}.ferrytickets.com` | Quasar PWA | Public customers |

### Role Hierarchy

```
SUPER ADMIN (Platform Level)
├── Manage tenants (ferry operators)
├── Configure platform commission rates
├── View platform-wide analytics
├── Manage payment gateway settings
└── System configuration

OPERATOR ROLES (Tenant Level)
├── Owner
│   ├── All permissions
│   ├── Manage staff accounts
│   ├── View commission reports
│   └── Configure tenant settings
│
├── Manager
│   ├── Manage vessels & sections
│   ├── Manage accommodation classes
│   ├── Manage routes & ports
│   ├── Manage schedules & pricing
│   ├── View reports
│   └── Manage bookings
│
├── Agent
│   ├── Check-in passengers (QR scan)
│   ├── Lookup bookings
│   ├── View passenger manifest
│   └── Process walk-in bookings
│
└── Accountant
    ├── View financial reports
    ├── Process refunds
    └── View commission statements

PASSENGER (Public)
├── Search schedules
├── Book tickets (multi-passenger)
├── Upload ID documents
├── Make payments
├── View/download tickets
├── Manage bookings
└── Request refunds
```

### Permissions Matrix

```php
// Permission constants
class Permissions
{
    // Vessels
    const VESSELS_VIEW = 'vessels.view';
    const VESSELS_MANAGE = 'vessels.manage';
    
    // Accommodations
    const ACCOMMODATIONS_VIEW = 'accommodations.view';
    const ACCOMMODATIONS_MANAGE = 'accommodations.manage';
    
    // Schedules
    const SCHEDULES_VIEW = 'schedules.view';
    const SCHEDULES_MANAGE = 'schedules.manage';
    const PRICING_MANAGE = 'pricing.manage';
    
    // Bookings
    const BOOKINGS_VIEW = 'bookings.view';
    const BOOKINGS_MANAGE = 'bookings.manage';
    const BOOKINGS_REFUND = 'bookings.refund';
    
    // Check-in
    const CHECKIN_PROCESS = 'checkin.process';
    const CHECKIN_VIEW_ID = 'checkin.view_id';
    const MANIFEST_VIEW = 'manifest.view';
    
    // Reports
    const REPORTS_VIEW = 'reports.view';
    const REPORTS_FINANCIAL = 'reports.financial';
    
    // Settings
    const SETTINGS_MANAGE = 'settings.manage';
    const STAFF_MANAGE = 'staff.manage';
}
```

---

## 6. Revenue Model

### Commission Structure

```
┌─────────────────────────────────────────────────────────────┐
│                  COMMISSION OPTIONS                          │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  PERCENTAGE:     X% of ticket price                         │
│                  e.g., 3% of ₱1,000 = ₱30                   │
│                                                              │
│  FIXED:          ₱X per passenger                           │
│                  e.g., ₱15 × 3 passengers = ₱45             │
│                                                              │
│  HYBRID:         X% + ₱Y per passenger                      │
│                  e.g., 2% + ₱10 per passenger               │
│                  ₱1,000 × 2% + (₱10 × 3) = ₱20 + ₱30 = ₱50  │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

### Database Schema

```sql
-- Platform-wide default settings
platform_settings (
    id,
    key VARCHAR UNIQUE,        -- 'default_fee_type', 'default_percentage', etc.
    value JSONB,
    updated_at
)

-- Per-tenant fee configuration (overrides defaults)
tenant_fee_configs (
    id,
    tenant_id UNIQUE,
    fee_type VARCHAR,          -- 'percentage', 'fixed', 'hybrid'
    percentage_rate DECIMAL,   -- e.g., 3.50
    fixed_fee DECIMAL,         -- e.g., 15.00
    currency VARCHAR,          -- 'PHP'
    effective_from DATE,
    effective_until DATE,
    created_at,
    updated_at
)

-- Commission ledger (per booking)
platform_commissions (
    id,
    tenant_id,
    booking_id,
    booking_reference,
    passenger_count,
    gross_amount DECIMAL,      -- Total booking value
    commission_amount DECIMAL, -- Platform fee
    fee_calculation JSONB,     -- Audit trail of calculation
    status VARCHAR,            -- 'pending', 'collected', 'paid_out'
    collected_at,
    created_at
)
```

### Commission Calculation

```php
class CommissionCalculator
{
    public function calculate(Booking $booking): CommissionResult
    {
        $config = $this->getTenantConfig($booking->tenant_id);
        
        $amount = match ($config->fee_type) {
            'percentage' => $this->calculatePercentage($booking, $config),
            'fixed' => $this->calculateFixed($booking, $config),
            'hybrid' => $this->calculateHybrid($booking, $config),
        };
        
        return new CommissionResult(
            amount: round($amount, 2),
            calculation: [
                'fee_type' => $config->fee_type,
                'gross_amount' => $booking->subtotal,
                'passenger_count' => $booking->total_passengers,
                'rate_applied' => $config->toArray(),
            ]
        );
    }
    
    private function calculatePercentage(Booking $booking, $config): float
    {
        return $booking->subtotal * ($config->percentage_rate / 100);
    }
    
    private function calculateFixed(Booking $booking, $config): float
    {
        return $booking->total_passengers * $config->fixed_fee;
    }
    
    private function calculateHybrid(Booking $booking, $config): float
    {
        return $this->calculatePercentage($booking, $config) 
             + $this->calculateFixed($booking, $config);
    }
}
```

---

## 7. Database Schema

### Entity Relationship Diagram

```
tenants
    │
    ├── users (tenant staff)
    ├── vessels
    │       ├── vessel_sections
    │       └── vessel_accommodations
    │               └── → accommodation_classes
    ├── ports
    ├── routes
    │       ├── → origin_port
    │       └── → destination_port
    ├── schedules
    │       ├── → route
    │       ├── → vessel
    │       └── schedule_accommodations
    │               └── passenger_slots
    ├── bookings
    │       ├── → schedule
    │       ├── → user (optional)
    │       ├── passengers
    │       │       ├── → passenger_slot
    │       │       └── tickets
    │       └── payments
    └── accommodation_classes
```

### Core Tables

```sql
-- ============================================
-- TENANT & USERS
-- ============================================

CREATE TABLE tenants (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    domain VARCHAR(255) UNIQUE,
    logo_path VARCHAR(500),
    settings JSONB DEFAULT '{}',
    status VARCHAR(20) DEFAULT 'active',  -- active, suspended, inactive
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE TABLE users (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT REFERENCES tenants(id),  -- NULL for super admins
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    role VARCHAR(50) NOT NULL,  -- super_admin, owner, manager, agent, accountant, passenger
    permissions JSONB DEFAULT '[]',
    email_verified_at TIMESTAMP,
    settings JSONB DEFAULT '{}',
    last_login_at TIMESTAMP,
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    
    UNIQUE(tenant_id, email)
);

CREATE INDEX idx_users_tenant_role ON users(tenant_id, role);
CREATE INDEX idx_users_email ON users(email);

-- ============================================
-- VESSELS & ACCOMMODATIONS
-- ============================================

CREATE TABLE vessels (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id),
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) NOT NULL,
    type VARCHAR(50),  -- ferry, fastcraft, roro
    description TEXT,
    total_capacity INT NOT NULL,
    amenities JSONB DEFAULT '[]',
    images JSONB DEFAULT '[]',
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    
    UNIQUE(tenant_id, code)
);

CREATE TABLE vessel_sections (
    id BIGSERIAL PRIMARY KEY,
    vessel_id BIGINT NOT NULL REFERENCES vessels(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,  -- 'Upper Deck', 'Lower Deck - Front'
    code VARCHAR(50) NOT NULL,
    deck_level INT,
    description TEXT,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    
    UNIQUE(vessel_id, code)
);

CREATE TABLE accommodation_classes (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id),
    name VARCHAR(100) NOT NULL,  -- 'VIP Cabin', 'Economy A'
    code VARCHAR(50) NOT NULL,   -- 'VIP', 'ECO-A'
    description TEXT,
    amenities JSONB DEFAULT '[]',
    default_price DECIMAL(10,2),
    color_code VARCHAR(7),  -- '#FF5733' for UI
    icon VARCHAR(50),
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    
    UNIQUE(tenant_id, code)
);

CREATE TABLE vessel_accommodations (
    id BIGSERIAL PRIMARY KEY,
    vessel_id BIGINT NOT NULL REFERENCES vessels(id) ON DELETE CASCADE,
    accommodation_class_id BIGINT NOT NULL REFERENCES accommodation_classes(id),
    vessel_section_id BIGINT REFERENCES vessel_sections(id),
    capacity INT NOT NULL,  -- Number of slots
    default_price DECIMAL(10,2),  -- Override class default
    has_seat_numbers BOOLEAN DEFAULT false,
    seat_prefix VARCHAR(10),  -- 'A', 'B' for seat numbering
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    
    UNIQUE(vessel_id, accommodation_class_id, vessel_section_id)
);

-- ============================================
-- PORTS & ROUTES
-- ============================================

CREATE TABLE ports (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id),
    name VARCHAR(255) NOT NULL,
    code VARCHAR(20) NOT NULL,
    city VARCHAR(100),
    province VARCHAR(100),
    country VARCHAR(100) DEFAULT 'Philippines',
    address TEXT,
    coordinates POINT,
    timezone VARCHAR(50) DEFAULT 'Asia/Manila',
    facilities JSONB DEFAULT '[]',
    contact_info JSONB DEFAULT '{}',
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    
    UNIQUE(tenant_id, code)
);

CREATE TABLE routes (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id),
    origin_port_id BIGINT NOT NULL REFERENCES ports(id),
    destination_port_id BIGINT NOT NULL REFERENCES ports(id),
    name VARCHAR(255),  -- Auto-generated or custom
    code VARCHAR(50),
    distance_km DECIMAL(8,2),
    base_duration_minutes INT,
    description TEXT,
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    
    UNIQUE(tenant_id, origin_port_id, destination_port_id)
);

CREATE INDEX idx_routes_tenant ON routes(tenant_id, status);

-- ============================================
-- SCHEDULES & AVAILABILITY
-- ============================================

CREATE TABLE schedules (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id),
    route_id BIGINT NOT NULL REFERENCES routes(id),
    vessel_id BIGINT NOT NULL REFERENCES vessels(id),
    departure_date DATE NOT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME NOT NULL,
    status VARCHAR(20) DEFAULT 'scheduled',  -- scheduled, boarding, departed, arrived, cancelled, delayed
    booking_open_until TIMESTAMP,  -- When to stop accepting bookings
    notes TEXT,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_schedules_search ON schedules(tenant_id, departure_date, status);
CREATE INDEX idx_schedules_route_date ON schedules(tenant_id, route_id, departure_date);

CREATE TABLE schedule_accommodations (
    id BIGSERIAL PRIMARY KEY,
    schedule_id BIGINT NOT NULL REFERENCES schedules(id) ON DELETE CASCADE,
    vessel_accommodation_id BIGINT NOT NULL REFERENCES vessel_accommodations(id),
    price DECIMAL(10,2) NOT NULL,
    available_slots INT NOT NULL,  -- Decremented on booking
    total_slots INT NOT NULL,      -- Original capacity
    status VARCHAR(20) DEFAULT 'available',  -- available, limited, sold_out, closed
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    
    UNIQUE(schedule_id, vessel_accommodation_id)
);

CREATE INDEX idx_schedule_accommodations ON schedule_accommodations(schedule_id, status);

CREATE TABLE passenger_slots (
    id BIGSERIAL PRIMARY KEY,
    schedule_accommodation_id BIGINT NOT NULL REFERENCES schedule_accommodations(id),
    passenger_id BIGINT,  -- Filled when booked
    slot_number VARCHAR(20),  -- 'A1', 'A2' (if numbered)
    status VARCHAR(20) DEFAULT 'available',  -- available, reserved, booked, checked_in, blocked
    reserved_session_id VARCHAR(100),
    reserved_until TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_passenger_slots_status ON passenger_slots(schedule_accommodation_id, status);
CREATE INDEX idx_passenger_slots_reserved ON passenger_slots(reserved_session_id, reserved_until);

-- ============================================
-- BOOKINGS & PASSENGERS
-- ============================================

CREATE TABLE bookings (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id),
    booking_reference VARCHAR(20) UNIQUE NOT NULL,  -- 'FT-ABC12345'
    schedule_id BIGINT NOT NULL REFERENCES schedules(id),
    user_id BIGINT REFERENCES users(id),  -- NULL for guest bookings
    
    -- Contact person
    contact_name VARCHAR(255) NOT NULL,
    contact_email VARCHAR(255) NOT NULL,
    contact_phone VARCHAR(50) NOT NULL,
    
    -- Passenger counts
    adult_count INT NOT NULL DEFAULT 0,
    child_count INT NOT NULL DEFAULT 0,
    infant_count INT NOT NULL DEFAULT 0,
    total_passengers INT NOT NULL,
    
    -- Financials
    subtotal DECIMAL(12,2) NOT NULL,
    discount_amount DECIMAL(12,2) DEFAULT 0,
    platform_fee DECIMAL(12,2) DEFAULT 0,
    total_amount DECIMAL(12,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'PHP',
    
    -- Status
    status VARCHAR(20) DEFAULT 'pending',  -- pending, confirmed, cancelled, completed, expired
    payment_status VARCHAR(20) DEFAULT 'pending',  -- pending, paid, refunded, partial_refund
    payment_method VARCHAR(50),
    
    -- Timestamps
    expires_at TIMESTAMP,  -- For unpaid bookings
    booked_at TIMESTAMP,
    confirmed_at TIMESTAMP,
    cancelled_at TIMESTAMP,
    cancellation_reason TEXT,
    
    -- Metadata
    source VARCHAR(50) DEFAULT 'web',  -- web, mobile, agent, api
    ip_address INET,
    user_agent TEXT,
    
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_bookings_reference ON bookings(booking_reference);
CREATE INDEX idx_bookings_tenant_date ON bookings(tenant_id, created_at DESC);
CREATE INDEX idx_bookings_schedule ON bookings(schedule_id, status);
CREATE INDEX idx_bookings_user ON bookings(user_id, status);
CREATE INDEX idx_bookings_contact_email ON bookings(contact_email);

CREATE TABLE passengers (
    id BIGSERIAL PRIMARY KEY,
    booking_id BIGINT NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    passenger_slot_id BIGINT REFERENCES passenger_slots(id),
    
    -- Type & pricing
    type VARCHAR(10) NOT NULL,  -- adult, child, infant
    accommodation_class_id BIGINT NOT NULL REFERENCES accommodation_classes(id),
    fare_amount DECIMAL(10,2) NOT NULL,
    
    -- Personal info
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    gender VARCHAR(10),
    birthdate DATE,
    age_at_travel INT,
    nationality VARCHAR(100),
    
    -- ID verification (required for adults)
    id_type VARCHAR(50),  -- passport, national_id, drivers_license, etc.
    id_number VARCHAR(100),
    id_document_path VARCHAR(500),  -- S3 path
    id_verified_at TIMESTAMP,
    id_verified_by BIGINT REFERENCES users(id),
    
    -- Check-in
    boarding_status VARCHAR(20) DEFAULT 'pending',  -- pending, checked_in, boarded, no_show
    checked_in_at TIMESTAMP,
    checked_in_by BIGINT REFERENCES users(id),
    
    -- Special needs
    special_requests TEXT,
    requires_assistance BOOLEAN DEFAULT false,
    
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_passengers_booking ON passengers(booking_id);
CREATE INDEX idx_passengers_boarding ON passengers(booking_id, boarding_status);

-- ============================================
-- TICKETS
-- ============================================

CREATE TABLE tickets (
    id BIGSERIAL PRIMARY KEY,
    booking_id BIGINT NOT NULL REFERENCES bookings(id),
    passenger_id BIGINT NOT NULL REFERENCES passengers(id),
    ticket_number VARCHAR(20) UNIQUE NOT NULL,  -- 'TKT-XYZ12345'
    qr_code_data TEXT NOT NULL,  -- Encrypted payload
    qr_code_path VARCHAR(500),   -- S3 path to QR image
    status VARCHAR(20) DEFAULT 'valid',  -- valid, used, cancelled, expired
    validated_at TIMESTAMP,
    validated_by BIGINT REFERENCES users(id),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_tickets_booking ON tickets(booking_id);
CREATE INDEX idx_tickets_number ON tickets(ticket_number);

-- ============================================
-- PAYMENTS
-- ============================================

CREATE TABLE payments (
    id BIGSERIAL PRIMARY KEY,
    tenant_id BIGINT NOT NULL REFERENCES tenants(id),
    booking_id BIGINT NOT NULL REFERENCES bookings(id),
    gateway VARCHAR(50) NOT NULL,  -- stripe, paymongo, gcash, etc.
    transaction_id VARCHAR(255),
    reference_number VARCHAR(255),
    amount DECIMAL(12,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'PHP',
    status VARCHAR(20) NOT NULL,  -- pending, completed, failed, refunded
    payment_method VARCHAR(50),  -- card, gcash, grab_pay, bank_transfer
    paid_at TIMESTAMP,
    refunded_at TIMESTAMP,
    refund_amount DECIMAL(12,2),
    metadata JSONB DEFAULT '{}',
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_payments_booking ON payments(booking_id);
CREATE INDEX idx_payments_transaction ON payments(gateway, transaction_id);
```

---

## 8. Accommodation System

### Concept Overview

```
ACCOMMODATION STRUCTURE
══════════════════════════════════════════════════════════════

Tenant: "Island Ferry Co."
│
├── Accommodation Classes (Pricing Groups - reusable templates)
│   ├── VIP Cabin       → ₱2,500 base, [AC, Bed, Meal, WiFi]
│   ├── Business Class  → ₱1,200 base, [AC, Reclining Seat]
│   ├── Economy A       → ₱450 base,   [AC, Standard Seat]
│   ├── Economy B       → ₱350 base,   [Fan, Bench]
│   └── Open Deck       → ₱250 base,   [Open Air]
│
├── Vessel: "MV Island Princess"
│   │
│   ├── Sections (Physical Areas)
│   │   ├── Upper Deck
│   │   ├── Lower Deck - Front
│   │   ├── Lower Deck - Rear
│   │   └── Open Deck
│   │
│   └── Accommodations (Class + Section + Capacity)
│       ├── VIP Cabin @ Upper Deck         → 20 slots, ₱2,500
│       ├── Business @ Upper Deck          → 50 slots, ₱1,200
│       ├── Economy A @ Lower Deck - Front → 100 slots, ₱450
│       ├── Economy B @ Lower Deck - Rear  → 150 slots, ₱350
│       └── Open Deck @ Open Deck          → 200 slots, ₱250
│
└── Schedule: "Dec 15, 2024 08:00 AM"
    │
    └── Schedule Accommodations (Per-trip pricing)
        ├── VIP Cabin      → 20 available, ₱2,800 (peak pricing)
        ├── Business       → 48 available, ₱1,400 (peak pricing)
        ├── Economy A      → 95 available, ₱500
        ├── Economy B      → 150 available, ₱350
        └── Open Deck      → 200 available, ₱250
```

### Manager Configuration Flow

```
1. CREATE ACCOMMODATION CLASSES
   ┌─────────────────────────────────────────────────────────┐
   │  + Add Accommodation Class                              │
   │  ─────────────────────────────────────────────────────  │
   │  Name:        [VIP Cabin                            ]   │
   │  Code:        [VIP                                  ]   │
   │  Base Price:  [₱ 2,500.00                           ]   │
   │  Color:       [█ #8B5CF6                            ]   │
   │  Amenities:   [x] AC  [x] Bed  [x] Meal  [x] WiFi       │
   │  Description: [Private cabin with premium amenities ]   │
   │                                                         │
   │                              [Cancel]  [Save Class]     │
   └─────────────────────────────────────────────────────────┘

2. CONFIGURE VESSEL SECTIONS
   ┌─────────────────────────────────────────────────────────┐
   │  MV Island Princess - Sections                          │
   │  ─────────────────────────────────────────────────────  │
   │  [Drag to reorder]                                      │
   │  ┌─────────────────────────────────────────────────┐   │
   │  │ ≡  Upper Deck              Deck Level: 2        │   │
   │  ├─────────────────────────────────────────────────┤   │
   │  │ ≡  Lower Deck - Front      Deck Level: 1        │   │
   │  ├─────────────────────────────────────────────────┤   │
   │  │ ≡  Lower Deck - Rear       Deck Level: 1        │   │
   │  ├─────────────────────────────────────────────────┤   │
   │  │ ≡  Open Deck               Deck Level: 3        │   │
   │  └─────────────────────────────────────────────────┘   │
   │                                     [+ Add Section]     │
   └─────────────────────────────────────────────────────────┘

3. MAP ACCOMMODATIONS TO VESSEL
   ┌─────────────────────────────────────────────────────────┐
   │  MV Island Princess - Accommodations                    │
   │  ─────────────────────────────────────────────────────  │
   │  Class        │ Section           │ Capacity │ Price    │
   │  ─────────────┼───────────────────┼──────────┼────────  │
   │  VIP Cabin    │ Upper Deck        │    20    │ ₱2,500   │
   │  Business     │ Upper Deck        │    50    │ ₱1,200   │
   │  Economy A    │ Lower Deck-Front  │   100    │ ₱450     │
   │  Economy B    │ Lower Deck-Rear   │   150    │ ₱350     │
   │  Open Deck    │ Open Deck         │   200    │ ₱250     │
   │  ─────────────┴───────────────────┴──────────┴────────  │
   │  Total Capacity: 520 passengers                         │
   │                                                         │
   │                             [+ Add Accommodation]       │
   └─────────────────────────────────────────────────────────┘

4. SET SCHEDULE PRICING
   ┌─────────────────────────────────────────────────────────┐
   │  Schedule: Manila → Batangas | Dec 15, 2024 08:00 AM   │
   │  ─────────────────────────────────────────────────────  │
   │  Class        │ Available │ Default  │ Trip Price      │
   │  ─────────────┼───────────┼──────────┼────────────────  │
   │  VIP Cabin    │    20     │ ₱2,500   │ [₱ 2,800    ]   │
   │  Business     │    50     │ ₱1,200   │ [₱ 1,400    ]   │
   │  Economy A    │   100     │ ₱450     │ [₱ 500      ]   │
   │  Economy B    │   150     │ ₱350     │ [₱ 350      ]   │
   │  Open Deck    │   200     │ ₱250     │ [₱ 250      ]   │
   │                                                         │
   │  [x] Apply 15% peak season markup to all                │
   │                                                         │
   │                          [Cancel]  [Save Pricing]       │
   └─────────────────────────────────────────────────────────┘
```

---

## 9. Booking Flow

### Multi-Passenger Booking Flow

```
┌─────────────────────────────────────────────────────────────┐
│  STEP 1: SEARCH                                             │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  From:        [Manila ▼]                                    │
│  To:          [Batangas ▼]                                  │
│  Date:        [📅 December 15, 2024]                        │
│                                                             │
│  Passengers:  Adults (12+)   [2] [-][+]                     │
│               Children (2-11) [1] [-][+]                    │
│               Infants (0-1)   [0] [-][+]                    │
│                                                             │
│                              [🔍 Search Ferries]            │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  STEP 2: SELECT SCHEDULE                                    │
├─────────────────────────────────────────────────────────────┤
│  Manila → Batangas | December 15, 2024                      │
│                                                             │
│  ┌─────────────────────────────────────────────────────┐   │
│  │ ○ 06:00 AM → 08:30 AM                               │   │
│  │   MV Island Princess | 2h 30m                       │   │
│  │   From ₱250/person                    [5 left] ⚠️   │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ┌─────────────────────────────────────────────────────┐   │
│  │ ● 08:00 AM → 10:30 AM                    ✓ SELECTED │   │
│  │   MV Sea Star | 2h 30m                              │   │
│  │   From ₱250/person                                  │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│                                        [Continue →]         │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  STEP 3: SELECT ACCOMMODATION                               │
├─────────────────────────────────────────────────────────────┤
│  Select accommodation for 3 passengers                      │
│                                                             │
│  ┌─── VIP Cabin ──────────────────────── ₱2,800/pax ───┐   │
│  │ 🛏️ AC, Private Cabin, Meal, WiFi                    │   │
│  │ Upper Deck | 18 slots left                          │   │
│  │                                         [Select]    │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ┌─── Business Class ─────────────────── ₱1,400/pax ───┐   │
│  │ 💺 AC, Reclining Seat                               │   │
│  │ Upper Deck | 45 slots left              ● SELECTED  │   │
│  │                                         Qty: [3 ▼]  │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ┌─── Economy A ──────────────────────── ₱500/pax ─────┐   │
│  │ 💺 AC, Standard Seat                                │   │
│  │ Lower Deck - Front | 92 slots left                  │   │
│  │                                         [Select]    │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  Summary: 3 × Business Class = ₱4,200                       │
│                                        [Continue →]         │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  STEP 4: PASSENGER DETAILS                                  │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  PASSENGER 1 (Adult) ─────────────────────────────────────  │
│  First Name:    [Juan                    ]                  │
│  Last Name:     [Dela Cruz               ]                  │
│  Birthdate:     [📅 March 15, 1985       ]                  │
│  Nationality:   [Filipino ▼              ]                  │
│  Gender:        [○ Male  ○ Female        ]                  │
│                                                             │
│  ID Type:       [National ID ▼           ]  ⚠️ Required    │
│  ID Number:     [1234-5678-9012          ]                  │
│  Upload ID:     [📎 Upload Image]  ✓ national_id.jpg       │
│                                                             │
│  ─────────────────────────────────────────────────────────  │
│  PASSENGER 2 (Adult) ─────────────────────────────────────  │
│  First Name:    [Maria                   ]                  │
│  Last Name:     [Santos                  ]                  │
│  ...                                                        │
│  Upload ID:     [📎 Upload Image]  ⚠️ Required             │
│                                                             │
│  ─────────────────────────────────────────────────────────  │
│  PASSENGER 3 (Child - 8 years old) ───────────────────────  │
│  First Name:    [Pedro Jr.               ]                  │
│  Last Name:     [Dela Cruz               ]                  │
│  Birthdate:     [📅 June 20, 2016        ]                  │
│  │ ℹ️ ID not required for children                         │
│                                                             │
│                                        [Continue →]         │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  STEP 5: CONTACT & REVIEW                                   │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  CONTACT DETAILS (for booking confirmation)                 │
│  ─────────────────────────────────────────────────────────  │
│  Name:          [Juan Dela Cruz          ]                  │
│  Email:         [juan@email.com          ] ← QR ticket sent │
│  Phone:         [+63 917 123 4567        ] ← SMS ref sent   │
│                                                             │
│  BOOKING SUMMARY                                            │
│  ─────────────────────────────────────────────────────────  │
│  Route:         Manila → Batangas                           │
│  Date:          December 15, 2024                           │
│  Departure:     08:00 AM                                    │
│  Vessel:        MV Sea Star                                 │
│                                                             │
│  Passengers:                                                │
│  ├── Juan Dela Cruz (Adult) - Business     ₱1,400          │
│  ├── Maria Santos (Adult) - Business       ₱1,400          │
│  └── Pedro Jr. Dela Cruz (Child) - Business ₱1,400         │
│                                            ──────────       │
│                               Subtotal:     ₱4,200          │
│                               Platform Fee:    ₱46          │
│                               ══════════════════════        │
│                               TOTAL:        ₱4,246          │
│                                                             │
│  [x] I agree to the Terms & Conditions                      │
│                                                             │
│                                    [← Back] [Pay Now →]     │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  STEP 6: PAYMENT                                            │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Total Amount: ₱4,246                                       │
│                                                             │
│  Select Payment Method:                                     │
│  ┌─────────────────────────────────────────────────────┐   │
│  │ ○ 💳 Credit/Debit Card                              │   │
│  │ ● 📱 GCash                                          │   │
│  │ ○ 🏦 Bank Transfer                                  │   │
│  │ ○ 🏪 Over-the-Counter (7-Eleven, etc.)              │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ⏱️ Complete payment within 15:00 minutes                  │
│                                                             │
│                              [Proceed to Payment →]         │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  STEP 7: CONFIRMATION                                       │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│                    ✓ BOOKING CONFIRMED!                     │
│                                                             │
│  Booking Reference: FT-ABC12345                             │
│                                                             │
│  ┌─────────────────────────────────────────────────────┐   │
│  │               [QR CODE IMAGE]                       │   │
│  │                                                     │   │
│  │  Show this QR code at check-in                      │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  📧 Confirmation email sent to: juan@email.com              │
│  📱 SMS sent to: +63 917 123 4567                           │
│                                                             │
│  ─────────────────────────────────────────────────────────  │
│  Trip Details:                                              │
│  Manila → Batangas | Dec 15, 2024 | 08:00 AM               │
│  MV Sea Star | Business Class                               │
│                                                             │
│  Passengers:                                                │
│  1. Juan Dela Cruz (Adult)                                  │
│  2. Maria Santos (Adult)                                    │
│  3. Pedro Jr. Dela Cruz (Child)                             │
│                                                             │
│  [📥 Download Tickets]  [📧 Resend Email]  [🏠 Home]        │
└─────────────────────────────────────────────────────────────┘
```

### ID Requirements Logic

```typescript
// Quasar component logic
const isIdRequired = computed(() => {
  return (passenger: Passenger) => {
    const age = calculateAge(passenger.birthdate);
    return passenger.type === 'adult' || age >= 12;
  };
});

const passengerTypes = {
  adult: { minAge: 12, label: 'Adult', idRequired: true },
  child: { minAge: 2, maxAge: 11, label: 'Child', idRequired: false },
  infant: { minAge: 0, maxAge: 1, label: 'Infant', idRequired: false },
};
```

---

## 10. Ticketing & Check-in

### Ticket Delivery Channels

| Channel | Content | Recipient |
|---------|---------|-----------|
| **Email** | PDF with all tickets, individual QR per passenger | `contact_email` |
| **SMS** | Booking reference, trip summary | `contact_phone` |
| **PWA** | Digital tickets, offline access | Logged-in users |

### Email Template Structure

```
Subject: Your Ferry Booking Confirmation - FT-ABC12345

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
           BOOKING CONFIRMED ✓
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Reference: FT-ABC12345

TRIP DETAILS
────────────────────────────────────
Route:      Manila → Batangas
Date:       December 15, 2024
Departure:  08:00 AM
Arrival:    10:30 AM
Vessel:     MV Sea Star
Class:      Business

PASSENGERS
────────────────────────────────────
1. Juan Dela Cruz (Adult)
2. Maria Santos (Adult)
3. Pedro Jr. Dela Cruz (Child)

IMPORTANT REMINDERS
────────────────────────────────────
• Arrive at least 1 hour before departure
• Bring valid ID matching booking details
• Show QR code or reference number at check-in

[View Booking Online]

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Attachment: tickets-FT-ABC12345.pdf
```

### SMS Template

```
[FerryTickets] Booking Confirmed!
Ref: FT-ABC12345
Manila→Batangas
Dec 15, 2024 08:00AM
3 passengers
Show this ref# at check-in.
```

### QR Code Payload

```php
class TicketQrService
{
    public function generate(Ticket $ticket): string
    {
        $payload = [
            'v' => 1,  // Version
            't' => $ticket->ticket_number,
            'b' => $ticket->booking->booking_reference,
            'p' => $ticket->passenger_id,
            's' => $ticket->booking->schedule_id,
            'x' => $ticket->booking->schedule->departure_at->timestamp,
            'h' => $this->generateHash($ticket),
        ];
        
        $encrypted = Crypt::encryptString(json_encode($payload));
        
        // Generate QR image
        $qrCode = QrCode::size(300)
            ->format('png')
            ->generate($encrypted);
            
        // Store to S3
        $path = "tickets/{$ticket->booking->tenant_id}/{$ticket->ticket_number}.png";
        Storage::disk('s3')->put($path, $qrCode);
        
        return $path;
    }
    
    public function verify(string $qrData): ?VerificationResult
    {
        try {
            $decrypted = Crypt::decryptString($qrData);
            $payload = json_decode($decrypted, true);
            
            // Validate hash
            $ticket = Ticket::where('ticket_number', $payload['t'])->first();
            
            if (!$ticket || !$this->validateHash($ticket, $payload['h'])) {
                return null;
            }
            
            // Check expiry
            if ($payload['x'] < now()->timestamp) {
                return new VerificationResult(valid: false, reason: 'expired');
            }
            
            return new VerificationResult(
                valid: true,
                ticket: $ticket,
                booking: $ticket->booking,
                passenger: $ticket->passenger
            );
        } catch (\Exception $e) {
            return null;
        }
    }
}
```

### Agent Check-in Interface (Quasar)

```
┌─────────────────────────────────────────────────────────────┐
│  CHECK-IN                                     [Agent: Maria]│
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ┌─────────────────────────────────────────────────────┐   │
│  │  [📷 Scan QR]     [🔍 FT-              ] [Search]   │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ─────────────────────────────────────────────────────────  │
│                                                             │
│  BOOKING FOUND                                              │
│  ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━  │
│  Reference:  FT-ABC12345                                    │
│  Status:     ● CONFIRMED                                    │
│                                                             │
│  Route:      Manila → Batangas                              │
│  Schedule:   Dec 15, 2024 | 08:00 AM                       │
│  Vessel:     MV Sea Star                                    │
│                                                             │
│  ─────────────────────────────────────────────────────────  │
│                                                             │
│  PASSENGERS                                    [Check All ✓]│
│  ┌─────────────────────────────────────────────────────┐   │
│  │ ☑️ Juan Dela Cruz                                   │   │
│  │    Adult | Business | TKT-XYZ001                    │   │
│  │    ID: National ID - 1234-5678-9012   [👁️ View ID] │   │
│  │    Status: ✓ Checked In @ 07:32 AM                  │   │
│  ├─────────────────────────────────────────────────────┤   │
│  │ ☐ Maria Santos                                      │   │
│  │    Adult | Business | TKT-XYZ002                    │   │
│  │    ID: Passport - P1234567            [👁️ View ID] │   │
│  │    Status: ○ Pending                  [Check In ➜]  │   │
│  ├─────────────────────────────────────────────────────┤   │
│  │ ☐ Pedro Jr. Dela Cruz                               │   │
│  │    Child (8) | Business | TKT-XYZ003                │   │
│  │    ID: Not required                                 │   │
│  │    Status: ○ Pending                  [Check In ➜]  │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ─────────────────────────────────────────────────────────  │
│  [Print Boarding Pass]              Checked: 1/3 passengers │
└─────────────────────────────────────────────────────────────┘
```

### Check-in API

```php
// Lookup endpoint
GET /api/v1/operator/check-in/lookup?q={qr_or_reference}

// Response
{
    "booking": {
        "reference": "FT-ABC12345",
        "status": "confirmed",
        "payment_status": "paid",
        "schedule": {
            "id": 123,
            "route": {
                "origin": "Manila",
                "destination": "Batangas"
            },
            "departure_at": "2024-12-15T08:00:00+08:00",
            "vessel": {
                "name": "MV Sea Star"
            }
        }
    },
    "passengers": [
        {
            "id": 1,
            "ticket_number": "TKT-XYZ001",
            "name": "Juan Dela Cruz",
            "type": "adult",
            "accommodation_class": "Business",
            "boarding_status": "checked_in",
            "checked_in_at": "2024-12-15T07:32:00+08:00",
            "id_type": "national_id",
            "id_number": "1234-5678-9012",
            "id_document_url": "https://signed-url..."
        },
        // ... more passengers
    ],
    "summary": {
        "total": 3,
        "checked_in": 1,
        "pending": 2
    }
}

// Check-in endpoint
POST /api/v1/operator/check-in

{
    "booking_reference": "FT-ABC12345",
    "passenger_ids": [2, 3],
    "id_verified": true
}

// Response
{
    "success": true,
    "checked_in": [
        {
            "passenger_id": 2,
            "ticket_number": "TKT-XYZ002",
            "checked_in_at": "2024-12-15T07:45:00+08:00"
        },
        {
            "passenger_id": 3,
            "ticket_number": "TKT-XYZ003",
            "checked_in_at": "2024-12-15T07:45:00+08:00"
        }
    ],
    "summary": {
        "total": 3,
        "checked_in": 3,
        "pending": 0
    }
}
```

---

## 11. API Structure

### Endpoint Overview

```
/api/v1
│
├── /auth
│   ├── POST   /register              # Passenger registration
│   ├── POST   /login                 # All users login
│   ├── POST   /logout                # Invalidate token
│   ├── POST   /refresh               # Refresh token
│   ├── POST   /forgot-password       # Request reset
│   ├── POST   /reset-password        # Complete reset
│   └── GET    /me                    # Current user profile
│
├── /passenger (public + auth)
│   ├── GET    /ports                 # List ports
│   ├── GET    /routes                # List routes
│   ├── GET    /schedules             # Search schedules
│   ├── GET    /schedules/{id}        # Schedule details + availability
│   ├── POST   /bookings              # Create booking
│   ├── GET    /bookings/{ref}        # Get booking by reference
│   ├── POST   /bookings/{ref}/passengers          # Add passengers
│   ├── POST   /bookings/{ref}/passengers/{id}/id  # Upload ID
│   ├── POST   /bookings/{ref}/pay    # Initialize payment
│   ├── POST   /bookings/{ref}/cancel # Request cancellation
│   ├── GET    /my-bookings           # User's bookings (auth)
│   └── GET    /tickets/{id}/download # Download ticket PDF
│
├── /operator (tenant auth)
│   │
│   ├── /dashboard
│   │   └── GET /                     # Dashboard stats
│   │
│   ├── /accommodation-classes
│   │   ├── GET    /                  # List classes
│   │   ├── POST   /                  # Create class
│   │   ├── GET    /{id}              # Get class
│   │   ├── PUT    /{id}              # Update class
│   │   └── DELETE /{id}              # Delete class
│   │
│   ├── /vessels
│   │   ├── GET    /                  # List vessels
│   │   ├── POST   /                  # Create vessel
│   │   ├── GET    /{id}              # Get vessel
│   │   ├── PUT    /{id}              # Update vessel
│   │   ├── DELETE /{id}              # Delete vessel
│   │   │
│   │   ├── GET    /{id}/sections     # List sections
│   │   ├── POST   /{id}/sections     # Create section
│   │   ├── PUT    /{id}/sections/{sectionId}
│   │   ├── DELETE /{id}/sections/{sectionId}
│   │   │
│   │   ├── GET    /{id}/accommodations
│   │   ├── POST   /{id}/accommodations
│   │   ├── PUT    /{id}/accommodations/{accId}
│   │   └── DELETE /{id}/accommodations/{accId}
│   │
│   ├── /ports
│   │   ├── GET    /
│   │   ├── POST   /
│   │   ├── GET    /{id}
│   │   ├── PUT    /{id}
│   │   └── DELETE /{id}
│   │
│   ├── /routes
│   │   ├── GET    /
│   │   ├── POST   /
│   │   ├── GET    /{id}
│   │   ├── PUT    /{id}
│   │   └── DELETE /{id}
│   │
│   ├── /schedules
│   │   ├── GET    /
│   │   ├── POST   /
│   │   ├── GET    /{id}
│   │   ├── PUT    /{id}
│   │   ├── DELETE /{id}
│   │   ├── PUT    /{id}/pricing      # Update per-trip pricing
│   │   ├── PUT    /{id}/status       # Update status
│   │   └── GET    /{id}/manifest     # Passenger manifest
│   │
│   ├── /bookings
│   │   ├── GET    /                  # List bookings
│   │   ├── GET    /{id}              # Get booking
│   │   ├── PUT    /{id}/cancel       # Cancel booking
│   │   └── POST   /{id}/refund       # Process refund
│   │
│   ├── /check-in
│   │   ├── GET    /lookup            # Lookup by QR/reference
│   │   ├── POST   /                  # Process check-in
│   │   └── GET    /manifest/{scheduleId}
│   │
│   ├── /reports
│   │   ├── GET    /sales             # Sales report
│   │   ├── GET    /bookings          # Booking report
│   │   ├── GET    /passengers        # Passenger report
│   │   ├── GET    /commissions       # Platform fees report
│   │   └── GET    /revenue           # Revenue report
│   │
│   ├── /staff
│   │   ├── GET    /
│   │   ├── POST   /
│   │   ├── PUT    /{id}
│   │   └── DELETE /{id}
│   │
│   └── /settings
│       ├── GET    /
│       └── PUT    /
│
└── /admin (super admin)
    │
    ├── /dashboard
    │   └── GET /                     # Platform stats
    │
    ├── /tenants
    │   ├── GET    /
    │   ├── POST   /
    │   ├── GET    /{id}
    │   ├── PUT    /{id}
    │   ├── PUT    /{id}/status       # Activate/suspend
    │   └── GET    /{id}/stats        # Tenant statistics
    │
    ├── /fee-configs
    │   ├── GET    /                  # List all configs
    │   ├── GET    /default           # Platform default
    │   ├── PUT    /default           # Update default
    │   └── PUT    /{tenantId}        # Tenant-specific config
    │
    ├── /commissions
    │   ├── GET    /                  # All commissions
    │   ├── GET    /summary           # Summary by tenant
    │   └── PUT    /{id}/collect      # Mark as collected
    │
    ├── /reports
    │   ├── GET    /platform-revenue
    │   ├── GET    /tenant-performance
    │   └── GET    /bookings-overview
    │
    └── /settings
        ├── GET    /
        └── PUT    /
```

---

## 12. Frontend Structure (Quasar)

### Project Structure

```
frontend/
├── public/
│   ├── icons/                    # PWA icons
│   └── favicon.ico
│
├── src/
│   ├── assets/
│   │   ├── images/
│   │   └── styles/
│   │       └── quasar-variables.scss
│   │
│   ├── boot/                     # Quasar boot files
│   │   ├── axios.ts              # API client setup
│   │   ├── auth.ts               # Auth initialization
│   │   └── i18n.ts               # Internationalization
│   │
│   ├── components/               # Shared components
│   │   ├── common/
│   │   │   ├── AppHeader.vue
│   │   │   ├── AppFooter.vue
│   │   │   ├── LoadingSpinner.vue
│   │   │   └── ConfirmDialog.vue
│   │   ├── booking/
│   │   │   ├── ScheduleCard.vue
│   │   │   ├── AccommodationSelector.vue
│   │   │   ├── PassengerForm.vue
│   │   │   ├── IdUploader.vue
│   │   │   └── BookingSummary.vue
│   │   └── check-in/
│   │       ├── QrScanner.vue
│   │       ├── PassengerList.vue
│   │       └── IdViewer.vue
│   │
│   ├── composables/              # Vue 3 composables
│   │   ├── useAuth.ts
│   │   ├── useBooking.ts
│   │   ├── useTenant.ts
│   │   └── useNotify.ts
│   │
│   ├── layouts/
│   │   ├── MainLayout.vue        # Passenger layout
│   │   ├── OperatorLayout.vue    # Operator dashboard layout
│   │   ├── AdminLayout.vue       # Super admin layout
│   │   └── BlankLayout.vue       # Auth pages
│   │
│   ├── pages/
│   │   ├── passenger/            # Public booking pages
│   │   │   ├── HomePage.vue
│   │   │   ├── SearchPage.vue
│   │   │   ├── SchedulesPage.vue
│   │   │   ├── booking/
│   │   │   │   ├── AccommodationPage.vue
│   │   │   │   ├── PassengersPage.vue
│   │   │   │   ├── ReviewPage.vue
│   │   │   │   ├── PaymentPage.vue
│   │   │   │   └── ConfirmationPage.vue
│   │   │   ├── MyBookingsPage.vue
│   │   │   ├── BookingDetailsPage.vue
│   │   │   └── auth/
│   │   │       ├── LoginPage.vue
│   │   │       └── RegisterPage.vue
│   │   │
│   │   ├── operator/             # Operator dashboard
│   │   │   ├── DashboardPage.vue
│   │   │   ├── vessels/
│   │   │   │   ├── VesselListPage.vue
│   │   │   │   ├── VesselFormPage.vue
│   │   │   │   └── VesselSectionsPage.vue
│   │   │   ├── accommodations/
│   │   │   │   ├── ClassListPage.vue
│   │   │   │   └── ClassFormPage.vue
│   │   │   ├── ports/
│   │   │   ├── routes/
│   │   │   ├── schedules/
│   │   │   │   ├── ScheduleListPage.vue
│   │   │   │   ├── ScheduleFormPage.vue
│   │   │   │   ├── SchedulePricingPage.vue
│   │   │   │   └── ScheduleManifestPage.vue
│   │   │   ├── bookings/
│   │   │   │   ├── BookingListPage.vue
│   │   │   │   └── BookingDetailsPage.vue
│   │   │   ├── check-in/
│   │   │   │   └── CheckInPage.vue
│   │   │   ├── reports/
│   │   │   ├── staff/
│   │   │   └── settings/
│   │   │
│   │   └── admin/                # Super admin
│   │       ├── DashboardPage.vue
│   │       ├── tenants/
│   │       │   ├── TenantListPage.vue
│   │       │   ├── TenantFormPage.vue
│   │       │   └── TenantDetailsPage.vue
│   │       ├── fees/
│   │       │   └── FeeConfigPage.vue
│   │       ├── commissions/
│   │       │   └── CommissionListPage.vue
│   │       ├── reports/
│   │       └── settings/
│   │
│   ├── router/
│   │   ├── index.ts
│   │   ├── passenger-routes.ts
│   │   ├── operator-routes.ts
│   │   └── admin-routes.ts
│   │
│   ├── stores/                   # Pinia stores
│   │   ├── auth.ts
│   │   ├── tenant.ts
│   │   ├── booking.ts
│   │   ├── schedule.ts
│   │   └── notification.ts
│   │
│   ├── services/                 # API services
│   │   ├── api.ts                # Base axios instance
│   │   ├── auth.service.ts
│   │   ├── booking.service.ts
│   │   ├── schedule.service.ts
│   │   ├── vessel.service.ts
│   │   └── check-in.service.ts
│   │
│   ├── types/                    # TypeScript types
│   │   ├── models.ts
│   │   ├── api.ts
│   │   └── forms.ts
│   │
│   └── utils/
│       ├── validators.ts
│       ├── formatters.ts
│       └── helpers.ts
│
├── src-pwa/                      # PWA specific files
│   ├── register-service-worker.ts
│   └── custom-service-worker.ts
│
├── quasar.config.js              # Quasar configuration
├── tsconfig.json
├── package.json
└── .env.example
```

### Quasar Configuration

```javascript
// quasar.config.js
module.exports = function (ctx) {
  return {
    boot: ['axios', 'auth', 'i18n'],
    
    css: ['app.scss'],
    
    extras: [
      'roboto-font',
      'material-icons',
      'mdi-v7',
    ],
    
    build: {
      target: { browser: ['es2019', 'edge88', 'firefox78', 'chrome87', 'safari13.1'] },
      vueRouterMode: 'history',
      
      env: {
        API_URL: ctx.dev 
          ? 'http://localhost:8000/api/v1' 
          : 'https://api.ferrytickets.com/api/v1',
      },
    },
    
    devServer: {
      port: 3000,
      open: true,
    },
    
    framework: {
      config: {
        brand: {
          primary: '#1976d2',
          secondary: '#26A69A',
          accent: '#9C27B0',
          dark: '#1d1d1d',
          positive: '#21BA45',
          negative: '#C10015',
          info: '#31CCEC',
          warning: '#F2C037',
        },
        notify: { position: 'top-right' },
        loading: { delay: 400 },
      },
      
      components: [
        'QLayout', 'QHeader', 'QDrawer', 'QPageContainer', 'QPage',
        'QToolbar', 'QToolbarTitle', 'QBtn', 'QIcon', 'QList', 'QItem',
        'QItemSection', 'QItemLabel', 'QCard', 'QCardSection', 'QCardActions',
        'QInput', 'QSelect', 'QCheckbox', 'QRadio', 'QToggle',
        'QTable', 'QTh', 'QTr', 'QTd', 'QStepper', 'QStep', 'QStepperNavigation',
        'QDate', 'QTime', 'QUploader', 'QDialog', 'QSpinner',
        'QBadge', 'QChip', 'QAvatar', 'QSeparator', 'QSpace',
        'QTabs', 'QTab', 'QTabPanels', 'QTabPanel',
        'QExpansionItem', 'QSlideTransition',
      ],
      
      directives: ['Ripple', 'ClosePopup'],
      
      plugins: ['Notify', 'Dialog', 'Loading', 'LocalStorage', 'SessionStorage'],
    },
    
    // PWA configuration
    pwa: {
      workboxMode: 'GenerateSW',
      
      manifest: {
        name: 'Ferry Fast',
        short_name: 'FerryFast',
        description: 'Book ferry tickets online',
        display: 'standalone',
        orientation: 'portrait',
        background_color: '#ffffff',
        theme_color: '#1976d2',
        icons: [
          { src: 'icons/icon-128x128.png', sizes: '128x128', type: 'image/png' },
          { src: 'icons/icon-192x192.png', sizes: '192x192', type: 'image/png' },
          { src: 'icons/icon-256x256.png', sizes: '256x256', type: 'image/png' },
          { src: 'icons/icon-384x384.png', sizes: '384x384', type: 'image/png' },
          { src: 'icons/icon-512x512.png', sizes: '512x512', type: 'image/png' },
        ],
      },
      
      workboxOptions: {
        skipWaiting: true,
        clientsClaim: true,
        runtimeCaching: [
          {
            urlPattern: /^https:\/\/api\.ferrytickets\.com\/api\/v1\/(ports|routes)/,
            handler: 'StaleWhileRevalidate',
            options: {
              cacheName: 'api-cache',
              expiration: { maxAgeSeconds: 3600 },
            },
          },
        ],
      },
    },
  };
};
```

---

## 13. Performance & Scaling

### Database Optimization

```sql
-- Essential indexes for high-traffic queries
CREATE INDEX idx_schedules_search 
    ON schedules(tenant_id, departure_date, status);

CREATE INDEX idx_schedules_route 
    ON schedules(tenant_id, route_id, departure_date);

CREATE INDEX idx_bookings_reference 
    ON bookings(booking_reference);

CREATE INDEX idx_bookings_tenant_date 
    ON bookings(tenant_id, created_at DESC);

CREATE INDEX idx_schedule_accommodations_avail 
    ON schedule_accommodations(schedule_id, status, available_slots);

CREATE INDEX idx_passengers_booking 
    ON passengers(booking_id, boarding_status);
```

### Caching Strategy

| Data Type | Cache Store | TTL | Invalidation |
|-----------|-------------|-----|--------------|
| Ports & Routes | Redis | 1 hour | On update |
| Vessel details | Redis | 1 hour | On update |
| Schedule list | Redis | 5 min | On booking |
| Seat availability | Redis | 30 sec | Real-time |
| User sessions | Redis | 24 hours | On logout |
| Rate limits | Redis | Per window | Auto-expire |

### Queue Configuration (Horizon)

```php
// config/horizon.php
'environments' => [
    'production' => [
        'supervisor-high' => [
            'connection' => 'redis',
            'queue' => ['high'],
            'balance' => 'auto',
            'processes' => 10,
            'tries' => 3,
            'timeout' => 60,
        ],
        'supervisor-default' => [
            'connection' => 'redis',
            'queue' => ['default'],
            'balance' => 'auto',
            'processes' => 5,
            'tries' => 3,
            'timeout' => 120,
        ],
        'supervisor-low' => [
            'connection' => 'redis',
            'queue' => ['low'],
            'balance' => 'auto',
            'processes' => 2,
            'tries' => 3,
            'timeout' => 300,
        ],
    ],
],
```

### Job Priority Assignment

```php
// High priority (immediate)
BookingConfirmedJob::dispatch($booking)->onQueue('high');
PaymentProcessedJob::dispatch($payment)->onQueue('high');
SendBookingConfirmationEmail::dispatch($booking)->onQueue('high');
SendBookingSms::dispatch($booking)->onQueue('high');

// Default priority
GenerateTicketPdf::dispatch($ticket)->onQueue('default');
NotifyOperatorNewBooking::dispatch($booking)->onQueue('default');
UpdateSeatAvailability::dispatch($schedule)->onQueue('default');

// Low priority (batch)
GenerateDailyReport::dispatch($tenant)->onQueue('low');
CleanupExpiredReservations::dispatch()->onQueue('low');
SendMarketingEmail::dispatch($campaign)->onQueue('low');
```

### Real-time Seat Reservation (Redis)

```php
class SeatReservationService
{
    private const RESERVATION_TTL = 600; // 10 minutes
    
    public function reserveSlots(
        int $scheduleAccommodationId, 
        int $quantity, 
        string $sessionId
    ): ReservationResult {
        $lockKey = "seat_lock:{$scheduleAccommodationId}";
        
        return Redis::transaction(function ($redis) use (
            $scheduleAccommodationId, $quantity, $sessionId, $lockKey
        ) {
            // Check availability
            $available = ScheduleAccommodation::find($scheduleAccommodationId)
                ->available_slots;
            
            if ($available < $quantity) {
                return new ReservationResult(
                    success: false,
                    reason: 'insufficient_slots'
                );
            }
            
            // Reserve in database
            ScheduleAccommodation::where('id', $scheduleAccommodationId)
                ->decrement('available_slots', $quantity);
            
            // Create slot reservations
            $slots = PassengerSlot::where('schedule_accommodation_id', $scheduleAccommodationId)
                ->where('status', 'available')
                ->limit($quantity)
                ->get();
            
            foreach ($slots as $slot) {
                $slot->update([
                    'status' => 'reserved',
                    'reserved_session_id' => $sessionId,
                    'reserved_until' => now()->addSeconds(self::RESERVATION_TTL),
                ]);
            }
            
            // Set Redis expiry for auto-release
            $redis->setex(
                "reservation:{$sessionId}",
                self::RESERVATION_TTL,
                json_encode(['accommodation_id' => $scheduleAccommodationId, 'slots' => $slots->pluck('id')])
            );
            
            return new ReservationResult(
                success: true,
                slots: $slots,
                expiresAt: now()->addSeconds(self::RESERVATION_TTL)
            );
        });
    }
    
    public function releaseExpiredReservations(): void
    {
        PassengerSlot::where('status', 'reserved')
            ->where('reserved_until', '<', now())
            ->chunkById(100, function ($slots) {
                foreach ($slots as $slot) {
                    $slot->update([
                        'status' => 'available',
                        'reserved_session_id' => null,
                        'reserved_until' => null,
                    ]);
                    
                    // Restore availability count
                    ScheduleAccommodation::where('id', $slot->schedule_accommodation_id)
                        ->increment('available_slots');
                }
            });
    }
}
```

---

## 14. Development Phases

### Phase 1: Foundation (Weeks 1-4)

| Week | Tasks |
|------|-------|
| **1** | Project setup (Laravel 11 + Quasar), Docker config, CI/CD |
| **2** | Database migrations, multi-tenancy middleware, tenant resolution |
| **3** | Authentication (Sanctum), user roles, permissions system |
| **4** | Super admin: tenant CRUD, basic settings |

**Deliverables:**
- [ ] Laravel API project with multi-tenancy
- [ ] Quasar PWA project structure
- [ ] Docker development environment
- [ ] Authentication system (all user types)
- [ ] Super admin tenant management

---

### Phase 2: Core Entities (Weeks 5-8)

| Week | Tasks |
|------|-------|
| **5** | Accommodation classes CRUD, vessel management |
| **6** | Vessel sections, vessel-accommodation mapping |
| **7** | Ports & routes management |
| **8** | Schedule management, per-trip pricing |

**Deliverables:**
- [ ] Operator dashboard layout
- [ ] Vessel management with sections
- [ ] Flexible accommodation system
- [ ] Route & schedule management
- [ ] Dynamic pricing per schedule

---

### Phase 3: Booking System (Weeks 9-13)

| Week | Tasks |
|------|-------|
| **9** | Passenger portal: search, schedule listing |
| **10** | Accommodation selection, seat reservation (Redis) |
| **11** | Multi-passenger forms, ID upload (S3) |
| **12** | Booking creation, order summary |
| **13** | Commission calculation, booking confirmation |

**Deliverables:**
- [ ] Passenger booking flow (7 steps)
- [ ] Real-time seat reservation
- [ ] Multi-passenger support
- [ ] ID document upload & storage
- [ ] Commission tracking

---

### Phase 4: Payments & Ticketing (Weeks 14-17)

| Week | Tasks |
|------|-------|
| **14** | Payment gateway integration (PayMongo/Stripe) |
| **15** | Payment processing, webhooks |
| **16** | Ticket generation (PDF + QR), email delivery |
| **17** | SMS notifications, ticket download |

**Deliverables:**
- [ ] Payment processing (multiple gateways)
- [ ] Automated ticket generation
- [ ] Email with PDF attachment
- [ ] SMS booking confirmation
- [ ] Digital ticket in PWA

---

### Phase 5: Check-in & Operations (Weeks 18-20)

| Week | Tasks |
|------|-------|
| **18** | Agent check-in interface, QR scanner |
| **19** | Booking lookup, passenger check-in |
| **20** | Manifest generation, boarding management |

**Deliverables:**
- [ ] QR code scanning (camera)
- [ ] Reference number lookup
- [ ] ID verification workflow
- [ ] Passenger manifest (PDF/Excel)
- [ ] Real-time boarding status

---

### Phase 6: PWA & Optimization (Weeks 21-23)

| Week | Tasks |
|------|-------|
| **21** | Service worker, offline mode |
| **22** | Push notifications, app installation |
| **23** | Performance optimization, load testing |

**Deliverables:**
- [ ] Installable PWA
- [ ] Offline booking viewing
- [ ] Push notification support
- [ ] Optimized API responses
- [ ] Redis caching implementation

---

### Phase 7: Reports & Advanced (Weeks 24-26)

| Week | Tasks |
|------|-------|
| **24** | Operator reports (sales, bookings, passengers) |
| **25** | Super admin reports, commission management |
| **26** | Final testing, documentation, deployment |

**Deliverables:**
- [ ] Comprehensive reporting
- [ ] Commission collection workflow
- [ ] Platform analytics
- [ ] User documentation
- [ ] Production deployment

---

### Timeline Summary

```
TOTAL DURATION: 26 WEEKS (6.5 MONTHS)

Phase 1: Foundation .............. Weeks 1-4   (1 month)
Phase 2: Core Entities ........... Weeks 5-8   (1 month)
Phase 3: Booking System .......... Weeks 9-13  (1.25 months)
Phase 4: Payments & Ticketing .... Weeks 14-17 (1 month)
Phase 5: Check-in & Operations ... Weeks 18-20 (0.75 months)
Phase 6: PWA & Optimization ...... Weeks 21-23 (0.75 months)
Phase 7: Reports & Advanced ...... Weeks 24-26 (0.75 months)
```

---

## 15. Deployment Architecture

### Production Infrastructure

```
┌─────────────────────────────────────────────────────────────────┐
│                         CloudFlare                              │
│                    (CDN, DDoS, SSL, WAF)                       │
├────────────────────────────┬────────────────────────────────────┤
│                            │                                    │
│    Static Assets (PWA)     │         API Requests               │
│    *.ferrytickets.com      │         api.ferrytickets.com       │
│            │               │                │                   │
│            ▼               │                ▼                   │
│    ┌───────────────┐       │       ┌───────────────┐           │
│    │  S3 / MinIO   │       │       │ Load Balancer │           │
│    │  (Frontend)   │       │       │    (Nginx)    │           │
│    └───────────────┘       │       └───────┬───────┘           │
│                            │               │                    │
│                            │    ┌──────────┼──────────┐        │
│                            │    ▼          ▼          ▼        │
│                            │ ┌─────┐   ┌─────┐   ┌─────┐       │
│                            │ │ API │   │ API │   │ API │       │
│                            │ │  1  │   │  2  │   │  3  │       │
│                            │ └──┬──┘   └──┬──┘   └──┬──┘       │
│                            │    │         │         │          │
├────────────────────────────┴────┴─────────┴─────────┴──────────┤
│                                                                 │
│  ┌─────────────────┐    ┌─────────────────┐                    │
│  │  Redis Cluster  │    │   PostgreSQL    │                    │
│  │  (ElastiCache)  │    │     (RDS)       │                    │
│  │                 │    │                 │                    │
│  │ • Cache         │    │ • Primary       │                    │
│  │ • Sessions      │    │ • Read Replica  │                    │
│  │ • Queues        │    │ • Read Replica  │                    │
│  │ • Rate Limits   │    │                 │                    │
│  └─────────────────┘    └─────────────────┘                    │
│                                                                 │
│  ┌─────────────────┐    ┌─────────────────┐                    │
│  │ Queue Workers   │    │   S3 Storage    │                    │
│  │ (Horizon)       │    │   (Documents)   │                    │
│  │                 │    │                 │                    │
│  │ • High (×5)     │    │ • ID uploads    │                    │
│  │ • Default (×3)  │    │ • Tickets       │                    │
│  │ • Low (×2)      │    │ • QR codes      │                    │
│  └─────────────────┘    └─────────────────┘                    │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

### Docker Compose (Production)

```yaml
version: '3.8'

services:
  # API containers (scale horizontally)
  api:
    image: ferry-api:${VERSION}
    deploy:
      replicas: 3
      resources:
        limits:
          cpus: '1'
          memory: 1G
    environment:
      - APP_ENV=production
      - DB_CONNECTION=pgsql
      - DB_HOST=postgres-primary
      - DB_READ_HOST=postgres-replica
      - CACHE_DRIVER=redis
      - QUEUE_CONNECTION=redis
      - SESSION_DRIVER=redis
    depends_on:
      - redis
      - postgres-primary
    networks:
      - ferry-network

  # Queue workers
  queue-high:
    image: ferry-api:${VERSION}
    command: php artisan horizon
    deploy:
      replicas: 1
    environment:
      - HORIZON_ENVIRONMENT=production
    depends_on:
      - redis
      - postgres-primary
    networks:
      - ferry-network

  # Scheduler
  scheduler:
    image: ferry-api:${VERSION}
    command: php artisan schedule:work
    deploy:
      replicas: 1
    depends_on:
      - redis
      - postgres-primary
    networks:
      - ferry-network

  # Nginx load balancer
  nginx:
    image: nginx:alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./nginx/nginx.conf:/etc/nginx/nginx.conf
      - ./nginx/ssl:/etc/nginx/ssl
    depends_on:
      - api
    networks:
      - ferry-network

  # Redis
  redis:
    image: redis:7-alpine
    command: redis-server --appendonly yes
    volumes:
      - redis-data:/data
    networks:
      - ferry-network

  # PostgreSQL Primary
  postgres-primary:
    image: postgres:15
    environment:
      - POSTGRES_DB=ferry
      - POSTGRES_USER=${DB_USER}
      - POSTGRES_PASSWORD=${DB_PASSWORD}
    volumes:
      - postgres-data:/var/lib/postgresql/data
    networks:
      - ferry-network

volumes:
  redis-data:
  postgres-data:

networks:
  ferry-network:
    driver: bridge
```

### Environment Variables

```bash
# .env.production

# Application
APP_NAME="Ferry Fast"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.ferryfast.net

# Database
DB_CONNECTION=pgsql
DB_HOST=postgres-primary
DB_PORT=5432
DB_DATABASE=ferry
DB_USERNAME=ferry_user
DB_PASSWORD=secure_password
DB_READ_HOST=postgres-replica

# Redis
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_PASSWORD=null

# Cache & Queue
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

# Storage
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=ap-southeast-1
AWS_BUCKET=ferry-tickets-storage
AWS_URL=https://cdn.ferryfast.net

# Mail
MAIL_MAILER=ses
MAIL_FROM_ADDRESS=tickets@ferryfast.net
MAIL_FROM_NAME="Ferry Fast"

# SMS
SMS_DRIVER=semaphore
SEMAPHORE_API_KEY=

# Payment
PAYMONGO_SECRET_KEY=
PAYMONGO_PUBLIC_KEY=

# Platform
PLATFORM_DEFAULT_FEE_TYPE=hybrid
PLATFORM_DEFAULT_PERCENTAGE=3.00
PLATFORM_DEFAULT_FIXED_FEE=10.00
```

---

## Appendix: Quick Reference

### Key Commands

```bash
# Backend (Laravel)
cd backend
composer install
php artisan migrate
php artisan db:seed
php artisan serve

# Frontend (Quasar)
cd frontend
npm install
npx quasar dev          # Development
npx quasar build -m pwa # Build PWA

# Docker
docker-compose up -d
docker-compose logs -f api
docker-compose exec api php artisan migrate
```

### Important URLs

| Environment | URL |
|-------------|-----|
| Passenger Portal | `{tenant}.ferrytickets.com` |
| Operator Dashboard | `{tenant}.ferrytickets.com/manage` |
| Super Admin | `admin.ferrytickets.com` |
| API | `api.ferrytickets.com/api/v1` |
| Horizon (Queues) | `api.ferrytickets.com/horizon` |

---

*Document Version: 1.0*  
*Last Updated: December 2024*
