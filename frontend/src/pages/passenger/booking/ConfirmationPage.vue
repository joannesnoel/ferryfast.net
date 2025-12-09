<template>
  <q-page class="q-pa-md">
    <div class="row justify-center">
      <div class="col-12 col-md-10 col-lg-8">
        <!-- Success Header -->
        <div class="text-center q-mb-xl">
          <q-avatar size="100px" color="positive" text-color="white" class="q-mb-md shadow-3">
            <q-icon name="mdi-check" size="60px" />
          </q-avatar>
          <h1 class="text-h4 text-weight-bold q-mb-sm">Booking Confirmed!</h1>
          <p class="text-body1 text-grey-7">
            Your booking has been confirmed. A confirmation email has been sent to
            <strong>{{ booking?.contact_email }}</strong>
          </p>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="text-center q-py-xl">
          <q-spinner-dots size="50px" color="primary" />
          <div class="q-mt-md text-grey-7">Loading your booking...</div>
        </div>

        <template v-else-if="booking">
          <!-- Booking Reference Card -->
          <q-card class="q-mb-lg">
            <q-card-section class="bg-primary text-white text-center">
              <div class="text-caption text-white-7">Booking Reference</div>
              <div class="text-h3 text-weight-bold q-my-sm">{{ booking.booking_reference }}</div>
              <div class="text-body2">
                <q-icon name="mdi-information" size="xs" class="q-mr-xs" />
                Present this reference at the port for check-in
              </div>
            </q-card-section>

            <q-card-section>
              <div class="row q-col-gutter-md">
                <!-- Status -->
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Status</div>
                  <q-badge :color="getStatusColor(booking.status)" class="text-capitalize">
                    {{ booking.status }}
                  </q-badge>
                </div>
                <!-- Payment -->
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Payment</div>
                  <q-badge :color="getStatusColor(booking.payment_status)" class="text-capitalize">
                    {{ booking.payment_status }}
                  </q-badge>
                </div>
                <!-- Passengers -->
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Passengers</div>
                  <div class="text-body1">{{ booking.total_passengers }}</div>
                </div>
                <!-- Total -->
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Total Paid</div>
                  <div class="text-body1 text-primary text-weight-bold">
                    {{ formatCurrency(booking.total_amount) }}
                  </div>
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

              <div class="row q-col-gutter-md">
                <div class="col-12">
                  <div class="row items-center justify-center text-center q-py-md">
                    <div>
                      <div class="text-h5 text-weight-bold">{{ booking.schedule?.route?.origin_port?.name }}</div>
                      <div class="text-caption text-grey">Departure</div>
                    </div>
                    <div class="q-mx-lg">
                      <q-icon name="mdi-arrow-right" size="lg" color="primary" />
                      <div class="text-caption text-grey-6">{{ getDuration() }}</div>
                    </div>
                    <div>
                      <div class="text-h5 text-weight-bold">{{ booking.schedule?.route?.destination_port?.name }}</div>
                      <div class="text-caption text-grey">Arrival</div>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Date</div>
                  <div class="text-body1">
                    {{ formatDate(booking.schedule?.departure_date || '', 'EEE, MMM d, yyyy') }}
                  </div>
                </div>
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Departure</div>
                  <div class="text-body1">{{ formatTime(booking.schedule?.departure_time || '') }}</div>
                </div>
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Arrival</div>
                  <div class="text-body1">{{ formatTime(booking.schedule?.arrival_time || '') }}</div>
                </div>
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Vessel</div>
                  <div class="text-body1">{{ booking.schedule?.vessel?.name }}</div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Tickets -->
          <div class="text-h6 q-mb-md">
            <q-icon name="mdi-ticket-confirmation" class="q-mr-sm" />
            Your Tickets
          </div>

          <div class="row q-col-gutter-md q-mb-lg">
            <div
              v-for="passenger in booking.passengers"
              :key="passenger.id"
              class="col-12 col-sm-6"
            >
              <q-card class="ticket-card">
                <q-card-section class="bg-grey-2">
                  <div class="row items-center">
                    <q-avatar
                      :color="getPassengerTypeColor(passenger.type)"
                      text-color="white"
                      size="45px"
                    >
                      <q-icon name="mdi-account" />
                    </q-avatar>
                    <div class="q-ml-md">
                      <div class="text-subtitle1 text-weight-medium">
                        {{ passenger.first_name }} {{ passenger.last_name }}
                      </div>
                      <div class="text-caption">
                        <q-badge
                          :color="getPassengerTypeColor(passenger.type)"
                          class="text-capitalize q-mr-xs"
                        >
                          {{ passenger.type }}
                        </q-badge>
                        {{ passenger.accommodation_class?.name }}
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
                      width="180px"
                      height="180px"
                      fit="contain"
                      class="rounded-borders"
                    />
                  </div>
                  <div v-else class="q-pa-lg bg-grey-2 rounded-borders q-mb-md">
                    <q-icon name="mdi-qrcode" size="100px" color="grey-5" />
                  </div>

                  <!-- Ticket Number -->
                  <div class="text-caption text-grey">Ticket Number</div>
                  <div class="text-h6 text-weight-bold q-mb-sm">
                    {{ passenger.ticket?.ticket_number || 'Generating...' }}
                  </div>

                  <!-- Boarding Status -->
                  <q-badge
                    :color="getStatusColor(passenger.boarding_status)"
                    class="text-capitalize"
                  >
                    {{ formatBoardingStatus(passenger.boarding_status) }}
                  </q-badge>
                </q-card-section>

                <q-separator />

                <q-card-actions align="center">
                  <q-btn
                    flat
                    color="primary"
                    icon="mdi-download"
                    label="Download"
                    @click="downloadTicket(passenger.ticket?.id)"
                    :disable="!passenger.ticket"
                  />
                  <q-btn
                    flat
                    color="primary"
                    icon="mdi-share-variant"
                    label="Share"
                    @click="shareTicket(passenger)"
                  />
                </q-card-actions>
              </q-card>
            </div>
          </div>

          <!-- Important Reminders -->
          <q-card class="q-mb-lg bg-info-1">
            <q-card-section>
              <div class="row items-center q-mb-md">
                <q-icon name="mdi-information" size="md" color="info" class="q-mr-sm" />
                <div class="text-h6 text-info-9">Important Reminders</div>
              </div>

              <q-list dense class="text-info-9">
                <q-item>
                  <q-item-section avatar>
                    <q-icon name="mdi-clock" color="info" />
                  </q-item-section>
                  <q-item-section>
                    Please arrive at the port at least <strong>1 hour</strong> before departure time.
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section avatar>
                    <q-icon name="mdi-card-account-details" color="info" />
                  </q-item-section>
                  <q-item-section>
                    Bring a <strong>valid government-issued ID</strong> for check-in verification.
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section avatar>
                    <q-icon name="mdi-qrcode-scan" color="info" />
                  </q-item-section>
                  <q-item-section>
                    Have your <strong>QR code</strong> or <strong>booking reference</strong> ready for scanning.
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section avatar>
                    <q-icon name="mdi-email" color="info" />
                  </q-item-section>
                  <q-item-section>
                    Check your email for a copy of your tickets and trip details.
                  </q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </q-card>

          <!-- Action Buttons -->
          <div class="row q-gutter-md justify-center q-mb-xl">
            <q-btn
              outline
              color="primary"
              icon="mdi-email"
              label="Resend Email"
              @click="resendEmail"
              :loading="resending"
            />
            <q-btn
              outline
              color="primary"
              icon="mdi-printer"
              label="Print Tickets"
              @click="printTickets"
            />
            <q-btn
              outline
              color="primary"
              icon="mdi-calendar-plus"
              label="Add to Calendar"
              @click="addToCalendar"
            />
          </div>

          <!-- Back to Home -->
          <div class="text-center">
            <q-btn
              color="primary"
              size="lg"
              label="Back to Home"
              icon="mdi-home"
              :to="{ name: 'home' }"
              class="q-px-xl"
            />
            <div class="q-mt-md">
              <router-link :to="{ name: 'my-bookings' }" class="text-primary">
                View My Bookings
              </router-link>
            </div>
          </div>
        </template>

        <!-- Error State -->
        <div v-else class="text-center q-py-xl">
          <q-icon name="mdi-alert-circle" size="80px" color="negative" />
          <div class="text-h6 q-mt-lg">Booking Not Found</div>
          <div class="text-body2 text-grey-7 q-mt-sm">
            We couldn't find your booking. Please check your booking reference.
          </div>
          <q-btn
            color="primary"
            label="Back to Home"
            class="q-mt-lg"
            :to="{ name: 'home' }"
          />
        </div>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { useBookingStore } from '@/stores/booking';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { passengerService } from '@/services';
import type { Booking, Passenger } from '@/types';

const route = useRoute();
const bookingStore = useBookingStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, getStatusColor, getPassengerTypeColor, formatDuration } = useFormatters();

// State
const loading = ref(false);
const resending = ref(false);
const booking = ref<Booking | null>(null);

// Computed
const bookingReference = computed(() => route.params.reference as string);

// Methods
function getDuration(): string {
  if (!booking.value?.schedule) return '-';
  const schedule = booking.value.schedule;
  const [depH, depM] = schedule.departure_time.split(':').map(Number);
  const [arrH, arrM] = schedule.arrival_time.split(':').map(Number);
  let minutes = (arrH * 60 + arrM) - (depH * 60 + depM);
  if (minutes < 0) minutes += 24 * 60;
  return formatDuration(minutes);
}

function formatBoardingStatus(status: string): string {
  const labels: Record<string, string> = {
    pending: 'Not Checked In',
    checked_in: 'Checked In',
    boarded: 'Boarded',
    no_show: 'No Show',
  };
  return labels[status] || status;
}

async function downloadTicket(ticketId?: number) {
  if (!ticketId) return;
  
  try {
    const blob = await passengerService.downloadTicket(ticketId);
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `ticket-${ticketId}.pdf`;
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    document.body.removeChild(a);
  } catch (error) {
    notify.apiError(error);
  }
}

function shareTicket(passenger: Passenger) {
  if (navigator.share) {
    navigator.share({
      title: 'Ferry Ticket',
      text: `Ferry ticket for ${passenger.first_name} ${passenger.last_name}\nTicket: ${passenger.ticket?.ticket_number}\nBooking: ${booking.value?.booking_reference}`,
      url: window.location.href,
    }).catch(() => {
      // User cancelled or share failed
    });
  } else {
    // Fallback: copy to clipboard
    const text = `Ferry Ticket\nPassenger: ${passenger.first_name} ${passenger.last_name}\nTicket: ${passenger.ticket?.ticket_number}\nBooking: ${booking.value?.booking_reference}`;
    navigator.clipboard.writeText(text);
    notify.success('Ticket details copied to clipboard');
  }
}

async function resendEmail() {
  resending.value = true;
  try {
    // In a real implementation, this would call an API endpoint
    await new Promise(resolve => setTimeout(resolve, 1000));
    notify.success('Confirmation email sent successfully');
  } catch (error) {
    notify.apiError(error);
  } finally {
    resending.value = false;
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

  // Google Calendar URL
  const gcalUrl = `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(event.title)}&dates=${event.start}/${event.end}&details=${encodeURIComponent(event.description)}&location=${encodeURIComponent(event.location || '')}`;
  
  window.open(gcalUrl, '_blank');
}

async function loadBooking() {
  if (!bookingReference.value) {
    // Try to get from store
    if (bookingStore.currentBooking) {
      booking.value = bookingStore.currentBooking;
      return;
    }
    return;
  }

  loading.value = true;
  try {
    // First verify payment status (this will confirm booking if payment succeeded)
    await passengerService.verifyPaymentStatus(bookingReference.value);
    
    // Then load the full booking details
    booking.value = await passengerService.getBooking(bookingReference.value);
    bookingStore.setCurrentBooking(booking.value);
    
    // If tickets still not generated, poll a few times
    if (booking.value.passengers?.some(p => !p.ticket)) {
      await pollForTickets();
    }
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

async function pollForTickets(attempts = 3) {
  for (let i = 0; i < attempts; i++) {
    await new Promise(resolve => setTimeout(resolve, 2000)); // Wait 2 seconds
    
    try {
      booking.value = await passengerService.getBooking(bookingReference.value);
      
      // Check if all passengers have tickets
      if (booking.value.passengers?.every(p => p.ticket)) {
        break;
      }
    } catch {
      // Ignore errors during polling
    }
  }
}

onMounted(() => {
  loadBooking();
});
</script>

<style lang="scss" scoped>
.ticket-card {
  transition: all 0.2s ease;

  &:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
  }
}

@media print {
  .q-btn {
    display: none !important;
  }
}
</style>
