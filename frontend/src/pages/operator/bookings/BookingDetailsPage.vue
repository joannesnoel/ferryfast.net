<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <q-btn flat icon="mdi-arrow-left" label="Back" :to="{ name: 'operator-bookings' }" class="q-mb-sm" />
        <h1 class="text-h4 q-mb-none">Booking {{ booking?.booking_reference }}</h1>
      </div>
      <div class="col-auto q-gutter-sm" v-if="booking">
        <q-btn
          v-if="booking.status === 'confirmed' || booking.status === 'pending'"
          outline
          color="negative"
          label="Cancel Booking"
          @click="showCancelDialog = true"
        />
        <q-btn
          v-if="booking.status === 'cancelled' && booking.payment_status === 'paid'"
          outline
          color="warning"
          label="Process Refund"
          @click="showRefundDialog = true"
        />
      </div>
    </div>

    <div class="row q-col-gutter-md" v-if="booking">
      <!-- Booking Info -->
      <div class="col-12 col-md-8">
        <q-card class="q-mb-md">
          <q-card-section>
            <div class="text-h6 q-mb-md">Booking Information</div>
            <div class="row q-col-gutter-md">
              <div class="col-6 col-sm-4">
                <div class="text-caption text-grey-7">Reference</div>
                <div class="text-body1 text-weight-medium">{{ booking.booking_reference }}</div>
              </div>
              <div class="col-6 col-sm-4">
                <div class="text-caption text-grey-7">Status</div>
                <q-badge :color="getStatusColor(booking.status)">{{ booking.status }}</q-badge>
              </div>
              <div class="col-6 col-sm-4">
                <div class="text-caption text-grey-7">Payment</div>
                <q-badge :color="getPaymentStatusColor(booking.payment_status)">{{ booking.payment_status }}</q-badge>
              </div>
              <div class="col-6 col-sm-4">
                <div class="text-caption text-grey-7">Created</div>
                <div class="text-body2">{{ formatDate(booking.created_at) }}</div>
              </div>
              <div class="col-6 col-sm-4">
                <div class="text-caption text-grey-7">Confirmed</div>
                <div class="text-body2">{{ booking.confirmed_at ? formatDate(booking.confirmed_at) : 'N/A' }}</div>
              </div>
              <div class="col-6 col-sm-4">
                <div class="text-caption text-grey-7">Passengers</div>
                <div class="text-body2">{{ booking.total_passengers }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Schedule Info -->
        <q-card class="q-mb-md" v-if="booking.schedule">
          <q-card-section>
            <div class="text-h6 q-mb-md">Schedule Details</div>
            <div class="row q-col-gutter-md">
              <div class="col-12 col-sm-6">
                <div class="text-caption text-grey-7">Route</div>
                <div class="text-body1">
                  {{ booking.schedule.route?.origin_port?.name }} →
                  {{ booking.schedule.route?.destination_port?.name }}
                </div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey-7">Date</div>
                <div class="text-body1">{{ booking.schedule.departure_date }}</div>
              </div>
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey-7">Time</div>
                <div class="text-body1">{{ booking.schedule.departure_time }}</div>
              </div>
              <div class="col-12 col-sm-6">
                <div class="text-caption text-grey-7">Vessel</div>
                <div class="text-body1">{{ booking.schedule.vessel?.name }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Passengers -->
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">Passengers</div>
          </q-card-section>
          <q-table
            :rows="booking.passengers"
            :columns="passengerColumns"
            row-key="id"
            flat
            hide-pagination
            :pagination="{ rowsPerPage: 0 }"
          >
            <template #body-cell-type="props">
              <q-td :props="props">
                <q-badge :color="getPassengerTypeColor(props.value)">
                  {{ props.value }}
                </q-badge>
              </q-td>
            </template>
            <template #body-cell-boarding_status="props">
              <q-td :props="props">
                <q-badge :color="getBoardingStatusColor(props.value)">
                  {{ formatBoardingStatus(props.value) }}
                </q-badge>
              </q-td>
            </template>
          </q-table>
        </q-card>
      </div>

      <!-- Sidebar -->
      <div class="col-12 col-md-4">
        <!-- Contact Info -->
        <q-card class="q-mb-md">
          <q-card-section>
            <div class="text-h6 q-mb-md">Contact Information</div>
            <div class="q-gutter-sm">
              <div>
                <q-icon name="mdi-account" class="q-mr-sm" />
                {{ booking.contact_name }}
              </div>
              <div>
                <q-icon name="mdi-email" class="q-mr-sm" />
                {{ booking.contact_email }}
              </div>
              <div>
                <q-icon name="mdi-phone" class="q-mr-sm" />
                {{ booking.contact_phone }}
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Check-in Summary -->
        <q-card class="q-mb-md" v-if="booking.status === 'confirmed' && checkInSummary">
          <q-card-section>
            <div class="text-h6 q-mb-md">Check-in Status</div>
            <div class="row items-center q-gutter-md">
              <div class="col text-center">
                <div class="text-h4" :class="checkInSummary.checked_in === checkInSummary.total ? 'text-positive' : 'text-warning'">
                  {{ checkInSummary.checked_in }}/{{ checkInSummary.total }}
                </div>
                <div class="text-caption text-grey-6">Passengers Checked In</div>
              </div>
            </div>
            <q-linear-progress
              :value="checkInSummary.total > 0 ? checkInSummary.checked_in / checkInSummary.total : 0"
              :color="checkInSummary.checked_in === checkInSummary.total ? 'positive' : 'warning'"
              class="q-mt-md"
              size="8px"
              rounded
            />
          </q-card-section>
        </q-card>

        <!-- Payment Summary -->
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">Payment Summary</div>
            <q-list dense>
              <q-item>
                <q-item-section>Subtotal</q-item-section>
                <q-item-section side>{{ formatCurrency(booking.subtotal) }}</q-item-section>
              </q-item>
              <q-item v-if="booking.discount_amount > 0">
                <q-item-section>Discount</q-item-section>
                <q-item-section side class="text-negative">-{{ formatCurrency(booking.discount_amount) }}</q-item-section>
              </q-item>
              <q-item>
                <q-item-section>Platform Fee</q-item-section>
                <q-item-section side>{{ formatCurrency(booking.platform_fee) }}</q-item-section>
              </q-item>
              <q-separator />
              <q-item>
                <q-item-section class="text-weight-bold">Total</q-item-section>
                <q-item-section side class="text-weight-bold text-h6">
                  {{ formatCurrency(booking.total_amount) }}
                </q-item-section>
              </q-item>
            </q-list>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Cancel Dialog -->
    <q-dialog v-model="showCancelDialog">
      <q-card style="min-width: 400px">
        <q-card-section>
          <div class="text-h6">Cancel Booking</div>
        </q-card-section>
        <q-card-section>
          <q-input
            v-model="cancelReason"
            label="Cancellation Reason"
            outlined
            type="textarea"
            rows="3"
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn color="negative" label="Confirm Cancellation" @click="cancelBooking" :loading="cancelling" />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Refund Dialog -->
    <q-dialog v-model="showRefundDialog">
      <q-card style="min-width: 400px">
        <q-card-section>
          <div class="text-h6">Process Refund</div>
        </q-card-section>
        <q-card-section>
          <q-input
            v-model.number="refundAmount"
            label="Refund Amount"
            outlined
            type="number"
            prefix="PHP"
            :max="booking?.total_amount"
          />
          <div class="text-caption text-grey-6 q-mt-sm">
            Maximum refund: {{ formatCurrency(booking?.total_amount || 0) }}
          </div>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn color="warning" label="Process Refund" @click="processRefund" :loading="refunding" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import type { Booking } from '@/types';

const route = useRoute();
const router = useRouter();
const notify = useNotificationStore();

const loading = ref(false);
const booking = ref<Booking | null>(null);
const showCancelDialog = ref(false);
const showRefundDialog = ref(false);
const cancelReason = ref('');
const refundAmount = ref(0);
const cancelling = ref(false);
const refunding = ref(false);

const bookingId = computed(() => Number(route.params.id));

const checkInSummary = computed(() => {
  if (!booking.value?.passengers) return null;
  const passengers = booking.value.passengers;
  const checkedIn = passengers.filter((p: { boarding_status: string }) => p.boarding_status === 'checked_in').length;
  return {
    total: passengers.length,
    checked_in: checkedIn,
    pending: passengers.length - checkedIn,
  };
});

const passengerColumns = [
  { name: 'name', label: 'Name', field: (row: { first_name: string; last_name: string }) => `${row.first_name} ${row.last_name}`, align: 'left' as const },
  { name: 'type', label: 'Type', field: 'type', align: 'center' as const },
  { name: 'class', label: 'Class', field: (row: { accommodation_class?: { name: string } }) => row.accommodation_class?.name, align: 'left' as const },
  { name: 'ticket', label: 'Ticket', field: (row: { ticket?: { ticket_number: string } }) => row.ticket?.ticket_number || 'N/A', align: 'left' as const },
  { name: 'boarding_status', label: 'Status', field: 'boarding_status', align: 'center' as const },
];

function formatCurrency(amount: number) {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
  }).format(amount);
}

function formatDate(date: string) {
  return new Date(date).toLocaleString('en-PH', {
    dateStyle: 'medium',
    timeStyle: 'short',
  });
}

function getStatusColor(status: string) {
  const colors: Record<string, string> = {
    pending: 'warning',
    confirmed: 'positive',
    cancelled: 'negative',
    completed: 'info',
    expired: 'grey',
  };
  return colors[status] || 'grey';
}

function getPaymentStatusColor(status: string) {
  const colors: Record<string, string> = {
    pending: 'warning',
    paid: 'positive',
    refunded: 'info',
    failed: 'negative',
  };
  return colors[status] || 'grey';
}

function getPassengerTypeColor(type: string) {
  const colors: Record<string, string> = {
    adult: 'primary',
    child: 'info',
    infant: 'orange',
  };
  return colors[type] || 'grey';
}

function getBoardingStatusColor(status: string) {
  const colors: Record<string, string> = {
    pending: 'warning',
    checked_in: 'positive',
    boarded: 'info',
    no_show: 'negative',
  };
  return colors[status] || 'grey';
}

function formatBoardingStatus(status: string) {
  const labels: Record<string, string> = {
    pending: 'Pending',
    checked_in: 'Checked In',
    boarded: 'Boarded',
    no_show: 'No Show',
  };
  return labels[status] || status;
}

async function loadBooking() {
  loading.value = true;
  try {
    booking.value = await operatorService.getBooking(bookingId.value);
    refundAmount.value = booking.value.total_amount;
  } catch (error) {
    notify.apiError(error);
    router.push({ name: 'operator-bookings' });
  } finally {
    loading.value = false;
  }
}

async function cancelBooking() {
  cancelling.value = true;
  try {
    await operatorService.cancelBooking(bookingId.value, cancelReason.value);
    notify.success('Booking cancelled successfully');
    showCancelDialog.value = false;
    await loadBooking();
  } catch (error) {
    notify.apiError(error);
  } finally {
    cancelling.value = false;
  }
}

async function processRefund() {
  refunding.value = true;
  try {
    await operatorService.refundBooking(bookingId.value, refundAmount.value);
    notify.success('Refund processed successfully');
    showRefundDialog.value = false;
    await loadBooking();
  } catch (error) {
    notify.apiError(error);
  } finally {
    refunding.value = false;
  }
}

onMounted(() => {
  loadBooking();
});
</script>
