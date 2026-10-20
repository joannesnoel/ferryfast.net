<template>
  <q-dialog :model-value="modelValue" @update:model-value="emit('update:modelValue', $event)">
    <q-card class="ticket-dialog" style="width: 420px; max-width: 100%">
      <q-card-section class="row items-center q-pb-none no-print">
        <div class="text-h6">E-Ticket</div>
        <q-space />
        <q-btn icon="mdi-close" flat round dense v-close-popup aria-label="Close" />
      </q-card-section>

      <q-card-section v-if="passenger && booking" class="ticket-body">
        <div class="ticket-head bg-primary text-white q-pa-md rounded-borders">
          <div class="row items-center no-wrap">
            <q-icon name="mdi-ferry" size="28px" class="q-mr-sm" />
            <div class="col">
              <div class="text-subtitle1 text-weight-bold ellipsis">
                {{ booking.schedule?.route?.origin_port?.name }}
                <q-icon name="mdi-arrow-right" size="xs" class="q-mx-xs" />
                {{ booking.schedule?.route?.destination_port?.name }}
              </div>
              <div class="text-caption">
                {{ formatDate(booking.schedule?.departure_date, 'EEE, MMM d, yyyy') }}
                · {{ formatTime(booking.schedule?.departure_time) }}
                · {{ booking.schedule?.vessel?.name }}
              </div>
            </div>
          </div>
        </div>

        <div class="text-center q-py-md">
          <q-img
            v-if="passenger.ticket?.qr_code_url"
            :src="passenger.ticket.qr_code_url"
            width="200px"
            height="200px"
            fit="contain"
            class="rounded-borders"
          >
            <template #error>
              <div class="absolute-full flex flex-center bg-grey-2 text-grey-6 text-caption">QR unavailable</div>
            </template>
          </q-img>
          <div v-else class="q-pa-lg bg-grey-2 rounded-borders inline-block">
            <q-icon name="mdi-qrcode" size="100px" color="grey-5" />
          </div>
          <div class="text-caption text-grey q-mt-sm">Ticket Number</div>
          <div class="text-h6 text-weight-bold">{{ passenger.ticket?.ticket_number || 'Pending' }}</div>
        </div>

        <q-separator />

        <div class="row q-col-gutter-sm q-pt-md text-body2">
          <div class="col-7">
            <div class="text-caption text-grey">Passenger</div>
            <div class="text-weight-medium">{{ passenger.first_name }} {{ passenger.last_name }}</div>
          </div>
          <div class="col-5">
            <div class="text-caption text-grey">Type</div>
            <div class="text-capitalize">{{ passenger.type }}</div>
          </div>
          <div class="col-7">
            <div class="text-caption text-grey">Accommodation</div>
            <div>{{ passenger.accommodation_class?.name || 'Standard' }}</div>
          </div>
          <div class="col-5">
            <div class="text-caption text-grey">Fare</div>
            <div>{{ formatCurrency(passenger.fare_amount) }}</div>
          </div>
          <div class="col-7">
            <div class="text-caption text-grey">Booking Reference</div>
            <div class="text-weight-medium">{{ booking.booking_reference }}</div>
          </div>
          <div class="col-5">
            <div class="text-caption text-grey">Status</div>
            <q-badge :color="getStatusColor(passenger.boarding_status)" :label="formatStatus(passenger.boarding_status)" />
          </div>
        </div>

        <div class="text-caption text-grey-7 q-mt-md">
          Present this QR code and a valid ID at the port at least 1 hour before departure.
        </div>
      </q-card-section>

      <q-card-actions align="right" class="no-print">
        <q-btn flat label="Close" v-close-popup />
        <q-btn color="primary" icon="mdi-printer" label="Print" @click="print" />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup lang="ts">
import { useFormatters } from '@/composables/useFormatters';
import type { Booking, Passenger } from '@/types';

/**
 * Shows one passenger's e-ticket (QR code + trip details) and lets the user
 * print it. The API has no PDF download yet, so this replaces that button.
 */
defineProps<{
  modelValue: boolean;
  booking: Booking | null;
  passenger: Passenger | null;
}>();

const emit = defineEmits<{ (e: 'update:modelValue', value: boolean): void }>();

const { formatDate, formatTime, formatCurrency, formatStatus, getStatusColor } = useFormatters();

function print() {
  window.print();
}
</script>

<style lang="scss" scoped>
@media print {
  .ticket-dialog {
    box-shadow: none;
  }
}
</style>
