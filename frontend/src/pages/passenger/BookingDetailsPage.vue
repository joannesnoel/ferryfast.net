<template>
  <q-page class="q-pa-md">
    <div class="page-narrow">
      <!-- Back Navigation -->
      <div class="q-mb-md no-print">
        <q-btn
          v-if="authStore.isAuthenticated"
          flat
          color="primary"
          icon="mdi-arrow-left"
          label="My bookings"
          :to="{ name: 'my-bookings' }"
        />
        <q-btn v-else flat color="primary" icon="mdi-arrow-left" label="Home" :to="{ name: 'home' }" />
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="text-center q-py-xl">
        <q-spinner-dots size="50px" color="primary" />
        <div class="q-mt-md text-grey-7">Loading booking details...</div>
      </div>

      <template v-else-if="booking">
        <!-- Booking Reference Card -->
        <q-card class="q-mb-lg">
          <q-card-section class="bg-primary text-white">
            <div class="row items-center justify-between q-col-gutter-sm">
              <div class="col-12 col-sm">
                <div class="text-caption reference-label">Booking Reference</div>
                <div class="text-h4 text-weight-bold">{{ booking.booking_reference }}</div>
              </div>
              <div class="col-12 col-sm-auto">
                <q-chip
                  :color="getStatusColor(booking.status)"
                  text-color="white"
                  :icon="statusIcon(booking.status)"
                  :label="formatStatus(booking.status)"
                  class="q-ma-none q-mr-xs"
                />
                <q-chip
                  :color="getStatusColor(booking.payment_status)"
                  text-color="white"
                  icon="mdi-cash"
                  :label="formatPaymentStatus(booking.payment_status)"
                  class="q-ma-none"
                />
              </div>
            </div>
          </q-card-section>

          <q-card-section>
            <div class="row q-col-gutter-md">
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Booked on</div>
                <div class="text-body1">{{ formatDate(booking.created_at, 'MMM d, yyyy') }}</div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Passengers</div>
                <div class="text-body1">{{ booking.total_passengers }}</div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Payment method</div>
                <div class="text-body1 text-capitalize">{{ paymentMethodLabel }}</div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Total amount</div>
                <div class="text-body1 text-weight-bold text-primary">{{ formatCurrency(booking.total_amount) }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Pending payment notice -->
        <q-banner v-if="booking.status === 'pending'" class="bg-amber-1 text-amber-10 q-mb-lg no-print" rounded>
          <template #avatar>
            <q-icon name="mdi-clock-alert-outline" color="amber-9" />
          </template>
          This booking has not been paid yet.
          <span v-if="booking.expires_at">The reservation is held until {{ formatDateTime(booking.expires_at) }}.</span>
          <template #action>
            <q-btn flat color="amber-10" label="Check payment" :to="{ name: 'booking-confirmation', params: { reference: booking.booking_reference } }" />
          </template>
        </q-banner>

        <!-- Trip Details -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <div class="row items-center q-mb-md">
              <q-icon name="mdi-ferry" size="md" color="primary" class="q-mr-sm" />
              <div class="text-h6">Trip Details</div>
            </div>

            <!-- Route Display -->
            <div class="row items-center justify-center text-center q-py-lg bg-grey-1 rounded-borders q-mb-md">
              <div class="col-5">
                <div class="text-h6 text-weight-bold">{{ booking.schedule?.route?.origin_port?.name }}</div>
                <div class="text-caption text-grey">{{ booking.schedule?.route?.origin_port?.city || formatTime(booking.schedule?.departure_time) }}</div>
              </div>
              <div class="col-2">
                <q-icon name="mdi-arrow-right" size="md" color="primary" />
                <div class="text-caption text-grey-6">{{ formatTimeRange(booking.schedule?.departure_time, booking.schedule?.arrival_time) }}</div>
              </div>
              <div class="col-5">
                <div class="text-h6 text-weight-bold">{{ booking.schedule?.route?.destination_port?.name }}</div>
                <div class="text-caption text-grey">{{ booking.schedule?.route?.destination_port?.city || formatTime(booking.schedule?.arrival_time) }}</div>
              </div>
            </div>

            <div class="row q-col-gutter-md">
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey"><q-icon name="mdi-calendar" size="xs" class="q-mr-xs" />Date</div>
                <div class="text-body1">{{ formatDate(booking.schedule?.departure_date, 'EEE, MMM d, yyyy') }}</div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey"><q-icon name="mdi-clock-start" size="xs" class="q-mr-xs" />Departure</div>
                <div class="text-body1">{{ formatTime(booking.schedule?.departure_time) }}</div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey"><q-icon name="mdi-clock-end" size="xs" class="q-mr-xs" />Arrival</div>
                <div class="text-body1">{{ formatTime(booking.schedule?.arrival_time) }}</div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey"><q-icon name="mdi-ferry" size="xs" class="q-mr-xs" />Vessel</div>
                <div class="text-body1">{{ booking.schedule?.vessel?.name }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Contact Information -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <div class="row items-center q-mb-md">
              <q-icon name="mdi-account-box-outline" size="md" color="primary" class="q-mr-sm" />
              <div class="text-h6">Contact Information</div>
            </div>

            <div class="row q-col-gutter-md">
              <div class="col-12 col-sm-4">
                <div class="text-caption text-grey">Name</div>
                <div class="text-body1">{{ booking.contact_name }}</div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="text-caption text-grey">Email</div>
                <div class="text-body1 ellipsis">{{ booking.contact_email }}</div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="text-caption text-grey">Mobile</div>
                <div class="text-body1">{{ formatPhone(booking.contact_phone) }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Passengers & Tickets -->
        <div class="text-h6 q-mb-md">
          <q-icon name="mdi-account-group-outline" class="q-mr-sm" />
          Passengers &amp; Tickets
        </div>

        <div class="row q-col-gutter-md q-mb-lg">
          <div v-for="(passenger, index) in booking.passengers" :key="passenger.id" class="col-12 col-sm-6">
            <q-card class="passenger-card">
              <q-card-section class="bg-grey-2">
                <div class="row items-center no-wrap">
                  <q-avatar :color="getPassengerTypeColor(passenger.type)" text-color="white" size="44px">
                    {{ index + 1 }}
                  </q-avatar>
                  <div class="q-ml-md col">
                    <div class="text-subtitle1 text-weight-medium">
                      {{ passenger.first_name }} {{ passenger.last_name }}
                    </div>
                    <div class="text-caption text-capitalize text-grey-7">
                      {{ passenger.type }} · {{ passenger.accommodation_class?.name || 'Standard' }}
                    </div>
                  </div>
                </div>
              </q-card-section>

              <q-separator />

              <q-card-section>
                <div class="row q-col-gutter-sm text-body2">
                  <div class="col-6">
                    <div class="text-caption text-grey">Gender</div>
                    <div class="text-capitalize">{{ passenger.gender || '—' }}</div>
                  </div>
                  <div class="col-6">
                    <div class="text-caption text-grey">Date of birth</div>
                    <div>{{ passenger.birthdate ? formatDate(passenger.birthdate) : '—' }}</div>
                  </div>
                  <div class="col-6">
                    <div class="text-caption text-grey">Fare</div>
                    <div class="text-weight-medium">{{ formatCurrency(passenger.fare_amount) }}</div>
                  </div>
                  <div class="col-6">
                    <div class="text-caption text-grey">Boarding</div>
                    <q-badge :color="getStatusColor(passenger.boarding_status)" :label="formatBoardingStatus(passenger.boarding_status)" />
                  </div>
                </div>
              </q-card-section>

              <!-- Ticket Info -->
              <template v-if="passenger.ticket">
                <q-separator />
                <q-card-section class="text-center">
                  <div v-if="passenger.ticket.qr_code_url" class="q-mb-sm">
                    <q-img :src="passenger.ticket.qr_code_url" width="120px" height="120px" fit="contain" class="rounded-borders" />
                  </div>
                  <div class="text-caption text-grey">Ticket Number</div>
                  <div class="text-body1 text-weight-bold">{{ passenger.ticket.ticket_number }}</div>
                </q-card-section>
                <q-separator />
                <q-card-actions align="center" class="no-print">
                  <q-btn flat dense color="primary" icon="mdi-ticket-outline" label="View ticket" @click="openTicket(passenger)" />
                </q-card-actions>
              </template>
            </q-card>
          </div>
        </div>

        <!-- Fare Breakdown -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <div class="row items-center q-mb-md">
              <q-icon name="mdi-receipt-text-outline" size="md" color="primary" class="q-mr-sm" />
              <div class="text-h6">Fare Breakdown</div>
            </div>

            <q-list dense>
              <q-item v-for="passenger in booking.passengers" :key="`fare-${passenger.id}`" class="q-px-none">
                <q-item-section>
                  <q-item-label>
                    {{ passenger.first_name }} {{ passenger.last_name }}
                    <span class="text-grey-7 text-capitalize">({{ passenger.type }}, {{ passenger.accommodation_class?.name || 'Standard' }})</span>
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-item-label>{{ formatCurrency(passenger.fare_amount) }}</q-item-label>
                </q-item-section>
              </q-item>

              <q-separator spaced />

              <q-item class="q-px-none">
                <q-item-section><q-item-label>Subtotal</q-item-label></q-item-section>
                <q-item-section side><q-item-label>{{ formatCurrency(booking.subtotal) }}</q-item-label></q-item-section>
              </q-item>

              <q-item v-if="toAmount(booking.discount_amount) > 0" class="q-px-none">
                <q-item-section><q-item-label class="text-positive">Discount</q-item-label></q-item-section>
                <q-item-section side><q-item-label class="text-positive">-{{ formatCurrency(booking.discount_amount) }}</q-item-label></q-item-section>
              </q-item>

              <q-item class="q-px-none">
                <q-item-section><q-item-label>Service fee</q-item-label></q-item-section>
                <q-item-section side><q-item-label>{{ formatCurrency(booking.platform_fee) }}</q-item-label></q-item-section>
              </q-item>

              <q-separator spaced />

              <q-item class="q-px-none">
                <q-item-section><q-item-label class="text-weight-bold text-h6">Total</q-item-label></q-item-section>
                <q-item-section side>
                  <q-item-label class="text-weight-bold text-h6 text-primary">{{ formatCurrency(booking.total_amount) }}</q-item-label>
                </q-item-section>
              </q-item>
            </q-list>
          </q-card-section>
        </q-card>

        <!-- Important Reminders (for upcoming trips) -->
        <q-card v-if="isUpcoming && booking.status === 'confirmed'" class="q-mb-lg bg-blue-1">
          <q-card-section>
            <div class="row items-center q-mb-md">
              <q-icon name="mdi-information-outline" size="md" color="info" class="q-mr-sm" />
              <div class="text-h6 text-blue-10">Before you travel</div>
            </div>

            <q-list dense class="text-blue-10">
              <q-item>
                <q-item-section avatar><q-icon name="mdi-clock-outline" color="info" /></q-item-section>
                <q-item-section>Arrive at the port at least <strong>1 hour</strong> before departure.</q-item-section>
              </q-item>
              <q-item>
                <q-item-section avatar><q-icon name="mdi-card-account-details-outline" color="info" /></q-item-section>
                <q-item-section>Bring a <strong>valid government-issued ID</strong> for check-in.</q-item-section>
              </q-item>
              <q-item>
                <q-item-section avatar><q-icon name="mdi-qrcode-scan" color="info" /></q-item-section>
                <q-item-section>Have your <strong>QR code</strong> or <strong>booking reference</strong> ready for scanning.</q-item-section>
              </q-item>
            </q-list>
          </q-card-section>
        </q-card>

        <!-- Actions -->
        <div class="row q-col-gutter-sm justify-center q-mb-xl no-print">
          <div v-if="booking.status === 'confirmed'" class="col-12 col-sm-auto">
            <q-btn outline color="primary" icon="mdi-printer-outline" label="Print" class="full-width" @click="printPage" />
          </div>
          <div v-if="booking.status === 'confirmed'" class="col-12 col-sm-auto">
            <q-btn outline color="primary" icon="mdi-calendar-plus" label="Add to calendar" class="full-width" @click="addToCalendar" />
          </div>
          <div v-if="canCancel" class="col-12 col-sm-auto">
            <q-btn outline color="negative" icon="mdi-cancel" label="Cancel booking" class="full-width" @click="confirmCancel" />
          </div>
        </div>
      </template>

      <!-- Error State -->
      <div v-else class="text-center q-py-xl">
        <q-icon name="mdi-alert-circle-outline" size="80px" color="negative" />
        <div class="text-h6 q-mt-lg">Booking not found</div>
        <div class="text-body2 text-grey-7 q-mt-sm">
          We couldn't find this booking. Please check the reference and try again.
        </div>
        <q-btn
          color="primary"
          unelevated
          :label="authStore.isAuthenticated ? 'Back to my bookings' : 'Back to home'"
          class="q-mt-lg"
          :to="authStore.isAuthenticated ? { name: 'my-bookings' } : { name: 'home' }"
        />
      </div>
    </div>

    <TicketDialog v-model="ticketDialog" :booking="booking" :passenger="selectedPassenger" />

    <!-- Cancel Confirmation Dialog -->
    <q-dialog v-model="cancelDialog.show" persistent>
      <q-card style="width: 420px; max-width: 100%">
        <q-card-section class="row items-center">
          <q-avatar icon="mdi-alert-outline" color="warning" text-color="white" />
          <span class="q-ml-sm text-h6">Cancel booking</span>
        </q-card-section>

        <q-card-section>
          <p>Are you sure you want to cancel this booking?</p>
          <p class="text-body2 text-grey-7">
            This cannot be undone. Refunds, where applicable, take 5-7 business days to process.
          </p>
          <q-input v-model="cancelDialog.reason" label="Reason for cancellation (optional)" type="textarea" outlined rows="2" class="q-mt-md" />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Keep booking" color="primary" v-close-popup />
          <q-btn flat label="Cancel booking" color="negative" :loading="cancelDialog.loading" @click="cancelBooking" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, reactive } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { passengerService } from '@/services';
import TicketDialog from '@/components/TicketDialog.vue';
import type { Booking, Passenger } from '@/types';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const notify = useNotificationStore();
const {
  toAmount,
  formatCurrency,
  formatDate,
  formatTime,
  formatDateTime,
  formatTimeRange,
  formatPhone,
  formatStatus,
  getStatusColor,
  getPassengerTypeColor,
} = useFormatters();

// State
const loading = ref(false);
const booking = ref<Booking | null>(null);
const ticketDialog = ref(false);
const selectedPassenger = ref<Passenger | null>(null);

const cancelDialog = reactive({
  show: false,
  reason: '',
  loading: false,
});

// Computed
const bookingReference = computed(() => route.params.reference as string);

const departureAt = computed(() => {
  const s = booking.value?.schedule;
  if (!s?.departure_date || !s?.departure_time) return null;
  const d = new Date(`${s.departure_date}T${s.departure_time}`);
  return Number.isNaN(d.getTime()) ? null : d;
});

const isUpcoming = computed(() => !!departureAt.value && departureAt.value.getTime() >= Date.now());

const canCancel = computed(() => {
  if (!booking.value) return false;
  if (booking.value.status !== 'confirmed' && booking.value.status !== 'pending') return false;
  if (!departureAt.value) return false;
  // Allow cancellation up to 4 hours before departure
  const fourHoursMs = 4 * 60 * 60 * 1000;
  return departureAt.value.getTime() - Date.now() > fourHoursMs;
});

const paymentMethodLabel = computed(() => {
  const method = booking.value?.payment_method;
  if (!method) return '—';
  const labels: Record<string, string> = {
    card: 'Card',
    gcash: 'GCash',
    paymaya: 'Maya',
    maya: 'Maya',
    grab_pay: 'GrabPay',
    dob: 'Online banking',
    qrph: 'QR Ph',
    checkout: 'PayMongo',
  };
  return labels[method] || method.replace(/_/g, ' ');
});

// Methods
function statusIcon(status: string): string {
  const icons: Record<string, string> = {
    pending: 'mdi-clock-outline',
    confirmed: 'mdi-check-circle-outline',
    completed: 'mdi-check-all',
    cancelled: 'mdi-cancel',
    expired: 'mdi-timer-off-outline',
  };
  return icons[status] || 'mdi-information-outline';
}

function formatPaymentStatus(status: string): string {
  return status === 'pending' ? 'Unpaid' : formatStatus(status);
}

function formatBoardingStatus(status: string): string {
  const labels: Record<string, string> = {
    pending: 'Not checked in',
    checked_in: 'Checked in',
    boarded: 'Boarded',
    no_show: 'No show',
  };
  return labels[status] || status;
}

function openTicket(passenger: Passenger) {
  selectedPassenger.value = passenger;
  ticketDialog.value = true;
}

function printPage() {
  window.print();
}

function addToCalendar() {
  if (!booking.value?.schedule) return;

  const schedule = booking.value.schedule;
  const startDate = new Date(`${schedule.departure_date}T${schedule.departure_time}`);
  const endDate = new Date(`${schedule.departure_date}T${schedule.arrival_time}`);
  if (Number.isNaN(startDate.getTime()) || Number.isNaN(endDate.getTime())) return;

  if (endDate < startDate) {
    endDate.setDate(endDate.getDate() + 1);
  }

  const formatCalDate = (d: Date) => d.toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z';

  const event = {
    title: `Ferry: ${schedule.route?.origin_port?.name} to ${schedule.route?.destination_port?.name}`,
    start: formatCalDate(startDate),
    end: formatCalDate(endDate),
    description: `Booking Reference: ${booking.value.booking_reference}\nVessel: ${schedule.vessel?.name}\nPassengers: ${booking.value.total_passengers}`,
    location: schedule.route?.origin_port?.name,
  };

  const gcalUrl = `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(event.title)}&dates=${event.start}/${event.end}&details=${encodeURIComponent(event.description)}&location=${encodeURIComponent(event.location || '')}`;

  window.open(gcalUrl, '_blank', 'noopener');
}

function confirmCancel() {
  cancelDialog.reason = '';
  cancelDialog.show = true;
}

async function cancelBooking() {
  if (!booking.value) return;

  cancelDialog.loading = true;
  try {
    await passengerService.cancelBooking(booking.value.booking_reference, cancelDialog.reason || undefined);
    notify.success('Booking cancelled');
    cancelDialog.show = false;
    await loadBooking();
  } catch (error) {
    notify.apiError(error);
  } finally {
    cancelDialog.loading = false;
  }
}

async function loadBooking() {
  if (!bookingReference.value) {
    router.push({ name: authStore.isAuthenticated ? 'my-bookings' : 'home' });
    return;
  }

  loading.value = true;
  try {
    booking.value = await passengerService.getBooking(bookingReference.value);
  } catch (error) {
    notify.apiError(error, 'We could not load this booking');
    booking.value = null;
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  loadBooking();
});
</script>

<style lang="scss" scoped>
.reference-label {
  opacity: 0.8;
}

.passenger-card {
  transition: box-shadow 0.2s ease;

  @media (hover: hover) {
    &:hover {
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
  }
}
</style>
