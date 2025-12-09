<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <h1 class="text-h4 q-mb-none">Bookings</h1>
        <p class="text-grey-7 q-mb-none">View and manage all bookings</p>
      </div>
    </div>

    <!-- Filters -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-sm-6 col-md-3">
            <q-input v-model="filters.search" dense outlined placeholder="Search reference, name, email..." clearable>
              <template #prepend>
                <q-icon name="mdi-magnify" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-select
              v-model="filters.status"
              :options="statusOptions"
              dense
              outlined
              emit-value
              map-options
              clearable
              label="Status"
            />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-select
              v-model="filters.payment_status"
              :options="paymentStatusOptions"
              dense
              outlined
              emit-value
              map-options
              clearable
              label="Payment"
            />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-input v-model="filters.date_from" dense outlined type="date" label="From" />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-input v-model="filters.date_to" dense outlined type="date" label="To" />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Bookings Table -->
    <q-card>
      <q-table
        :rows="bookings"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        :pagination="pagination"
        @request="onRequest"
      >
        <template #body-cell-route="props">
          <q-td :props="props">
            <div v-if="props.row.schedule?.route">
              {{ props.row.schedule.route.origin_port?.code }} →
              {{ props.row.schedule.route.destination_port?.code }}
            </div>
            <div class="text-caption text-grey-6" v-if="props.row.schedule">
              {{ props.row.schedule.departure_date }} {{ props.row.schedule.departure_time }}
            </div>
          </q-td>
        </template>
        <template #body-cell-amount="props">
          <q-td :props="props">
            {{ formatCurrency(props.row.total_amount) }}
          </q-td>
        </template>
        <template #body-cell-status="props">
          <q-td :props="props">
            <q-badge :color="getStatusColor(props.value)">
              {{ props.value }}
            </q-badge>
          </q-td>
        </template>
        <template #body-cell-payment_status="props">
          <q-td :props="props">
            <q-badge :color="getPaymentStatusColor(props.value)">
              {{ props.value }}
            </q-badge>
          </q-td>
        </template>
        <template #body-cell-check_in="props">
          <q-td :props="props">
            <div v-if="props.row.check_in_summary && props.row.status === 'confirmed'">
              <q-badge
                :color="getCheckInColor(props.row.check_in_summary)"
                class="q-px-sm"
              >
                {{ props.row.check_in_summary.checked_in }}/{{ props.row.check_in_summary.total }}
              </q-badge>
              <q-tooltip>
                {{ props.row.check_in_summary.checked_in }} of {{ props.row.check_in_summary.total }} checked in
              </q-tooltip>
            </div>
            <span v-else class="text-grey-5">-</span>
          </q-td>
        </template>
        <template #body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              flat
              dense
              size="sm"
              icon="mdi-eye"
              label="View"
              color="primary"
              @click="viewBooking(props.row.id)"
            />
          </q-td>
        </template>
        <template #no-data>
          <div class="full-width row flex-center text-grey-6 q-pa-lg">
            <q-icon name="mdi-ticket" size="2em" class="q-mr-sm" />
            <span>No bookings found</span>
          </div>
        </template>
      </q-table>
    </q-card>
  </q-page>
</template>

<script setup lang="ts">
import { ref, watch, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import type { Booking } from '@/types';

const router = useRouter();
const notify = useNotificationStore();
const loading = ref(false);
const bookings = ref<Booking[]>([]);

const filters = ref({
  search: '',
  status: null as string | null,
  payment_status: null as string | null,
  date_from: '',
  date_to: '',
});

const pagination = ref({
  page: 1,
  rowsPerPage: 10,
  rowsNumber: 0,
});

const statusOptions = [
  { label: 'Pending', value: 'pending' },
  { label: 'Confirmed', value: 'confirmed' },
  { label: 'Cancelled', value: 'cancelled' },
  { label: 'Completed', value: 'completed' },
  { label: 'Expired', value: 'expired' },
];

const paymentStatusOptions = [
  { label: 'Pending', value: 'pending' },
  { label: 'Paid', value: 'paid' },
  { label: 'Refunded', value: 'refunded' },
  { label: 'Failed', value: 'failed' },
];

const columns = [
  { name: 'booking_reference', label: 'Reference', field: 'booking_reference', align: 'left' as const, sortable: true },
  { name: 'contact_name', label: 'Contact', field: 'contact_name', align: 'left' as const },
  { name: 'route', label: 'Route / Schedule', field: 'schedule', align: 'left' as const },
  { name: 'total_passengers', label: 'Passengers', field: 'total_passengers', align: 'center' as const },
  { name: 'check_in', label: 'Check-in', field: 'check_in_summary', align: 'center' as const },
  { name: 'amount', label: 'Amount', field: 'total_amount', align: 'right' as const },
  { name: 'status', label: 'Status', field: 'status', align: 'center' as const },
  { name: 'payment_status', label: 'Payment', field: 'payment_status', align: 'center' as const },
  { name: 'actions', label: '', field: 'actions', align: 'center' as const },
];

function formatCurrency(amount: number) {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
  }).format(amount);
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

function getCheckInColor(summary: { total: number; checked_in: number }) {
  if (!summary || summary.total === 0) return 'grey';
  if (summary.checked_in === 0) return 'grey-5';
  if (summary.checked_in === summary.total) return 'positive';
  return 'warning';
}

function viewBooking(id: number) {
  router.push({ name: 'operator-booking-details', params: { id } });
}

async function loadBookings() {
  loading.value = true;
  try {
    const params: Record<string, unknown> = {
      page: pagination.value.page,
      per_page: pagination.value.rowsPerPage,
    };

    if (filters.value.search) params.search = filters.value.search;
    if (filters.value.status) params.status = filters.value.status;
    if (filters.value.payment_status) params.payment_status = filters.value.payment_status;
    if (filters.value.date_from) params.date_from = filters.value.date_from;
    if (filters.value.date_to) params.date_to = filters.value.date_to;

    const response = await operatorService.getBookings(params);
    bookings.value = response.data || [];
    pagination.value.rowsNumber = response.meta?.total || 0;
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

function onRequest(props: { pagination: typeof pagination.value }) {
  pagination.value.page = props.pagination.page;
  pagination.value.rowsPerPage = props.pagination.rowsPerPage;
  loadBookings();
}

watch(filters, () => {
  pagination.value.page = 1;
  loadBookings();
}, { deep: true });

onMounted(() => {
  loadBookings();
});
</script>
