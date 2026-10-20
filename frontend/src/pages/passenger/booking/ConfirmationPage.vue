<template>
  <q-page class="q-pa-md">
    <div class="page-narrow">
      <!-- Loading State -->
      <div v-if="loading" class="text-center q-py-xl">
        <q-spinner-dots size="50px" color="primary" />
        <div class="q-mt-md text-grey-7">{{ loadingMessage }}</div>
      </div>

      <template v-else-if="booking">
        <!-- Status Header -->
        <div class="text-center q-mb-xl no-print">
          <q-avatar size="96px" :color="headerState.color" text-color="white" class="q-mb-md shadow-3">
            <q-icon :name="headerState.icon" size="56px" />
          </q-avatar>
          <h1 class="text-h4 text-weight-bold q-mb-sm">{{ headerState.title }}</h1>
          <p class="text-body1 text-grey-7 q-mb-none">{{ headerState.subtitle }}</p>
        </div>

        <!-- Payment still pending: offer a retry -->
        <q-card v-if="isAwaitingPayment" class="q-mb-lg bg-amber-1 no-print">
          <q-card-section class="row items-center q-col-gutter-sm">
            <div class="col-12 col-sm">
              <div class="text-subtitle1 text-amber-10 text-weight-bold">Your seats are reserved but not yet paid</div>
              <div class="text-body2 text-amber-10">
                If you completed the payment, this page refreshes automatically. Otherwise you can try again.
              </div>
            </div>
            <div class="col-12 col-sm-auto">
              <q-btn color="primary" unelevated icon="mdi-refresh" label="Check again" :loading="checking" @click="refreshStatus" />
            </div>
          </q-card-section>
        </q-card>

        <!-- Booking Reference Card -->
        <q-card class="q-mb-lg">
          <q-card-section class="bg-primary text-white text-center">
            <div class="text-caption reference-label">Booking Reference</div>
            <div class="text-h3 text-weight-bold q-my-sm">{{ booking.booking_reference }}</div>
            <div class="text-body2 row items-center justify-center q-gutter-x-sm no-print">
              <span>Present this reference at the port for check-in</span>
              <q-btn flat dense round size="sm" icon="mdi-content-copy" aria-label="Copy reference" @click="copyReference" />
            </div>
          </q-card-section>

          <q-card-section>
            <div class="row q-col-gutter-md">
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Status</div>
                <q-badge :color="getStatusColor(booking.status)" :label="formatStatus(booking.status)" />
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Payment</div>
                <q-badge :color="getStatusColor(booking.payment_status)" :label="formatStatus(booking.payment_status)" />
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Passengers</div>
                <div class="text-body1">{{ booking.total_passengers }}</div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">{{ booking.payment_status === 'paid' ? 'Total Paid' : 'Total Due' }}</div>
                <div class="text-body1 text-primary text-weight-bold">{{ formatCurrency(booking.total_amount) }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Trip Details -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <div class="row items-center q-mb-md">
              <q-icon name="mdi-ferry" size="md" color="primary" class="q-mr-sm" />
              <div class="text-h6">Trip Details</div>
            </div>

            <div class="row items-center justify-center text-center q-py-md">
              <div class="col-5">
                <div class="text-h6 text-weight-bold">{{ booking.schedule?.route?.origin_port?.name }}</div>
                <div class="text-caption text-grey">{{ formatTime(booking.schedule?.departure_time) }}</div>
              </div>
              <div class="col-2">
                <q-icon name="mdi-arrow-right" size="md" color="primary" />
                <div class="text-caption text-grey-6">{{ formatTimeRange(booking.schedule?.departure_time, booking.schedule?.arrival_time) }}</div>
              </div>
              <div class="col-5">
                <div class="text-h6 text-weight-bold">{{ booking.schedule?.route?.destination_port?.name }}</div>
                <div class="text-caption text-grey">{{ formatTime(booking.schedule?.arrival_time) }}</div>
              </div>
            </div>

            <q-separator class="q-mb-md" />

            <div class="row q-col-gutter-md">
              <div class="col-6 col-sm-4">
                <div class="text-caption text-grey">Date</div>
                <div class="text-body1">{{ formatDate(booking.schedule?.departure_date, 'EEE, MMM d, yyyy') }}</div>
              </div>
              <div class="col-6 col-sm-4">
                <div class="text-caption text-grey">Vessel</div>
                <div class="text-body1">{{ booking.schedule?.vessel?.name }}</div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="text-caption text-grey">Contact</div>
                <div class="text-body1 ellipsis">{{ booking.contact_email }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Tickets -->
        <template v-if="booking.passengers?.length">
          <div class="text-h6 q-mb-md">
            <q-icon name="mdi-ticket-confirmation-outline" class="q-mr-sm" />
            {{ booking.payment_status === 'paid' ? 'Your Tickets' : 'Passengers' }}
          </div>

          <div class="row q-col-gutter-md q-mb-lg">
            <div v-for="passenger in booking.passengers" :key="passenger.id" class="col-12 col-sm-6">
              <q-card class="ticket-card">
                <q-card-section class="bg-grey-2">
                  <div class="row items-center no-wrap">
                    <q-avatar :color="getPassengerTypeColor(passenger.type)" text-color="white" size="44px">
                      <q-icon :name="getPassengerTypeIcon(passenger.type)" />
                    </q-avatar>
                    <div class="q-ml-md col">
                      <div class="text-subtitle1 text-weight-medium">
                        {{ passenger.first_name }} {{ passenger.last_name }}
                      </div>
                      <div class="text-caption text-capitalize">
                        {{ passenger.type }} · {{ passenger.accommodation_class?.name || 'Standard' }}
                      </div>
                    </div>
                  </div>
                </q-card-section>

                <q-separator />

                <q-card-section class="text-center">
                  <!-- QR Code -->
                  <div v-if="passenger.ticket?.qr_code_url" class="q-mb-md">
                    <q-img
                      :src="passenger.ticket.qr_code_url"
                      width="160px"
                      height="160px"
                      fit="contain"
                      class="rounded-borders"
                    />
                  </div>
                  <div v-else class="q-pa-lg bg-grey-2 rounded-borders q-mb-md inline-block">
                    <q-icon name="mdi-qrcode" size="80px" color="grey-5" />
                  </div>

                  <div class="text-caption text-grey">Ticket Number</div>
                  <div class="text-subtitle1 text-weight-bold q-mb-sm">
                    {{ passenger.ticket?.ticket_number || ticketPlaceholder }}
                  </div>

                  <q-badge :color="getStatusColor(passenger.boarding_status)" :label="formatBoardingStatus(passenger.boarding_status)" />
                </q-card-section>

                <q-separator />

                <q-card-actions align="center" class="no-print">
                  <q-btn
                    flat
                    color="primary"
                    icon="mdi-ticket-outline"
                    label="View ticket"
                    :disable="!passenger.ticket"
                    @click="openTicket(passenger)"
                  />
                  <q-btn flat color="primary" icon="mdi-share-variant-outline" label="Share" :disable="!passenger.ticket" @click="shareTicket(passenger)" />
                </q-card-actions>
              </q-card>
            </div>
          </div>
        </template>

        <!-- Important Reminders -->
        <q-card v-if="booking.status === 'confirmed'" class="q-mb-lg bg-blue-1">
          <q-card-section>
            <div class="row items-center q-mb-md">
              <q-icon name="mdi-information-outline" size="md" color="info" class="q-mr-sm" />
              <div class="text-h6 text-blue-10">Before you travel</div>
            </div>

            <q-list dense class="text-blue-10">
              <q-item>
                <q-item-section avatar>
                  <q-icon name="mdi-clock-outline" color="info" />
                </q-item-section>
                <q-item-section>Arrive at the port at least <strong>1 hour</strong> before departure.</q-item-section>
              </q-item>
              <q-item>
                <q-item-section avatar>
                  <q-icon name="mdi-card-account-details-outline" color="info" />
                </q-item-section>
                <q-item-section>Bring a <strong>valid government-issued ID</strong> for check-in.</q-item-section>
              </q-item>
              <q-item>
                <q-item-section avatar>
                  <q-icon name="mdi-qrcode-scan" color="info" />
                </q-item-section>
                <q-item-section>Have your <strong>QR code</strong> or <strong>booking reference</strong> ready for scanning.</q-item-section>
              </q-item>
              <q-item>
                <q-item-section avatar>
                  <q-icon name="mdi-email-outline" color="info" />
                </q-item-section>
                <q-item-section>A copy of your tickets was emailed to <strong>{{ booking.contact_email }}</strong>.</q-item-section>
              </q-item>
            </q-list>
          </q-card-section>
        </q-card>

        <!-- Action Buttons -->
        <div class="row q-col-gutter-sm justify-center q-mb-xl no-print">
          <div v-if="booking.status === 'confirmed'" class="col-12 col-sm-auto">
            <q-btn outline color="primary" icon="mdi-printer-outline" label="Print" class="full-width" @click="printTickets" />
          </div>
          <div v-if="booking.status === 'confirmed'" class="col-12 col-sm-auto">
            <q-btn outline color="primary" icon="mdi-calendar-plus" label="Add to calendar" class="full-width" @click="addToCalendar" />
          </div>
          <div class="col-12 col-sm-auto">
            <q-btn
              outline
              color="primary"
              icon="mdi-ticket-confirmation-outline"
              label="Booking details"
              class="full-width"
              :to="{ name: 'booking-details', params: { reference: booking.booking_reference } }"
            />
          </div>
        </div>

        <!-- Back to Home -->
        <div class="text-center no-print">
          <q-btn color="primary" unelevated size="lg" label="Back to home" icon="mdi-home-outline" :to="{ name: 'home' }" class="q-px-xl" />
          <div v-if="authStore.isAuthenticated" class="q-mt-md">
            <router-link :to="{ name: 'my-bookings' }" class="text-primary">View my bookings</router-link>
          </div>
        </div>
      </template>

      <!-- Error State -->
      <div v-else class="text-center q-py-xl">
        <q-icon name="mdi-alert-circle-outline" size="80px" color="negative" />
        <div class="text-h6 q-mt-lg">Booking not found</div>
        <div class="text-body2 text-grey-7 q-mt-sm">
          We couldn't find this booking. Please check your booking reference.
        </div>
        <q-btn color="primary" unelevated label="Back to home" class="q-mt-lg" :to="{ name: 'home' }" />
      </div>
    </div>

    <TicketDialog v-model="ticketDialog" :booking="booking" :passenger="selectedPassenger" />
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { copyToClipboard } from 'quasar';
import { useBookingStore } from '@/stores/booking';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { passengerService } from '@/services';
import TicketDialog from '@/components/TicketDialog.vue';
import type { Booking, Passenger } from '@/types';

const route = useRoute();
const bookingStore = useBookingStore();
const authStore = useAuthStore();
const notify = useNotificationStore();
const {
  formatCurrency,
  formatDate,
  formatTime,
  formatTimeRange,
  formatStatus,
  getStatusColor,
  getPassengerTypeColor,
  getPassengerTypeIcon,
} = useFormatters();

// State
const loading = ref(false);
const loadingMessage = ref('Confirming your payment...');
const checking = ref(false);
const booking = ref<Booking | null>(null);
const ticketDialog = ref(false);
const selectedPassenger = ref<Passenger | null>(null);

// Computed
const bookingReference = computed(() => route.params.reference as string);

const ticketPlaceholder = computed(() => {
  const status = booking.value?.status;
  if (status === 'confirmed') return 'Generating...';
  if (status === 'pending') return 'Issued after payment';
  return 'Not issued';
});

const isAwaitingPayment = computed(
  () => booking.value?.status === 'pending' && booking.value?.payment_status !== 'paid'
);

const headerState = computed(() => {
  const b = booking.value;
  if (!b) return { color: 'grey', icon: 'mdi-help', title: '', subtitle: '' };
  if (b.status === 'confirmed') {
    return {
      color: 'positive',
      icon: 'mdi-check',
      title: 'Booking Confirmed!',
      subtitle: `Your payment went through. A confirmation email is on its way to ${b.contact_email}.`,
    };
  }
  if (b.status === 'cancelled') {
    return { color: 'negative', icon: 'mdi-close', title: 'Booking Cancelled', subtitle: 'This booking has been cancelled.' };
  }
  if (b.status === 'expired' || b.payment_status === 'failed') {
    return {
      color: 'negative',
      icon: 'mdi-timer-off-outline',
      title: 'Payment Not Completed',
      subtitle: 'The reservation expired before payment was received. Please make a new booking.',
    };
  }
  return {
    color: 'warning',
    icon: 'mdi-clock-outline',
    title: 'Payment Pending',
    subtitle: 'We have your booking details but have not received the payment yet.',
  };
});

// Methods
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

async function copyReference() {
  if (!booking.value) return;
  try {
    await copyToClipboard(booking.value.booking_reference);
    notify.success('Booking reference copied');
  } catch {
    notify.error('Could not copy to clipboard');
  }
}

async function shareTicket(passenger: Passenger) {
  const text = `Ferry ticket for ${passenger.first_name} ${passenger.last_name}\nTicket: ${passenger.ticket?.ticket_number}\nBooking: ${booking.value?.booking_reference}`;
  if (navigator.share) {
    try {
      await navigator.share({ title: 'Ferry Ticket', text, url: window.location.href });
    } catch {
      // User cancelled the share sheet
    }
    return;
  }
  try {
    await copyToClipboard(text);
    notify.success('Ticket details copied to clipboard');
  } catch {
    notify.error('Could not copy to clipboard');
  }
}

function printTickets() {
  window.print();
}

function addToCalendar() {
  if (!booking.value?.schedule) return;

  const schedule = booking.value.schedule;
  const startDate = new Date(`${schedule.departure_date}T${schedule.departure_time}`);
  const endDate = new Date(`${schedule.departure_date}T${schedule.arrival_time}`);
  if (Number.isNaN(startDate.getTime()) || Number.isNaN(endDate.getTime())) return;

  // Handle next day arrival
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

async function refreshStatus() {
  checking.value = true;
  try {
    await passengerService.verifyPaymentStatus(bookingReference.value);
    booking.value = await passengerService.getBooking(bookingReference.value);
    if (booking.value.status === 'confirmed') {
      notify.success('Payment confirmed!');
      finishBooking();
    } else {
      notify.info('Payment has not been received yet');
    }
  } catch (error) {
    notify.apiError(error);
  } finally {
    checking.value = false;
  }
}

/** The booking is done, so the in-progress booking state must not leak into the next trip. */
function finishBooking() {
  if (booking.value) {
    bookingStore.setCurrentBooking(booking.value);
  }
  bookingStore.reset();
}

async function loadBooking() {
  if (!bookingReference.value) return;

  loading.value = true;
  try {
    // Verifying first lets the API confirm the booking if PayMongo already took the payment
    try {
      await passengerService.verifyPaymentStatus(bookingReference.value);
    } catch {
      // Verification is best effort; the booking itself tells us the state
    }

    loadingMessage.value = 'Loading your booking...';
    booking.value = await passengerService.getBooking(bookingReference.value);

    // Tickets are generated right after confirmation; poll briefly if they lag behind
    if (booking.value.status === 'confirmed' && booking.value.passengers?.some((p) => !p.ticket)) {
      await pollForTickets();
    }

    if (booking.value.status === 'confirmed') {
      finishBooking();
    }
  } catch (error) {
    notify.apiError(error, 'We could not load this booking');
  } finally {
    loading.value = false;
  }
}

async function pollForTickets(attempts = 3) {
  for (let i = 0; i < attempts; i++) {
    await new Promise((resolve) => setTimeout(resolve, 2000));
    try {
      booking.value = await passengerService.getBooking(bookingReference.value);
      if (booking.value.passengers?.every((p) => p.ticket)) break;
    } catch {
      // Ignore errors during polling
    }
  }
}

onMounted(() => {
  bookingStore.initialize();
  loadBooking();
});
</script>

<style lang="scss" scoped>
.reference-label {
  opacity: 0.8;
}

.ticket-card {
  transition: box-shadow 0.2s ease;

  @media (hover: hover) {
    &:hover {
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    }
  }
}
</style>
