<?php

namespace Database\Seeders;

use App\Models\Operator;
use App\Models\User;
use App\Models\AccommodationClass;
use App\Models\Vessel;
use App\Models\VesselSection;
use App\Models\VesselAccommodation;
use App\Models\Port;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\ScheduleAccommodation;
use App\Models\Booking;
use App\Models\Passenger;
use App\Models\Ticket;
use App\Models\OperatorFeeConfig;
use App\Enums\UserRole;
use App\Enums\PassengerType;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\BoardingStatus;
use App\Enums\FeeType;
use App\Enums\IdType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating demo operator...');
        $operator = $this->createOperator();

        $this->command->info('Creating users...');
        $this->createUsers($operator);

        $this->command->info('Creating accommodation classes...');
        $accommodationClasses = $this->createAccommodationClasses($operator);

        $this->command->info('Creating ports...');
        $ports = $this->createPorts($operator);

        $this->command->info('Creating vessels...');
        $vessels = $this->createVessels($operator, $accommodationClasses);

        $this->command->info('Creating routes...');
        $routes = $this->createRoutes($operator, $ports);

        $this->command->info('Creating schedules...');
        $schedules = $this->createSchedules($operator, $routes, $vessels);

        $this->command->info('Creating sample bookings...');
        $this->createBookings($operator, $schedules);

        $this->command->info('Demo data seeded successfully!');
    }

    private function createOperator(): Operator
    {
        return Operator::updateOrCreate(
            ['slug' => 'ocean'],
            [
                'uuid' => Str::uuid(),
                'name' => 'Ocean Ferries Inc.',
                'domain' => 'ocean.ferryfast.net',
                'email' => 'info@oceanferries.com',
                'phone' => '+63 2 8888 1234',
                'status' => 'active',
                'settings' => [
                    'timezone' => 'Asia/Manila',
                    'currency' => 'PHP',
                    'booking_terms' => 'Standard terms and conditions apply.',
                ],
            ]
        );
    }

    private function createUsers(Operator $operator): void
    {
        // Operator Owner
        User::updateOrCreate(
            ['email' => 'owner@oceanferries.com'],
            [
                'operator_id' => $operator->id,
                'name' => 'Juan Dela Cruz',
                'password' => Hash::make('password'),
                'phone' => '+63 917 123 4567',
                'role' => UserRole::OWNER,
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );

        // Operator Manager
        User::updateOrCreate(
            ['email' => 'manager@oceanferries.com'],
            [
                'operator_id' => $operator->id,
                'name' => 'Maria Santos',
                'password' => Hash::make('password'),
                'phone' => '+63 918 234 5678',
                'role' => UserRole::MANAGER,
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );

        // Ticket Agent
        User::updateOrCreate(
            ['email' => 'agent@oceanferries.com'],
            [
                'operator_id' => $operator->id,
                'name' => 'Pedro Reyes',
                'password' => Hash::make('password'),
                'phone' => '+63 919 345 6789',
                'role' => UserRole::AGENT,
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );

        // Sample Passenger Users
        User::updateOrCreate(
            ['email' => 'passenger@example.com'],
            [
                'operator_id' => null,
                'name' => 'Test Passenger',
                'password' => Hash::make('password'),
                'phone' => '+63 920 456 7890',
                'role' => UserRole::PASSENGER,
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );

        // Fee configuration for operator
        OperatorFeeConfig::updateOrCreate(
            ['operator_id' => $operator->id],
            [
                'fee_type' => FeeType::HYBRID,
                'percentage_rate' => 2.5,
                'fixed_fee' => 20.00,
                'currency' => 'PHP',
                'effective_from' => now(),
            ]
        );
    }

    private function createAccommodationClasses(Operator $operator): array
    {
        $classes = [
            [
                'name' => 'VIP Suite',
                'code' => 'VIP',
                'description' => 'Premium private cabin with air conditioning, comfortable beds, private bathroom, TV, and complimentary meals.',
                'amenities' => ['Air Conditioning', 'Private Bathroom', 'TV', 'Complimentary Meals', 'WiFi', 'Power Outlets'],
                'default_price' => 2500.00,
                'color_code' => 'purple',
                'icon' => 'mdi-crown',
                'sort_order' => 1,
            ],
            [
                'name' => 'Business Class',
                'code' => 'BUS',
                'description' => 'Semi-private cabin with air conditioning, reclining seats, and access to business lounge.',
                'amenities' => ['Air Conditioning', 'Reclining Seats', 'Business Lounge', 'Power Outlets', 'Blanket'],
                'default_price' => 1500.00,
                'color_code' => 'blue',
                'icon' => 'mdi-briefcase',
                'sort_order' => 2,
            ],
            [
                'name' => 'Tourist Class',
                'code' => 'TOU',
                'description' => 'Air-conditioned section with comfortable seats and access to common facilities.',
                'amenities' => ['Air Conditioning', 'Comfortable Seats', 'Common CR', 'Canteen Access'],
                'default_price' => 800.00,
                'color_code' => 'green',
                'icon' => 'mdi-seat-passenger',
                'sort_order' => 3,
            ],
            [
                'name' => 'Economy Class',
                'code' => 'ECO',
                'description' => 'Basic open-air section with bench seating. Most affordable option.',
                'amenities' => ['Covered Area', 'Bench Seating', 'Common CR'],
                'default_price' => 450.00,
                'color_code' => 'orange',
                'icon' => 'mdi-seat',
                'sort_order' => 4,
            ],
        ];

        $created = [];
        foreach ($classes as $class) {
            $created[] = AccommodationClass::updateOrCreate(
                ['operator_id' => $operator->id, 'code' => $class['code']],
                array_merge($class, ['operator_id' => $operator->id, 'is_active' => true])
            );
        }

        return $created;
    }

    private function createPorts(Operator $operator): array
    {
        $ports = [
            [
                'name' => 'Manila North Harbor',
                'code' => 'MNL',
                'city' => 'Manila',
                'province' => 'Metro Manila',
                'country' => 'PH',
                'address' => 'Pier 4, North Harbor, Tondo, Manila',
                'latitude' => 14.6137,
                'longitude' => 120.9567,
                'timezone' => 'Asia/Manila',
                'facilities' => ['Waiting Area', 'Ticketing Office', 'Restrooms', 'Parking', 'Food Stalls', 'WiFi'],
            ],
            [
                'name' => 'Batangas Port',
                'code' => 'BTG',
                'city' => 'Batangas City',
                'province' => 'Batangas',
                'country' => 'PH',
                'address' => 'Batangas City Port, Batangas City',
                'latitude' => 13.7565,
                'longitude' => 121.0583,
                'timezone' => 'Asia/Manila',
                'facilities' => ['Waiting Area', 'Ticketing Office', 'Restrooms', 'Parking', 'Restaurant'],
            ],
            [
                'name' => 'Caticlan Jetty Port',
                'code' => 'CAT',
                'city' => 'Malay',
                'province' => 'Aklan',
                'country' => 'PH',
                'address' => 'Caticlan Jetty Port, Malay, Aklan',
                'latitude' => 11.9333,
                'longitude' => 121.9500,
                'timezone' => 'Asia/Manila',
                'facilities' => ['Waiting Area', 'Ticketing Office', 'Restrooms'],
            ],
            [
                'name' => 'Boracay Cagban Port',
                'code' => 'BOR',
                'city' => 'Boracay Island',
                'province' => 'Aklan',
                'country' => 'PH',
                'address' => 'Cagban Port, Boracay Island, Malay, Aklan',
                'latitude' => 11.9614,
                'longitude' => 121.9244,
                'timezone' => 'Asia/Manila',
                'facilities' => ['Waiting Area', 'Restrooms'],
            ],
            [
                'name' => 'Cebu Port',
                'code' => 'CEB',
                'city' => 'Cebu City',
                'province' => 'Cebu',
                'country' => 'PH',
                'address' => 'Pier 1, Cebu City Port, Cebu City',
                'latitude' => 10.2969,
                'longitude' => 123.9020,
                'timezone' => 'Asia/Manila',
                'facilities' => ['Waiting Area', 'Ticketing Office', 'Restrooms', 'Parking', 'Mall Nearby', 'WiFi'],
            ],
            [
                'name' => 'Tagbilaran Port',
                'code' => 'TAG',
                'city' => 'Tagbilaran City',
                'province' => 'Bohol',
                'country' => 'PH',
                'address' => 'Tagbilaran City Port, Tagbilaran City, Bohol',
                'latitude' => 9.6500,
                'longitude' => 123.8500,
                'timezone' => 'Asia/Manila',
                'facilities' => ['Waiting Area', 'Ticketing Office', 'Restrooms', 'Parking'],
            ],
            [
                'name' => 'Ormoc Port',
                'code' => 'ORM',
                'city' => 'Ormoc City',
                'province' => 'Leyte',
                'country' => 'PH',
                'address' => 'Ormoc City Port, Ormoc City, Leyte',
                'latitude' => 11.0500,
                'longitude' => 124.6167,
                'timezone' => 'Asia/Manila',
                'facilities' => ['Waiting Area', 'Ticketing Office', 'Restrooms'],
            ],
            [
                'name' => 'Puerto Princesa Port',
                'code' => 'PPS',
                'city' => 'Puerto Princesa',
                'province' => 'Palawan',
                'country' => 'PH',
                'address' => 'Puerto Princesa City Port, Puerto Princesa, Palawan',
                'latitude' => 9.7500,
                'longitude' => 118.7500,
                'timezone' => 'Asia/Manila',
                'facilities' => ['Waiting Area', 'Ticketing Office', 'Restrooms', 'Parking'],
            ],
        ];

        $created = [];
        foreach ($ports as $port) {
            $created[$port['code']] = Port::updateOrCreate(
                ['operator_id' => $operator->id, 'code' => $port['code']],
                array_merge($port, ['operator_id' => $operator->id, 'status' => 'active'])
            );
        }

        return $created;
    }

    private function createVessels(Operator $operator, array $accommodationClasses): array
    {
        $vessels = [
            [
                'name' => 'MV Ocean Spirit',
                'code' => 'OSP',
                'type' => 'RORO Ferry',
                'description' => 'Modern RORO ferry with capacity for vehicles and passengers. Features multiple decks with various accommodation options.',
                'total_capacity' => 800,
                'amenities' => ['Restaurant', 'Canteen', 'TV Lounge', 'Deck Viewing Area', 'Vehicle Deck'],
                'sections' => [
                    ['name' => 'Upper Deck', 'code' => 'UD', 'deck_level' => 3],
                    ['name' => 'Main Deck', 'code' => 'MD', 'deck_level' => 2],
                    ['name' => 'Lower Deck', 'code' => 'LD', 'deck_level' => 1],
                ],
                'accommodations' => [
                    ['class_code' => 'VIP', 'section_code' => 'UD', 'capacity' => 20, 'has_seat_numbers' => true],
                    ['class_code' => 'BUS', 'section_code' => 'UD', 'capacity' => 50, 'has_seat_numbers' => true],
                    ['class_code' => 'TOU', 'section_code' => 'MD', 'capacity' => 200, 'has_seat_numbers' => true],
                    ['class_code' => 'ECO', 'section_code' => 'LD', 'capacity' => 530, 'has_seat_numbers' => false],
                ],
            ],
            [
                'name' => 'MV Island Princess',
                'code' => 'IPR',
                'type' => 'Fast Craft',
                'description' => 'High-speed catamaran for inter-island travel. Air-conditioned throughout with comfortable seating.',
                'total_capacity' => 300,
                'amenities' => ['Air Conditioning', 'Snack Bar', 'TV Entertainment', 'Luggage Storage'],
                'sections' => [
                    ['name' => 'Front Cabin', 'code' => 'FC', 'deck_level' => 1],
                    ['name' => 'Rear Cabin', 'code' => 'RC', 'deck_level' => 1],
                ],
                'accommodations' => [
                    ['class_code' => 'BUS', 'section_code' => 'FC', 'capacity' => 50, 'has_seat_numbers' => true],
                    ['class_code' => 'TOU', 'section_code' => 'FC', 'capacity' => 100, 'has_seat_numbers' => true],
                    ['class_code' => 'TOU', 'section_code' => 'RC', 'capacity' => 150, 'has_seat_numbers' => true],
                ],
            ],
            [
                'name' => 'MV Visayan Explorer',
                'code' => 'VEX',
                'type' => 'Passenger Ferry',
                'description' => 'Traditional passenger ferry serving the Visayas region. Multiple accommodation options available.',
                'total_capacity' => 500,
                'amenities' => ['Canteen', 'Deck Area', 'TV Room'],
                'sections' => [
                    ['name' => 'Cabin Deck', 'code' => 'CB', 'deck_level' => 2],
                    ['name' => 'Passenger Deck', 'code' => 'PD', 'deck_level' => 1],
                ],
                'accommodations' => [
                    ['class_code' => 'VIP', 'section_code' => 'CB', 'capacity' => 10, 'has_seat_numbers' => true],
                    ['class_code' => 'BUS', 'section_code' => 'CB', 'capacity' => 40, 'has_seat_numbers' => true],
                    ['class_code' => 'TOU', 'section_code' => 'PD', 'capacity' => 150, 'has_seat_numbers' => false],
                    ['class_code' => 'ECO', 'section_code' => 'PD', 'capacity' => 300, 'has_seat_numbers' => false],
                ],
            ],
        ];

        // Index accommodation classes by code
        $classIndex = [];
        foreach ($accommodationClasses as $class) {
            $classIndex[$class->code] = $class;
        }

        $created = [];
        foreach ($vessels as $vesselData) {
            $vessel = Vessel::updateOrCreate(
                ['operator_id' => $operator->id, 'code' => $vesselData['code']],
                [
                    'operator_id' => $operator->id,
                    'name' => $vesselData['name'],
                    'code' => $vesselData['code'],
                    'type' => $vesselData['type'],
                    'description' => $vesselData['description'],
                    'total_capacity' => $vesselData['total_capacity'],
                    'amenities' => $vesselData['amenities'],
                    'images' => [],
                    'status' => 'active',
                ]
            );

            // Create sections
            $sectionIndex = [];
            foreach ($vesselData['sections'] as $index => $sectionData) {
                $section = VesselSection::updateOrCreate(
                    ['vessel_id' => $vessel->id, 'code' => $sectionData['code']],
                    [
                        'name' => $sectionData['name'],
                        'code' => $sectionData['code'],
                        'deck_level' => $sectionData['deck_level'],
                        'sort_order' => $index + 1,
                    ]
                );
                $sectionIndex[$sectionData['code']] = $section;
            }

            // Create accommodations
            foreach ($vesselData['accommodations'] as $accData) {
                $class = $classIndex[$accData['class_code']];
                $section = $sectionIndex[$accData['section_code']] ?? null;

                VesselAccommodation::updateOrCreate(
                    [
                        'vessel_id' => $vessel->id,
                        'accommodation_class_id' => $class->id,
                        'vessel_section_id' => $section?->id,
                    ],
                    [
                        'capacity' => $accData['capacity'],
                        'default_price' => $class->default_price,
                        'has_seat_numbers' => $accData['has_seat_numbers'],
                    ]
                );
            }

            $created[$vesselData['code']] = $vessel;
        }

        return $created;
    }

    private function createRoutes(Operator $operator, array $ports): array
    {
        $routes = [
            [
                'origin' => 'MNL',
                'destination' => 'CEB',
                'name' => 'Manila - Cebu',
                'code' => 'MNL-CEB',
                'distance_km' => 587,
                'base_duration_minutes' => 1320, // 22 hours
            ],
            [
                'origin' => 'CEB',
                'destination' => 'MNL',
                'name' => 'Cebu - Manila',
                'code' => 'CEB-MNL',
                'distance_km' => 587,
                'base_duration_minutes' => 1320,
            ],
            [
                'origin' => 'CEB',
                'destination' => 'TAG',
                'name' => 'Cebu - Tagbilaran',
                'code' => 'CEB-TAG',
                'distance_km' => 72,
                'base_duration_minutes' => 120, // 2 hours
            ],
            [
                'origin' => 'TAG',
                'destination' => 'CEB',
                'name' => 'Tagbilaran - Cebu',
                'code' => 'TAG-CEB',
                'distance_km' => 72,
                'base_duration_minutes' => 120,
            ],
            [
                'origin' => 'CEB',
                'destination' => 'ORM',
                'name' => 'Cebu - Ormoc',
                'code' => 'CEB-ORM',
                'distance_km' => 104,
                'base_duration_minutes' => 180, // 3 hours
            ],
            [
                'origin' => 'ORM',
                'destination' => 'CEB',
                'name' => 'Ormoc - Cebu',
                'code' => 'ORM-CEB',
                'distance_km' => 104,
                'base_duration_minutes' => 180,
            ],
            [
                'origin' => 'BTG',
                'destination' => 'CAT',
                'name' => 'Batangas - Caticlan',
                'code' => 'BTG-CAT',
                'distance_km' => 320,
                'base_duration_minutes' => 540, // 9 hours
            ],
            [
                'origin' => 'CAT',
                'destination' => 'BTG',
                'name' => 'Caticlan - Batangas',
                'code' => 'CAT-BTG',
                'distance_km' => 320,
                'base_duration_minutes' => 540,
            ],
            [
                'origin' => 'CAT',
                'destination' => 'BOR',
                'name' => 'Caticlan - Boracay',
                'code' => 'CAT-BOR',
                'distance_km' => 2,
                'base_duration_minutes' => 15,
            ],
            [
                'origin' => 'BOR',
                'destination' => 'CAT',
                'name' => 'Boracay - Caticlan',
                'code' => 'BOR-CAT',
                'distance_km' => 2,
                'base_duration_minutes' => 15,
            ],
        ];

        $created = [];
        foreach ($routes as $routeData) {
            $origin = $ports[$routeData['origin']];
            $destination = $ports[$routeData['destination']];

            $created[$routeData['code']] = Route::updateOrCreate(
                ['operator_id' => $operator->id, 'code' => $routeData['code']],
                [
                    'operator_id' => $operator->id,
                    'origin_port_id' => $origin->id,
                    'destination_port_id' => $destination->id,
                    'name' => $routeData['name'],
                    'code' => $routeData['code'],
                    'distance_km' => $routeData['distance_km'],
                    'base_duration_minutes' => $routeData['base_duration_minutes'],
                    'status' => 'active',
                ]
            );
        }

        return $created;
    }

    private function createSchedules(Operator $operator, array $routes, array $vessels): array
    {
        $schedules = [];

        // Create schedules for the next 14 days
        $startDate = Carbon::today();

        // Define schedule templates
        $scheduleTemplates = [
            // Manila - Cebu (overnight ferry)
            ['route' => 'MNL-CEB', 'vessel' => 'OSP', 'departure' => '19:00', 'arrival' => '17:00'],
            ['route' => 'CEB-MNL', 'vessel' => 'OSP', 'departure' => '19:00', 'arrival' => '17:00'],

            // Cebu - Tagbilaran (fast craft - multiple daily)
            ['route' => 'CEB-TAG', 'vessel' => 'IPR', 'departure' => '06:00', 'arrival' => '08:00'],
            ['route' => 'CEB-TAG', 'vessel' => 'IPR', 'departure' => '09:30', 'arrival' => '11:30'],
            ['route' => 'CEB-TAG', 'vessel' => 'IPR', 'departure' => '14:00', 'arrival' => '16:00'],
            ['route' => 'CEB-TAG', 'vessel' => 'IPR', 'departure' => '17:30', 'arrival' => '19:30'],

            ['route' => 'TAG-CEB', 'vessel' => 'IPR', 'departure' => '07:00', 'arrival' => '09:00'],
            ['route' => 'TAG-CEB', 'vessel' => 'IPR', 'departure' => '10:30', 'arrival' => '12:30'],
            ['route' => 'TAG-CEB', 'vessel' => 'IPR', 'departure' => '15:00', 'arrival' => '17:00'],
            ['route' => 'TAG-CEB', 'vessel' => 'IPR', 'departure' => '18:30', 'arrival' => '20:30'],

            // Cebu - Ormoc
            ['route' => 'CEB-ORM', 'vessel' => 'VEX', 'departure' => '06:00', 'arrival' => '09:00'],
            ['route' => 'CEB-ORM', 'vessel' => 'VEX', 'departure' => '13:00', 'arrival' => '16:00'],
            ['route' => 'ORM-CEB', 'vessel' => 'VEX', 'departure' => '09:30', 'arrival' => '12:30'],
            ['route' => 'ORM-CEB', 'vessel' => 'VEX', 'departure' => '16:30', 'arrival' => '19:30'],
        ];

        for ($day = 0; $day < 14; $day++) {
            $date = $startDate->copy()->addDays($day);

            foreach ($scheduleTemplates as $template) {
                $route = $routes[$template['route']] ?? null;
                $vessel = $vessels[$template['vessel']] ?? null;

                if (!$route || !$vessel) continue;

                // Calculate arrival date (might be next day for overnight)
                $departureTime = Carbon::parse($date->format('Y-m-d') . ' ' . $template['departure']);
                $arrivalTime = Carbon::parse($date->format('Y-m-d') . ' ' . $template['arrival']);
                if ($arrivalTime < $departureTime) {
                    $arrivalTime->addDay();
                }

                // Determine status based on date
                // ($date is midnight, so isPast() would also match today)
                $status = ScheduleStatus::SCHEDULED;
                if ($date->lt(Carbon::today())) {
                    $status = ScheduleStatus::ARRIVED;
                } elseif ($date->isToday() && Carbon::now()->gt($arrivalTime)) {
                    $status = ScheduleStatus::ARRIVED;
                } elseif ($date->isToday() && Carbon::now()->gt($departureTime)) {
                    $status = ScheduleStatus::DEPARTED;
                }

                $schedule = Schedule::create([
                    'operator_id' => $operator->id,
                    'route_id' => $route->id,
                    'vessel_id' => $vessel->id,
                    'departure_date' => $date->format('Y-m-d'),
                    'departure_time' => $template['departure'],
                    'arrival_time' => $template['arrival'],
                    'status' => $status,
                    'booking_open_until' => $departureTime->copy()->subHour(),
                    'notes' => null,
                ]);

                // Create schedule accommodations from vessel accommodations
                $vessel->load('accommodations.accommodationClass');
                foreach ($vessel->accommodations as $vesselAcc) {
                    // Add some price variation
                    $priceMultiplier = $day < 3 ? 1.1 : ($day > 10 ? 0.9 : 1.0);
                    $price = round($vesselAcc->default_price * $priceMultiplier, 2);

                    // Simulate some bookings (reduce availability for past/current dates)
                    $bookedSlots = 0;
                    if ($date->isPast() || $date->isToday()) {
                        $bookedSlots = rand(intval($vesselAcc->capacity * 0.5), intval($vesselAcc->capacity * 0.9));
                    } elseif ($day < 3) {
                        $bookedSlots = rand(intval($vesselAcc->capacity * 0.3), intval($vesselAcc->capacity * 0.6));
                    }

                    $availableSlots = $vesselAcc->capacity - $bookedSlots;
                    $statusAcc = 'available';
                    if ($availableSlots <= 0) {
                        $statusAcc = 'sold_out';
                        $availableSlots = 0;
                    } elseif ($availableSlots < $vesselAcc->capacity * 0.2) {
                        $statusAcc = 'limited';
                    }

                    ScheduleAccommodation::create([
                        'schedule_id' => $schedule->id,
                        'vessel_accommodation_id' => $vesselAcc->id,
                        'accommodation_class_id' => $vesselAcc->accommodation_class_id,
                        'adult_price' => $price,
                        'child_price' => round($price * 0.5, 2), // 50% of adult price
                        'infant_price' => 0, // Free for infants
                        'available_slots' => $availableSlots,
                        'total_slots' => $vesselAcc->capacity,
                        'total_capacity' => $vesselAcc->capacity,
                        'status' => $statusAcc,
                    ]);
                }

                $schedules[] = $schedule;
            }
        }

        return $schedules;
    }

    private function createBookings(Operator $operator, array $schedules): void
    {
        $passengerUser = User::where('email', 'passenger@example.com')->first();

        // Sample names for passengers
        $firstNames = ['Jose', 'Maria', 'Juan', 'Ana', 'Pedro', 'Carmen', 'Antonio', 'Rosa', 'Miguel', 'Teresa'];
        $lastNames = ['Garcia', 'Rodriguez', 'Santos', 'Reyes', 'Cruz', 'Bautista', 'Aquino', 'Torres', 'Flores', 'Ramos'];

        // Create sample bookings for some schedules
        $bookingCount = 0;
        foreach ($schedules as $schedule) {
            // Only create bookings for schedules in the next 7 days
            $scheduleDate = Carbon::parse($schedule->departure_date);
            if ($scheduleDate->isPast() || $scheduleDate->diffInDays(Carbon::today()) > 7) {
                continue;
            }

            // Create 2-5 bookings per schedule
            $numBookings = rand(2, 5);
            for ($i = 0; $i < $numBookings && $bookingCount < 50; $i++) {
                $numPassengers = rand(1, 4);
                $adults = max(1, $numPassengers - rand(0, 1));
                $children = $numPassengers - $adults > 0 ? rand(0, $numPassengers - $adults) : 0;
                $infants = $numPassengers - $adults - $children;

                // Get a random accommodation
                $schedule->load('accommodations.vesselAccommodation.accommodationClass');
                $availableAccommodations = $schedule->accommodations->where('available_slots', '>=', $numPassengers);
                
                if ($availableAccommodations->isEmpty()) continue;

                $accommodation = $availableAccommodations->random();
                // Calculate fare per passenger type
                $adultFare = $accommodation->adult_price;
                $childFare = $accommodation->child_price ?? ($adultFare * 0.5);
                $infantFare = $accommodation->infant_price ?? 0;
                $subtotal = ($adultFare * $adults) + ($childFare * $children) + ($infantFare * $infants);
                $platformFee = max(20, round($subtotal * 0.025, 2));
                $total = $subtotal + $platformFee;

                // Determine booking status
                $statuses = [BookingStatus::CONFIRMED, BookingStatus::CONFIRMED, BookingStatus::CONFIRMED, BookingStatus::PENDING];
                $status = $statuses[array_rand($statuses)];
                $paymentStatus = $status === BookingStatus::CONFIRMED ? PaymentStatus::PAID : PaymentStatus::PENDING;

                $booking = Booking::create([
                    'operator_id' => $operator->id,
                    'booking_reference' => strtoupper(Str::random(8)),
                    'schedule_id' => $schedule->id,
                    'user_id' => rand(0, 1) ? $passengerUser?->id : null,
                    'contact_name' => $firstNames[array_rand($firstNames)] . ' ' . $lastNames[array_rand($lastNames)],
                    'contact_email' => 'test' . rand(100, 999) . '@example.com',
                    'contact_phone' => '+639' . rand(10, 99) . rand(1000000, 9999999),
                    'adult_count' => $adults,
                    'child_count' => $children,
                    'infant_count' => $infants,
                    'total_passengers' => $numPassengers,
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'platform_fee' => $platformFee,
                    'total_amount' => $total,
                    'currency' => 'PHP',
                    'status' => $status,
                    'payment_status' => $paymentStatus,
                    'payment_method' => $paymentStatus === PaymentStatus::PAID ? ['gcash', 'card', 'maya'][array_rand(['gcash', 'card', 'maya'])] : null,
                    'expires_at' => $status === BookingStatus::PENDING ? now()->addMinutes(15) : null,
                    'booked_at' => now()->subHours(rand(1, 48)),
                    'confirmed_at' => $status === BookingStatus::CONFIRMED ? now()->subHours(rand(1, 24)) : null,
                ]);

                // Create passengers
                for ($p = 0; $p < $numPassengers; $p++) {
                    $type = PassengerType::ADULT;
                    if ($p >= $adults && $p < $adults + $children) {
                        $type = PassengerType::CHILD;
                    } elseif ($p >= $adults + $children) {
                        $type = PassengerType::INFANT;
                    }

                    $birthYear = match($type) {
                        PassengerType::ADULT => rand(1960, 2005),
                        PassengerType::CHILD => rand(2014, 2020),
                        PassengerType::INFANT => rand(2023, 2024),
                    };

                    // Get fare based on passenger type
                    $passengerFare = match($type) {
                        PassengerType::ADULT => $adultFare,
                        PassengerType::CHILD => $childFare,
                        PassengerType::INFANT => $infantFare,
                    };

                    $passenger = Passenger::create([
                        'booking_id' => $booking->id,
                        'type' => $type,
                        'accommodation_class_id' => $accommodation->vesselAccommodation->accommodation_class_id,
                        'fare_amount' => $passengerFare,
                        'first_name' => $firstNames[array_rand($firstNames)],
                        'last_name' => $lastNames[array_rand($lastNames)],
                        'gender' => rand(0, 1) ? 'male' : 'female',
                        'birthdate' => Carbon::create($birthYear, rand(1, 12), rand(1, 28)),
                        'age_at_travel' => Carbon::now()->year - $birthYear,
                        'nationality' => 'PH',
                        'id_type' => $type === PassengerType::ADULT ? IdType::cases()[array_rand(IdType::cases())] : null,
                        'id_number' => $type === PassengerType::ADULT ? strtoupper(Str::random(10)) : null,
                        'boarding_status' => BoardingStatus::PENDING,
                    ]);

                    // Create ticket if booking is confirmed
                    if ($status === BookingStatus::CONFIRMED) {
                        $ticketNumber = 'TKT-' . str_pad($passenger->id, 8, '0', STR_PAD_LEFT);
                        Ticket::create([
                            'booking_id' => $booking->id,
                            'passenger_id' => $passenger->id,
                            'ticket_number' => $ticketNumber,
                            'qr_code_data' => json_encode([
                                'ticket' => $ticketNumber,
                                'booking' => $booking->booking_reference,
                                'passenger' => $passenger->first_name . ' ' . $passenger->last_name,
                                'schedule' => $schedule->id,
                            ]),
                            'status' => 'valid',
                        ]);
                    }
                }

                // Update accommodation availability
                $accommodation->decrement('available_slots', $numPassengers);
                if ($accommodation->available_slots <= 0) {
                    $accommodation->update(['status' => 'sold_out']);
                } elseif ($accommodation->available_slots < $accommodation->total_slots * 0.2) {
                    $accommodation->update(['status' => 'limited']);
                }

                $bookingCount++;
            }
        }

        $this->command->info("Created {$bookingCount} sample bookings");
    }
}
