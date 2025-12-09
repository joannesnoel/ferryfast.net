<template>
  <q-page class="q-pa-md">
    <div class="row justify-center">
      <div class="col-12 col-lg-10">
        <!-- Welcome Header -->
        <div class="q-mb-lg">
          <h1 class="text-h4 q-mb-xs">Welcome back, {{ dashboard?.user?.name?.split(' ')[0] || 'Traveler' }}!</h1>
          <p class="text-grey-7">
            Member since {{ dashboard?.user?.member_since || 'N/A' }}
          </p>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="text-center q-py-xl">
          <q-spinner-dots size="50px" color="primary" />
          <div class="q-mt-md text-grey-7">Loading your dashboard...</div>
        </div>

        <template v-else-if="dashboard">
          <!-- Quick Stats -->
          <div class="row q-col-gutter-md q-mb-lg">
            <div class="col-6 col-sm-4 col-md-2">
              <q-card class="text-center">
                <q-card-section>
                  <div class="text-h4 text-primary">{{ dashboard.stats.total_bookings }}</div>
                  <div class="text-caption text-grey">Total Bookings</div>
                </q-card-section>
              </q-card>
            </div>
            <div class="col-6 col-sm-4 col-md-2">
              <q-card class="text-center">
                <q-card-section>
                  <div class="text-h4 text-info">{{ dashboard.stats.upcoming_trips }}</div>
                  <div class="text-caption text-grey">Upcoming Trips</div>
                </q-card-section>
              </q-card>
            </div>
            <div class="col-6 col-sm-4 col-md-2">
              <q-card class="text-center">
                <q-card-section>
                  <div class="text-h4 text-positive">{{ dashboard.stats.completed_trips }}</div>
                  <div class="text-caption text-grey">Completed Trips</div>
                </q-card-section>
              </q-card>
            </div>
            <div class="col-6 col-sm-4 col-md-2">
              <q-card class="text-center">
                <q-card-section>
                  <div class="text-h4">{{ dashboard.stats.total_passengers }}</div>
                  <div class="text-caption text-grey">Passengers</div>
                </q-card-section>
              </q-card>
            </div>
            <div class="col-12 col-sm-8 col-md-4">
              <q-card class="text-center bg-primary text-white">
                <q-card-section>
                  <div class="text-h4">{{ formatCurrency(dashboard.stats.total_spent) }}</div>
                  <div class="text-caption">Total Spent</div>
                </q-card-section>
              </q-card>
            </div>
          </div>

          <!-- Quick Actions -->
          <q-card class="q-mb-lg">
            <q-card-section>
              <div class="text-subtitle1 text-weight-medium q-mb-md">Quick Actions</div>
              <div class="row q-gutter-md">
                <q-btn color="primary" icon="mdi-ferry" label="Book a Trip" :to="{ name: 'search' }" />
                <q-btn outline color="primary" icon="mdi-ticket" label="View All Bookings" :to="{ name: 'my-bookings' }" />
                <q-btn outline color="primary" icon="mdi-account" label="Edit Profile" :to="{ name: 'profile' }" />
              </div>
            </q-card-section>
          </q-card>

          <div class="row q-col-gutter-md">
            <!-- Upcoming Trips -->
            <div class="col-12 col-md-6">
              <q-card class="full-height">
                <q-card-section>
                  <div class="row items-center q-mb-md">
                    <q-icon name="mdi-calendar-clock" size="md" color="info" class="q-mr-sm" />
                    <div class="text-h6">Upcoming Trips</div>
                    <q-space />
                    <q-btn flat dense color="primary" label="View All" :to="{ name: 'my-bookings' }" />
                  </div>

                  <q-list v-if="dashboard.upcoming_bookings.length > 0" separator>
                    <q-item
                      v-for="booking in dashboard.upcoming_bookings"
                      :key="booking.id"
                      clickable
                      :to="{ name: 'booking-details', params: { reference: booking.booking_reference } }"
                    >
                      <q-item-section avatar>
                        <q-avatar color="info" text-color="white">
                          <q-icon name="mdi-ferry" />
                        </q-avatar>
                      </q-item-section>
                      <q-item-section>
                        <q-item-label>
                          {{ booking.schedule?.route?.origin_port?.name }} → {{ booking.schedule?.route?.destination_port?.name }}
                        </q-item-label>
                        <q-item-label caption>
                          {{ formatDate(booking.schedule?.departure_date) }} at {{ booking.schedule?.departure_time }}
                        </q-item-label>
                      </q-item-section>
                      <q-item-section side>
                        <q-badge :color="getStatusColor(booking.status)">
                          {{ booking.status }}
                        </q-badge>
                      </q-item-section>
                    </q-item>
                  </q-list>

                  <div v-else class="text-center q-py-lg text-grey-5">
                    <q-icon name="mdi-calendar-blank" size="48px" class="q-mb-sm" />
                    <div>No upcoming trips</div>
                    <q-btn flat color="primary" label="Book Now" :to="{ name: 'search' }" class="q-mt-sm" />
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Recent Activity -->
            <div class="col-12 col-md-6">
              <q-card class="full-height">
                <q-card-section>
                  <div class="row items-center q-mb-md">
                    <q-icon name="mdi-history" size="md" color="grey" class="q-mr-sm" />
                    <div class="text-h6">Recent Activity</div>
                  </div>

                  <q-list v-if="dashboard.recent_bookings.length > 0" separator>
                    <q-item
                      v-for="booking in dashboard.recent_bookings"
                      :key="booking.id"
                      clickable
                      :to="{ name: 'booking-details', params: { reference: booking.booking_reference } }"
                    >
                      <q-item-section avatar>
                        <q-avatar :color="getStatusColor(booking.status)" text-color="white" size="sm">
                          <q-icon :name="getStatusIcon(booking.status)" size="xs" />
                        </q-avatar>
                      </q-item-section>
                      <q-item-section>
                        <q-item-label>{{ booking.booking_reference }}</q-item-label>
                        <q-item-label caption>
                          {{ booking.schedule?.route?.origin_port?.name }} → {{ booking.schedule?.route?.destination_port?.name }}
                        </q-item-label>
                      </q-item-section>
                      <q-item-section side>
                        <q-item-label caption>{{ formatRelativeDate(booking.created_at) }}</q-item-label>
                      </q-item-section>
                    </q-item>
                  </q-list>

                  <div v-else class="text-center q-py-lg text-grey-5">
                    <q-icon name="mdi-clipboard-text-outline" size="48px" class="q-mb-sm" />
                    <div>No booking history yet</div>
                  </div>
                </q-card-section>
              </q-card>
            </div>

            <!-- Travel History Summary -->
            <div class="col-12">
              <q-card>
                <q-card-section>
                  <div class="row items-center q-mb-md">
                    <q-icon name="mdi-map-marker-path" size="md" color="positive" class="q-mr-sm" />
                    <div class="text-h6">Travel Summary</div>
                  </div>

                  <div class="row q-col-gutter-md">
                    <div class="col-12 col-sm-4">
                      <div class="text-center q-pa-md bg-grey-1 rounded-borders">
                        <q-icon name="mdi-road-variant" size="32px" color="primary" />
                        <div class="text-h5 q-mt-sm">{{ dashboard.travel_history.routes_traveled }}</div>
                        <div class="text-caption text-grey">Routes Traveled</div>
                      </div>
                    </div>
                    <div class="col-12 col-sm-4">
                      <div class="text-center q-pa-md bg-grey-1 rounded-borders">
                        <q-icon name="mdi-anchor" size="32px" color="info" />
                        <div class="text-h5 q-mt-sm">{{ dashboard.travel_history.ports_visited }}</div>
                        <div class="text-caption text-grey">Ports Visited</div>
                      </div>
                    </div>
                    <div class="col-12 col-sm-4">
                      <div class="text-center q-pa-md bg-grey-1 rounded-borders">
                        <q-icon name="mdi-heart" size="32px" color="pink" />
                        <div class="text-subtitle1 q-mt-sm">
                          {{ dashboard.travel_history.favorite_route?.name || 'N/A' }}
                        </div>
                        <div class="text-caption text-grey">
                          Favorite Route
                          <span v-if="dashboard.travel_history.favorite_route">
                            ({{ dashboard.travel_history.favorite_route.trips }} trips)
                          </span>
                        </div>
                      </div>
                    </div>
                  </div>
                </q-card-section>
              </q-card>
            </div>
          </div>
        </template>

        <!-- Error State -->
        <div v-else class="text-center q-py-xl">
          <q-icon name="mdi-alert-circle" size="64px" color="negative" />
          <div class="text-h6 q-mt-md">Unable to load dashboard</div>
          <q-btn color="primary" label="Try Again" @click="loadDashboard" class="q-mt-md" />
        </div>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useNotificationStore } from '@/stores/notification';
import { passengerService } from '@/services';

interface DashboardData {
  stats: {
    total_bookings: number;
    upcoming_trips: number;
    completed_trips: number;
    total_passengers: number;
    total_spent: number;
  };
  upcoming_bookings: BookingSummary[];
  recent_bookings: BookingSummary[];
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

interface BookingSummary {
  id: number;
  booking_reference: string;
  status: string;
  payment_status: string;
  total_passengers: number;
  total_amount: number;
  created_at: string;
  schedule: {
    departure_date: string;
    departure_time: string;
    route: {
      origin_port: { name: string };
      destination_port: { name: string };
    };
  } | null;
}

const notify = useNotificationStore();
const loading = ref(false);
const dashboard = ref<DashboardData | null>(null);

function formatCurrency(amount: number): string {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 0,
  }).format(amount);
}

function formatDate(dateStr: string): string {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleDateString('en-US', {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
  });
}

function formatRelativeDate(dateStr: string): string {
  const date = new Date(dateStr);
  const now = new Date();
  const diffMs = now.getTime() - date.getTime();
  const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));

  if (diffDays === 0) return 'Today';
  if (diffDays === 1) return 'Yesterday';
  if (diffDays < 7) return `${diffDays} days ago`;
  return date.toLocaleDateString();
}

function getStatusColor(status: string): string {
  const colors: Record<string, string> = {
    pending: 'warning',
    confirmed: 'positive',
    completed: 'info',
    cancelled: 'negative',
  };
  return colors[status] || 'grey';
}

function getStatusIcon(status: string): string {
  const icons: Record<string, string> = {
    pending: 'mdi-clock',
    confirmed: 'mdi-check',
    completed: 'mdi-check-all',
    cancelled: 'mdi-close',
  };
  return icons[status] || 'mdi-help';
}

async function loadDashboard() {
  loading.value = true;
  try {
    dashboard.value = await passengerService.getDashboard();
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  loadDashboard();
});
</script>
