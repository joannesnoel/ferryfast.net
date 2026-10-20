<template>
  <q-page class="q-pa-md">
    <div class="page-header">
      <div class="col">
        <h1 class="text-h4 q-mb-none">Schedules</h1>
        <p class="text-grey-7 q-mb-none">Manage ferry departure schedules</p>
      </div>
      <div class="col-12 col-sm-auto">
        <q-btn color="primary" unelevated class="full-width" icon="mdi-plus" label="Add Schedule" :to="{ name: 'operator-schedule-create' }" />
      </div>
    </div>

    <!-- Filters -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md items-end">
          <div class="col-12 col-sm-6 col-md-2">
            <q-input v-model="filters.date_from" dense outlined type="date" label="From Date" clearable />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-input v-model="filters.date_to" dense outlined type="date" label="To Date" clearable />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-select
              v-model="filters.route_id"
              :options="routes"
              dense
              outlined
              emit-value
              map-options
              option-value="id"
              :option-label="(r) => r.origin_port?.code + ' - ' + r.destination_port?.code"
              clearable
              label="Route"
            />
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
            <q-toggle v-model="filters.upcoming" label="Upcoming only" dense />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-btn outline color="primary" icon="mdi-refresh" label="Refresh" @click="loadSchedules" :loading="loading" />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Schedules Table -->
    <q-card>
      <q-table
        :rows="schedules"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        :pagination="pagination"
        @request="onRequest"
      >
        <template #body-cell-route="props">
          <q-td :props="props">
            <div class="row items-center q-gutter-sm">
              <span>{{ props.row.route?.origin_port?.code }}</span>
              <q-icon name="mdi-arrow-right" size="xs" />
              <span>{{ props.row.route?.destination_port?.code }}</span>
            </div>
          </q-td>
        </template>
        <template #body-cell-time="props">
          <q-td :props="props">
            <div>{{ formatTime(props.row.departure_time) }}</div>
            <div class="text-caption text-grey-6">to {{ formatTime(props.row.arrival_time) }}</div>
          </q-td>
        </template>
        <template #body-cell-availability="props">
          <q-td :props="props">
            <q-badge :color="getAvailabilityColor(props.row)">
              {{ props.row.total_available || 0 }} available
            </q-badge>
          </q-td>
        </template>
        <template #body-cell-status="props">
          <q-td :props="props">
            <q-badge :color="getStatusColor(props.value)" :label="formatStatus(props.value)" />
          </q-td>
        </template>
        <template #body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              flat
              round
              size="sm"
              icon="mdi-clipboard-list-outline"
              color="primary"
              :to="{ name: 'operator-schedule-manifest', params: { id: props.row.id } }"
            >
              <q-tooltip>View Manifest</q-tooltip>
            </q-btn>
            <q-btn
              flat
              round
              size="sm"
              icon="mdi-pencil"
              color="info"
              :to="{ name: 'operator-schedule-edit', params: { id: props.row.id } }"
            >
              <q-tooltip>Edit</q-tooltip>
            </q-btn>
            <q-btn
              flat
              round
              size="sm"
              icon="mdi-delete"
              color="negative"
              @click="confirmDelete(props.row)"
            >
              <q-tooltip>Delete</q-tooltip>
            </q-btn>
          </q-td>
        </template>
        <template #no-data>
          <div class="full-width row flex-center text-grey-6 q-pa-lg">
            <q-icon name="mdi-calendar" size="2em" class="q-mr-sm" />
            <span>No schedules found</span>
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Delete Confirmation Dialog -->
    <q-dialog v-model="deleteDialog">
      <q-card style="width: 350px; max-width: 100%">
        <q-card-section>
          <div class="text-h6">Confirm Delete</div>
        </q-card-section>
        <q-card-section>
          Are you sure you want to delete the
          <strong>{{ formatDate(scheduleToDelete?.departure_date, 'MMM d, yyyy') }} {{ formatTime(scheduleToDelete?.departure_time) }}</strong>
          sailing?
          This action cannot be undone.
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn flat label="Delete" color="negative" @click="deleteSchedule" :loading="deleting" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, watch, onMounted } from 'vue';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import type { Schedule, Route } from '@/types';

const notify = useNotificationStore();
const { formatDate, formatTime, formatStatus, getStatusColor } = useFormatters();
const loading = ref(false);
const deleting = ref(false);
const schedules = ref<Schedule[]>([]);
const routes = ref<Route[]>([]);
const deleteDialog = ref(false);
const scheduleToDelete = ref<Schedule | null>(null);

const filters = ref({
  date_from: '',
  date_to: '',
  route_id: null as number | null,
  status: null as string | null,
  upcoming: true, // Default to showing upcoming schedules
});

const pagination = ref({
  page: 1,
  rowsPerPage: 20,
  rowsNumber: 0,
  sortBy: 'departure_date',
  descending: false,
});

const statusOptions = [
  { label: 'Scheduled', value: 'scheduled' },
  { label: 'Boarding', value: 'boarding' },
  { label: 'Departed', value: 'departed' },
  { label: 'Arrived', value: 'arrived' },
  { label: 'Cancelled', value: 'cancelled' },
  { label: 'Delayed', value: 'delayed' },
];

const columns = [
  { name: 'departure_date', label: 'Date', field: (row: Schedule) => formatDate(row.departure_date, 'EEE, MMM d, yyyy'), align: 'left' as const, sortable: true },
  { name: 'route', label: 'Route', field: 'route', align: 'left' as const },
  { name: 'time', label: 'Time', field: 'departure_time', align: 'left' as const },
  { name: 'vessel', label: 'Vessel', field: (row: Schedule) => row.vessel?.name, align: 'left' as const },
  { name: 'availability', label: 'Availability', field: 'total_available', align: 'center' as const },
  { name: 'status', label: 'Status', field: 'status', align: 'center' as const },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' as const },
];

function getAvailabilityColor(schedule: Schedule) {
  const available = schedule.total_available || 0;
  if (available === 0) return 'negative';
  if (available < 10) return 'warning';
  return 'positive';
}

function confirmDelete(schedule: Schedule) {
  scheduleToDelete.value = schedule;
  deleteDialog.value = true;
}

async function deleteSchedule() {
  if (!scheduleToDelete.value) return;

  deleting.value = true;
  try {
    await operatorService.deleteSchedule(scheduleToDelete.value.id);
    schedules.value = schedules.value.filter((s) => s.id !== scheduleToDelete.value?.id);
    notify.success('Schedule deleted successfully');
    deleteDialog.value = false;
  } catch (error) {
    notify.apiError(error);
  } finally {
    deleting.value = false;
  }
}

async function loadSchedules() {
  loading.value = true;
  try {
    const params: Record<string, unknown> = {
      page: pagination.value.page,
      per_page: pagination.value.rowsPerPage,
    };
    if (filters.value.date_from) params.date_from = filters.value.date_from;
    if (filters.value.date_to) params.date_to = filters.value.date_to;
    if (filters.value.route_id) params.route_id = filters.value.route_id;
    if (filters.value.status) params.status = filters.value.status;
    if (filters.value.upcoming) params.upcoming = true;

    const result = await operatorService.getSchedules(params);
    schedules.value = result.data;
    pagination.value.rowsNumber = result.meta.total;
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

async function loadRoutes() {
  try {
    routes.value = await operatorService.getRoutes();
  } catch (error) {
    notify.apiError(error);
  }
}

type TableRequest = { pagination: { page: number; rowsPerPage: number; sortBy?: string | null; descending?: boolean } };
function onRequest(props: TableRequest) {
  pagination.value.page = props.pagination.page;
  pagination.value.rowsPerPage = props.pagination.rowsPerPage;
  pagination.value.sortBy = props.pagination.sortBy || 'departure_date';
  pagination.value.descending = !!props.pagination.descending;
  loadSchedules();
}

watch(filters, () => {
  pagination.value.page = 1; // Reset to first page when filters change
  loadSchedules();
}, { deep: true });

onMounted(async () => {
  await loadRoutes();
  await loadSchedules();
});
</script>
