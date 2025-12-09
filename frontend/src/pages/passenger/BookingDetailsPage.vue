<template>
  <q-page class="q-pa-md">
    <div class="row justify-center">
      <div class="col-12 col-md-10 col-lg-8">
        <!-- Back Navigation -->
        <div class="q-mb-md">
          <q-btn
            flat
            color="primary"
            icon="mdi-arrow-left"
            label="Back to My Bookings"
            :to="{ name: 'my-bookings' }"
          />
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
              <div class="row items-center justify-between">
                <div>
                  <div class="text-caption text-white-7">Booking Reference</div>
                  <div class="text-h4 text-weight-bold">{{ booking.booking_reference }}</div>
                </div>
                <div class="text-right">
                  <q-badge :color="getStatusBadgeColor(booking.status)" class="text-capitalize q-mr-xs" size="lg">
                    {{ formatStatus(booking.status) }}
                  </q-badge>
                  <q-badge :color="getPaymentBadgeColor(booking.payment_status)" class="text-capitalize" size="lg">
                    {{ formatPaymentStatus(booking.payment_status) }}
                  </q-badge>
                </div>
              </div>
            </q-card-section>

            <q-card-section>
              <div class="row q-col-gutter-md">
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Booked On</div>
                  <div class="text-body1">{{ formatDate(booking.created_at, 'MMM d, yyyy') }}</div>
                </div>
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Passengers</div>
                  <div class="text-body1">{{ booking.total_passengers }}</div>
                </div>
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Payment Method</div>
                  <div class="text-body1 text-capitalize">{{ booking.payment_method || 'N/A' }}</div>
                </div>
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">Total Amount</div>
                  <div class="text-body1 text-weight-bold text-primary">{{ formatCurrency(booking.total_amount) }}</div>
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

              <!-- Route Display -->
              <div class="row items-center justify-center text-center q-py-lg bg-grey-1 rounded-borders q-mb-md">
                <div>
                  <div class="text-h5 text-weight-bold">{{ booking.schedule?.route?.origin_port?.name }}</div>
                  <div class="text-caption text-grey">{{ booking.schedule?.route?.origin_port?.city }}</div>
                </div>
                <div class="q-mx-xl">
                  <q-icon name="mdi-arrow-right" size="lg" color="primary" />
                  <div class="text-caption text-grey-6">{{ getDuration() }}</div>
                </div>
                <div>
                  <div class="text-h5 text-weight-bold">{{ booking.schedule?.route?.destination_port?.name }}</div>
                  <div class="text-caption text-grey">{{ booking.schedule?.route?.destination_port?.city }}</div>
                </div>
              </div>

              <div class="row q-col-gutter-md">
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">
                    <q-icon name="mdi-calendar" size="xs" class="q-mr-xs" />
                    Date
                  </div>
                  <div class="text-body1">{{ formatDate(booking.schedule?.departure_date || '', 'EEE, MMM d, yyyy') }}</div>
                </div>
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">
                    <q-icon name="mdi-clock-start" size="xs" class="q-mr-xs" />
                    Departure
                  </div>
                  <div class="text-body1">{{ formatTime(booking.schedule?.departure_time || '') }}</div>
                </div>
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">
                    <q-icon name="mdi-clock-end" size="xs" class="q-mr-xs" />
                    Arrival
                  </div>
                  <div class="text-body1">{{ formatTime(booking.schedule?.arrival_time || '') }}</div>
                </div>
                <div class="col-6 col-sm-3">
                  <div class="text-caption text-grey">
                    <q-icon name="mdi-ferry" size="xs" class="q-mr-xs" />
                    Vessel
                  </div>
                  <div class="text-body1">{{ booking.schedule?.vessel?.name }}</div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Contact Information -->
          <q-card class="q-mb-lg">
            <q-card-section>
              <div class="row items-center q-mb-md">
                <q-icon name="mdi-account-box" size="md" color="primary" class="q-mr-sm" />
                <div class="text-h6">Contact Information</div>
              </div>

              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-4">
                  <div class="text-caption text-grey">Name</div>
                  <div class="text-body1">{{ booking.contact_name }}</div>
                </div>
                <div class="col-12 col-sm-4">
                  <div class="text-caption text-grey">Email</div>
                  <div class="text-body1">{{ booking.contact_email }}</div>
                </div>
                <div class="col-12 col-sm-4">
                  <div class="text-caption text-grey">Phone</div>
                  <div class="text-body1">{{ booking.contact_phone }}</div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Passengers & Tickets -->
          <div class="text-h6 q-mb-md">
            <q-icon name="mdi-account-group" class="q-mr-sm" />
            Passengers & Tickets
          </div>

          <div class="row q-col-gutter-md q-mb-lg">
            <div
              v-for="(passenger, index) in booking.passengers"
              :key="passenger.id"
              class="col-12 col-sm-6"
            >
              <q-card class="passenger-card">
                <q-card-section class="bg-grey-2">
                  <div class="row items-center">
                    <q-avatar
                      :color="getPassengerTypeColor(passenger.type)"
                      text-color="white"
                      size="45px"
                    >
                      {{ index + 1 }}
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
                        <span class="text-grey-7">{{ passenger.accommodation_class?.name }}</span>
                      </div>
                    </div>
                  </div>
                </q-card-section>

                <q-separator />

                <q-card-section>
                  <div class="row q-col-gutter-sm text-body2">
                    <div class="col-6">
                      <div class="text-caption text-grey">Gender</div>
                      <div class="text-capitalize">{{ passenger.gender || 'N/A' }}</div>
                    </div>
                    <div class="col-6">
                      <div class="text-caption text-grey">Age</div>
                      <div>{{ passenger.age_at_travel || 'N/A' }}</div>
                    </div>
                    <div class="col-6">
                      <div class="text-caption text-grey">Fare</div>
                      <div class="text-weight-medium">{{ formatCurrency(passenger.fare_amount) }}</div>
                    </div>
                    <div class="col-6">
                      <div class="text-caption text-grey">Boarding</div>
                      <q-badge :color="getBoardingStatusColor(passenger.boarding_status)" class="text-capitalize">
                        {{ formatBoardingStatus(passenger.boarding_status) }}
                      </q-badge>
                    </div>
                  </div>
                </q-card-section>

                <!-- Ticket Info -->
                <q-separator v-if="passenger.ticket" />

                <q-card-section v-if="passenger.ticket" class="text-center">
                  <!-- QR Code -->
                  <div v-if="passenger.ticket.qr_code_url" class="q-mb-sm">
                    <q-img
                      :src="passenger.ticket.qr_code_url"
                      width="120px"
                      height="120px"
                      fit="contain"
                      class="rounded-borders"
                    />
                  </div>
                  <div v-else class="q-pa-md bg-grey-2 rounded-borders q-mb-sm" style="display: inline-block">
                    <q-icon name="mdi-qrcode" size="80px" color="grey-5" />
                  </div>

                  <div class="text-caption text-grey">Ticket Number</div>
                  <div class="text-body1 text-weight-bold">{{ passenger.ticket.ticket_number }}</div>
                </q-card-section>

                <q-separator v-if="passenger.ticket" />

                <q-card-actions v-if="passenger.ticket" align="center">
                  <q-btn
                    flat
                    dense
                    color="primary"
                    icon="mdi-download"
                    label="Download"
                    @click="downloadTicket(passenger.ticket.id)"
                  />
                </q-card-actions>
              </q-card>
            </div>
          </div>

          <!-- Fare Breakdown -->
          <q-card class="q-mb-lg">
            <q-card-section>
              <div class="row items-center q-mb-md">
                <q-icon name="mdi-receipt" size="md" color="primary" class="q-mr-sm" />
                <div class="text-h6">Fare Breakdown</div>
              </div>

              <q-list dense>
                <q-item v-for="passenger in booking.passengers" :key="`fare-${passenger.id}`">
                  <q-item-section>
                    <q-item-label>
                      {{ passenger.first_name }} {{ passenger.last_name }}
                      <span class="text-grey-7">({{ passenger.type }}, {{ passenger.accommodation_class?.name }})</span>
                    </q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <q-item-label>{{ formatCurrency(passenger.fare_amount) }}</q-item-label>
                  </q-item-section>
                </q-item>

                <q-separator spaced />

                <q-item>
                  <q-item-section>
                    <q-item-label>Subtotal</q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <q-item-label>{{ formatCurrency(booking.subtotal) }}</q-item-label>
                  </q-item-section>
                </q-item>

                <q-item v-if="booking.discount_amount > 0">
                  <q-item-section>
                    <q-item-label class="text-positive">Discount</q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <q-item-label class="text-positive">-{{ formatCurrency(booking.discount_amount) }}</q-item-label>
                  </q-item-section>
                </q-item>

                <q-item>
                  <q-item-section>
                    <q-item-label>Platform Fee</q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <q-item-label>{{ formatCurrency(booking.platform_fee) }}</q-item-label>
                  </q-item-section>
                </q-item>

                <q-separator spaced />

                <q-item>
                  <q-item-section>
                    <q-item-label class="text-weight-bold text-h6">Total</q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <q-item-label class="text-weight-bold text-h6 text-primary">
                      {{ formatCurrency(booking.total_amount) }}
                    </q-item-label>
                  </q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </q-card>

          <!-- Important Reminders (for upcoming trips) -->
          <q-card v-if="isUpcoming && booking.status === 'confirmed'" class="q-mb-lg bg-info-1">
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
              </q-list>
            </q-card-section>
          </q-card>

          <!-- Actions -->
          <div class="row q-gutter-md justify-center q-mb-xl">
            <q-btn
              v-if="booking.status === 'confirmed'"
              outline
              color="primary"
              icon="mdi-printer"
              label="Print"
              @click="printPage"
            />
            <q-btn
              v-if="booking.status === 'confirmed'"
              outline
              color="primary"
              icon="mdi-calendar-plus"
              label="Add to Calendar"
              @click="addToCalendar"
            />
            <q-btn
              v-if="canCancel"
              outline
              color="negative"
              icon="mdi-cancel"
              label="Cancel Booking"
              @click="confirmCancel"
            />
          </div>
        </template>

        <!-- Error State -->
        <div v-else class="text-center q-py-xl">
          <q-icon name="mdi-alert-circle" size="80px" color="negative" />
          <div class="text-h6 q-mt-lg">Booking Not Found</div>
          <div class="text-body2 text-grey-7 q-mt-sm">
            We couldn't find this booking. Please check the reference and try again.
          </div>
          <q-btn
            color="primary"
            label="Back to My Bookings"
            class="q-mt-lg"
            :to="{ name: 'my-bookings' }"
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
            This action cannot be undone. Refunds may take 5-7 business days to process.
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
import { useRoute, useRouter } from 'vue-router';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { passengerService } from '@/services';
import type { Booking } from '@/types';

const route = useRoute();
const router = useRouter();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, getStatusColor, getPassengerTypeColor, formatDuration } = useFormatters();

// State
const loading = ref(false);
const booking = ref<Booking | null>(null);

const cancelDialog = reactive({
  show: false,
  reason: '',
  loading: false,
});

// Computed
const bookingReference = computed(() => route.params.reference as string);

const isUpcoming = computed(() => {
  if (!booking.value?.schedule?.departure_date) return false;
  const departure = new Date(booking.value.schedule.departure_date);
  return departure >= new Date();
});

const canCancel = computed(() => {
  if (!booking.value) return false;
  if (booking.value.status !== 'confirmed' && booking.value.status !== 'pending') return false;

  // Check if departure is in the future
  const now = new Date();
  const departure = new Date(`${booking.value.schedule?.departure_date}T${booking.value.schedule?.departure_time}`);

  // Allow cancellation up to 4 hours before departure
  const fourHoursMs = 4 * 60 * 60 * 1000;
  return departure.getTime() - now.getTime() > fourHoursMs;
});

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

function getStatusBadgeColor(status: string): string {
  return status === 'confirmed' ? 'white' : getStatusColor(status);
}

function getPaymentBadgeColor(status: string): string {
  const colors: Record<string, string> = {
    pending: 'warning',
    paid: 'white',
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

function getBoardingStatusColor(status: string): string {
  const colors: Record<string, string> = {
    pending: 'grey',
    checked_in: 'info',
    boarded: 'positive',
    no_show: 'negative',
  };
  return colors[status] || 'grey';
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

async function downloadTicket(ticketId: number) {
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

function printPage() {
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

function confirmCancel() {
  cancelDialog.reason = '';
  cancelDialog.show = true;
}

async function cancelBooking() {
  if (!booking.value) return;

  cancelDialog.loading = true;
  try {
    await passengerService.cancelBooking(
      booking.value.booking_reference,
      cancelDialog.reason || undefined
    );
    notify.success('Booking cancelled successfully');
    cancelDialog.show = false;
    // Reload booking to get updated status
    await loadBooking();
  } catch (error) {
    notify.apiError(error);
  } finally {
    cancelDialog.loading = false;
  }
}

async function loadBooking() {
  if (!bookingReference.value) {
    router.push({ name: 'my-bookings' });
    return;
  }

  loading.value = true;
  try {
    booking.value = await passengerService.getBooking(bookingReference.value);
  } catch (error) {
    notify.apiError(error);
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
.passenger-card {
  transition: all 0.2s ease;

  &:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  }
}

@media print {
  .q-btn {
    display: none !important;
  }
}
</style>
