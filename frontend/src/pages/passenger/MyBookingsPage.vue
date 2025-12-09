<template>
  <q-page class="q-pa-md">
    <div class="row justify-center">
      <div class="col-12 col-md-10 col-lg-8">
        <!-- Header -->
        <div class="q-mb-lg">
          <h1 class="text-h4 text-weight-bold q-mb-sm">My Bookings</h1>
          <p class="text-grey-7">View and manage your ferry bookings</p>
        </div>

        <!-- Filters -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <div class="row q-col-gutter-md items-end">
              <div class="col-12 col-sm-6 col-md-4">
                <q-input
                  v-model="filters.search"
                  label="Search"
                  placeholder="Booking reference or route..."
                  dense
                  outlined
                  clearable
                  debounce="300"
                >
                  <template #prepend>
                    <q-icon name="mdi-magnify" />
                  </template>
                </q-input>
              </div>
              <div class="col-12 col-sm-6 col-md-3">
                <q-select
                  v-model="filters.status"
                  :options="statusOptions"
                  label="Status"
                  dense
                  outlined
                  clearable
                  emit-value
                  map-options
                />
              </div>
              <div class="col-12 col-sm-6 col-md-3">
                <q-select
                  v-model="filters.timeframe"
                  :options="timeframeOptions"
                  label="Timeframe"
                  dense
                  outlined
                  emit-value
                  map-options
                />
              </div>
              <div class="col-auto">
                <q-btn
                  flat
                  color="primary"
                  icon="mdi-refresh"
                  @click="loadBookings"
                  :loading="loading"
                />
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Loading State -->
        <div v-if="loading" class="text-center q-py-xl">
          <q-spinner-dots size="50px" color="primary" />
          <div class="q-mt-md text-grey-7">Loading your bookings...</div>
        </div>

        <!-- Empty State -->
        <q-card v-else-if="filteredBookings.length === 0" class="text-center q-py-xl">
          <q-card-section>
            <q-icon name="mdi-ferry" size="80px" color="grey-4" />
            <div class="text-h6 q-mt-lg text-grey-7">No Bookings Found</div>
            <p class="text-body2 text-grey-6 q-mt-sm">
              {{ bookings.length === 0
                ? "You haven't made any bookings yet."
                : "No bookings match your filters."
              }}
            </p>
            <q-btn
              v-if="bookings.length === 0"
              color="primary"
              label="Book a Ferry"
              icon="mdi-plus"
              class="q-mt-md"
              :to="{ name: 'search' }"
            />
            <q-btn
              v-else
              flat
              color="primary"
              label="Clear Filters"
              @click="clearFilters"
            />
          </q-card-section>
        </q-card>

        <!-- Bookings List -->
        <div v-else class="q-gutter-md">
          <q-card
            v-for="booking in filteredBookings"
            :key="booking.id"
            class="booking-card cursor-pointer"
            @click="viewBooking(booking)"
          >
            <q-card-section>
              <div class="row items-center q-col-gutter-md">
                <!-- Status Indicator -->
                <div class="col-auto">
                  <q-avatar
                    :color="getStatusColor(booking.status)"
                    text-color="white"
                    size="50px"
                  >
                    <q-icon :name="getStatusIcon(booking.status)" />
                  </q-avatar>
                </div>

                <!-- Route & Details -->
                <div class="col">
                  <div class="row items-center q-mb-xs">
                    <div class="text-subtitle1 text-weight-bold">
                      {{ booking.schedule?.route?.origin_port?.name }}
                    </div>
                    <q-icon name="mdi-arrow-right" class="q-mx-sm" color="grey" />
                    <div class="text-subtitle1 text-weight-bold">
                      {{ booking.schedule?.route?.destination_port?.name }}
                    </div>
                  </div>
                  <div class="text-body2 text-grey-7">
                    <span class="q-mr-md">
                      <q-icon name="mdi-calendar" size="xs" class="q-mr-xs" />
                      {{ formatDate(booking.schedule?.departure_date || '', 'EEE, MMM d, yyyy') }}
                    </span>
                    <span class="q-mr-md">
                      <q-icon name="mdi-clock-outline" size="xs" class="q-mr-xs" />
                      {{ formatTime(booking.schedule?.departure_time || '') }}
                    </span>
                    <span>
                      <q-icon name="mdi-account-group" size="xs" class="q-mr-xs" />
                      {{ booking.total_passengers }} passenger{{ booking.total_passengers > 1 ? 's' : '' }}
                    </span>
                  </div>
                </div>

                <!-- Reference & Status -->
                <div class="col-12 col-sm-auto text-right">
                  <div class="text-caption text-grey q-mb-xs">Booking Reference</div>
                  <div class="text-body1 text-weight-bold text-primary q-mb-sm">
                    {{ booking.booking_reference }}
                  </div>
                  <div>
                    <q-badge :color="getStatusColor(booking.status)" class="text-capitalize">
                      {{ formatStatus(booking.status) }}
                    </q-badge>
                    <q-badge
                      :color="getPaymentStatusColor(booking.payment_status)"
                      class="text-capitalize q-ml-xs"
                    >
                      {{ formatPaymentStatus(booking.payment_status) }}
                    </q-badge>
                  </div>
                </div>

                <!-- Amount -->
                <div class="col-12 col-sm-auto text-right">
                  <div class="text-caption text-grey">Total</div>
                  <div class="text-h6 text-weight-bold">
                    {{ formatCurrency(booking.total_amount) }}
                  </div>
                </div>

                <!-- Arrow -->
                <div class="col-auto gt-xs">
                  <q-icon name="mdi-chevron-right" size="md" color="grey" />
                </div>
              </div>
            </q-card-section>

            <!-- Quick Actions -->
            <q-separator />
            <q-card-actions align="right">
              <q-btn
                flat
                size="sm"
                color="primary"
                icon="mdi-eye"
                label="View Details"
                @click.stop="viewBooking(booking)"
              />
              <q-btn
                v-if="booking.status === 'confirmed' && canDownloadTickets(booking)"
                flat
                size="sm"
                color="primary"
                icon="mdi-download"
                label="Download Tickets"
                @click.stop="downloadTickets(booking)"
              />
              <q-btn
                v-if="canCancel(booking)"
                flat
                size="sm"
                color="negative"
                icon="mdi-cancel"
                label="Cancel"
                @click.stop="confirmCancel(booking)"
              />
            </q-card-actions>
          </q-card>
        </div>

        <!-- Book Another Trip CTA -->
        <div v-if="filteredBookings.length > 0" class="text-center q-mt-xl">
          <q-btn
            color="primary"
            size="lg"
            label="Book Another Trip"
            icon="mdi-plus"
            :to="{ name: 'search' }"
          />
        </div>
      </div>
    </div>

    <!-- Cancel Confirmation Dialog -->
    <q-dialog v-model="cancelDialog.show" persistent>
      <q-card style="min-width: 400px">
        <q-card-section class="row items-center">
          <q-avatar icon="mdi-alert" color="warning" text-color="white" />
          <span class="q-ml-sm text-h6">Cancel Booking</span>
        </q-card-section>

        <q-card-section>
          <p>Are you sure you want to cancel this booking?</p>
          <p class="text-body2 text-grey-7">
            <strong>Reference:</strong> {{ cancelDialog.booking?.booking_reference }}<br>
            <strong>Route:</strong> {{ cancelDialog.booking?.schedule?.route?.origin_port?.name }} to
            {{ cancelDialog.booking?.schedule?.route?.destination_port?.name }}<br>
            <strong>Date:</strong> {{ formatDate(cancelDialog.booking?.schedule?.departure_date || '', 'EEE, MMM d, yyyy') }}
          </p>
          <q-input
            v-model="cancelDialog.reason"
            label="Reason for cancellation (optional)"
            type="textarea"
            outlined
            rows="2"
            class="q-mt-md"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Keep Booking" color="primary" v-close-popup />
          <q-btn
            flat
            label="Cancel Booking"
            color="negative"
            :loading="cancelDialog.loading"
            @click="cancelBooking"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, reactive } from 'vue';
import { useRouter } from 'vue-router';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { passengerService } from '@/services';
import type { Booking } from '@/types';

const router = useRouter();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, getStatusColor } = useFormatters();

// State
const loading = ref(false);
const bookings = ref<Booking[]>([]);

const filters = reactive({
  search: '',
  status: null as string | null,
  timeframe: 'all',
});

const cancelDialog = reactive({
  show: false,
  booking: null as Booking | null,
  reason: '',
  loading: false,
});

// Options
const statusOptions = [
  { label: 'All Statuses', value: null },
  { label: 'Pending', value: 'pending' },
  { label: 'Confirmed', value: 'confirmed' },
  { label: 'Completed', value: 'completed' },
  { label: 'Cancelled', value: 'cancelled' },
];

const timeframeOptions = [
  { label: 'All Time', value: 'all' },
  { label: 'Upcoming', value: 'upcoming' },
  { label: 'Past', value: 'past' },
  { label: 'This Month', value: 'month' },
  { label: 'This Year', value: 'year' },
];

// Computed
const filteredBookings = computed(() => {
  let result = [...bookings.value];

  // Search filter
  if (filters.search) {
    const search = filters.search.toLowerCase();
    result = result.filter(b =>
      b.booking_reference.toLowerCase().includes(search) ||
      b.schedule?.route?.origin_port?.name?.toLowerCase().includes(search) ||
      b.schedule?.route?.destination_port?.name?.toLowerCase().includes(search) ||
      b.contact_name.toLowerCase().includes(search)
    );
  }

  // Status filter
  if (filters.status) {
    result = result.filter(b => b.status === filters.status);
  }

  // Timeframe filter
  if (filters.timeframe !== 'all') {
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());

    result = result.filter(b => {
      const departureDate = new Date(b.schedule?.departure_date || '');

      switch (filters.timeframe) {
        case 'upcoming':
          return departureDate >= today;
        case 'past':
          return departureDate < today;
        case 'month': {
          const startOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
          const endOfMonth = new Date(now.getFullYear(), now.getMonth() + 1, 0);
          return departureDate >= startOfMonth && departureDate <= endOfMonth;
        }
        case 'year': {
          const startOfYear = new Date(now.getFullYear(), 0, 1);
          const endOfYear = new Date(now.getFullYear(), 11, 31);
          return departureDate >= startOfYear && departureDate <= endOfYear;
        }
        default:
          return true;
      }
    });
  }

  // Sort by departure date (upcoming first, then by most recent)
  result.sort((a, b) => {
    const dateA = new Date(a.schedule?.departure_date || '');
    const dateB = new Date(b.schedule?.departure_date || '');
    return dateB.getTime() - dateA.getTime();
  });

  return result;
});

// Methods
function getStatusIcon(status: string): string {
  const icons: Record<string, string> = {
    pending: 'mdi-clock-outline',
    confirmed: 'mdi-check-circle',
    completed: 'mdi-check-all',
    cancelled: 'mdi-cancel',
    expired: 'mdi-clock-alert',
  };
  return icons[status] || 'mdi-help-circle';
}

function getPaymentStatusColor(status: string): string {
  const colors: Record<string, string> = {
    pending: 'warning',
    paid: 'positive',
    refunded: 'info',
    partial_refund: 'info',
    failed: 'negative',
  };
  return colors[status] || 'grey';
}

function formatStatus(status: string): string {
  const labels: Record<string, string> = {
    pending: 'Pending',
    confirmed: 'Confirmed',
    completed: 'Completed',
    cancelled: 'Cancelled',
    expired: 'Expired',
  };
  return labels[status] || status;
}

function formatPaymentStatus(status: string): string {
  const labels: Record<string, string> = {
    pending: 'Unpaid',
    paid: 'Paid',
    refunded: 'Refunded',
    partial_refund: 'Partial Refund',
    failed: 'Failed',
  };
  return labels[status] || status;
}

function canCancel(booking: Booking): boolean {
  if (booking.status !== 'confirmed' && booking.status !== 'pending') return false;

  // Check if departure is in the future
  const now = new Date();
  const departure = new Date(`${booking.schedule?.departure_date}T${booking.schedule?.departure_time}`);

  // Allow cancellation up to 4 hours before departure
  const fourHoursMs = 4 * 60 * 60 * 1000;
  return departure.getTime() - now.getTime() > fourHoursMs;
}

function canDownloadTickets(booking: Booking): boolean {
  return booking.payment_status === 'paid' &&
    booking.passengers?.some(p => p.ticket?.ticket_number);
}

function viewBooking(booking: Booking) {
  router.push({ name: 'booking-details', params: { reference: booking.booking_reference } });
}

async function downloadTickets(booking: Booking) {
  try {
    // Download first ticket as example
    const ticket = booking.passengers?.find(p => p.ticket)?.ticket;
    if (ticket) {
      const blob = await passengerService.downloadTicket(ticket.id);
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `tickets-${booking.booking_reference}.pdf`;
      document.body.appendChild(a);
      a.click();
      window.URL.revokeObjectURL(url);
      document.body.removeChild(a);
    }
  } catch (error) {
    notify.apiError(error);
  }
}

function confirmCancel(booking: Booking) {
  cancelDialog.booking = booking;
  cancelDialog.reason = '';
  cancelDialog.show = true;
}

async function cancelBooking() {
  if (!cancelDialog.booking) return;

  cancelDialog.loading = true;
  try {
    await passengerService.cancelBooking(
      cancelDialog.booking.booking_reference,
      cancelDialog.reason || undefined
    );
    notify.success('Booking cancelled successfully');
    cancelDialog.show = false;
    await loadBookings();
  } catch (error) {
    notify.apiError(error);
  } finally {
    cancelDialog.loading = false;
  }
}

function clearFilters() {
  filters.search = '';
  filters.status = null;
  filters.timeframe = 'all';
}

async function loadBookings() {
  loading.value = true;
  try {
    bookings.value = await passengerService.getMyBookings();
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  loadBookings();
});
</script>

<style lang="scss" scoped>
.booking-card {
  transition: all 0.2s ease;

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  }
}
</style>
