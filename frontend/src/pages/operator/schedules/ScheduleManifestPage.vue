<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <q-btn flat icon="mdi-arrow-left" label="Back" :to="{ name: 'operator-schedules' }" class="q-mb-sm" />
        <h1 class="text-h4 q-mb-none">Passenger Manifest</h1>
        <p class="text-grey-7 q-mb-none" v-if="schedule">
          {{ schedule.route?.origin_port?.name }} → {{ schedule.route?.destination_port?.name }}
          | {{ schedule.departure_date }} {{ schedule.departure_time }}
        </p>
      </div>
      <div class="col-auto">
        <q-btn outline icon="mdi-printer" label="Print" @click="printManifest" />
      </div>
    </div>

    <!-- Summary Cards -->
    <div class="row q-col-gutter-md q-mb-lg" v-if="summary">
      <div class="col-12 col-sm-6 col-md-3">
        <q-card class="bg-primary text-white">
          <q-card-section>
            <div class="text-h6">Total Passengers</div>
            <div class="text-h3">{{ summary.total_passengers }}</div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card class="bg-positive text-white">
          <q-card-section>
            <div class="text-h6">Checked In</div>
            <div class="text-h3">{{ summary.checked_in }}</div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card class="bg-warning text-white">
          <q-card-section>
            <div class="text-h6">Pending</div>
            <div class="text-h3">{{ summary.pending }}</div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card>
          <q-card-section>
            <div class="text-h6">By Type</div>
            <div class="text-caption">
              Adults: {{ summary.by_type?.adult || 0 }} |
              Children: {{ summary.by_type?.child || 0 }} |
              Infants: {{ summary.by_type?.infant || 0 }}
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Search -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-sm-6 col-md-4">
            <q-input v-model="search" dense outlined placeholder="Search passengers..." clearable>
              <template #prepend>
                <q-icon name="mdi-magnify" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <q-select
              v-model="statusFilter"
              :options="boardingStatusOptions"
              dense
              outlined
              emit-value
              map-options
              clearable
              placeholder="Boarding Status"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Passengers Table -->
    <q-card>
      <q-table
        :rows="filteredPassengers"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        :pagination="{ rowsPerPage: 20 }"
      >
        <template #body-cell-boarding_status="props">
          <q-td :props="props">
            <q-badge :color="getBoardingStatusColor(props.value)">
              {{ props.value }}
            </q-badge>
          </q-td>
        </template>
        <template #body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              v-if="props.row.boarding_status === 'pending'"
              flat
              size="sm"
              color="primary"
              label="Check In"
              @click="checkInPassenger(props.row)"
              :loading="checkingIn === props.row.id"
            />
          </q-td>
        </template>
        <template #no-data>
          <div class="full-width row flex-center text-grey-6 q-pa-lg">
            <q-icon name="mdi-account-group" size="2em" class="q-mr-sm" />
            <span>No passengers found</span>
          </div>
        </template>
      </q-table>
    </q-card>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import type { Schedule } from '@/types';

interface ManifestPassenger {
  id: number;
  booking_reference: string;
  name: string;
  type: string;
  accommodation_class: string;
  ticket_number: string;
  boarding_status: string;
  checked_in_at: string | null;
}

interface ManifestSummary {
  total_bookings: number;
  total_passengers: number;
  checked_in: number;
  pending: number;
  by_type: { adult: number; child: number; infant: number };
  by_class: { class: string; count: number; checked_in: number }[];
}

const route = useRoute();
const router = useRouter();
const notify = useNotificationStore();

const loading = ref(false);
const schedule = ref<Schedule | null>(null);
const passengers = ref<ManifestPassenger[]>([]);
const summary = ref<ManifestSummary | null>(null);
const search = ref('');
const statusFilter = ref<string | null>(null);
const checkingIn = ref<number | null>(null);

const scheduleId = computed(() => Number(route.params.id));

const boardingStatusOptions = [
  { label: 'Pending', value: 'pending' },
  { label: 'Checked In', value: 'checked_in' },
  { label: 'Boarded', value: 'boarded' },
  { label: 'No Show', value: 'no_show' },
];

const columns = [
  { name: 'booking_reference', label: 'Booking', field: 'booking_reference', align: 'left' as const },
  { name: 'name', label: 'Name', field: 'name', align: 'left' as const, sortable: true },
  { name: 'type', label: 'Type', field: 'type', align: 'center' as const },
  { name: 'accommodation_class', label: 'Class', field: 'accommodation_class', align: 'left' as const },
  { name: 'ticket_number', label: 'Ticket', field: 'ticket_number', align: 'left' as const },
  { name: 'boarding_status', label: 'Status', field: 'boarding_status', align: 'center' as const },
  { name: 'actions', label: '', field: 'actions', align: 'center' as const },
];

const filteredPassengers = computed(() => {
  let result = passengers.value;

  if (search.value) {
    const searchLower = search.value.toLowerCase();
    result = result.filter(
      (p) =>
        p.name.toLowerCase().includes(searchLower) ||
        p.booking_reference.toLowerCase().includes(searchLower) ||
        p.ticket_number?.toLowerCase().includes(searchLower)
    );
  }

  if (statusFilter.value) {
    result = result.filter((p) => p.boarding_status === statusFilter.value);
  }

  return result;
});

function getBoardingStatusColor(status: string) {
  const colors: Record<string, string> = {
    pending: 'warning',
    checked_in: 'positive',
    boarded: 'info',
    no_show: 'negative',
  };
  return colors[status] || 'grey';
}

async function loadManifest() {
  loading.value = true;
  try {
    const data = await operatorService.getCheckInManifest(scheduleId.value);
    // The API returns different data structure
    const manifestData = data as unknown as { schedule: Schedule; summary: ManifestSummary; passengers: ManifestPassenger[] };
    schedule.value = manifestData.schedule;
    summary.value = manifestData.summary;
    passengers.value = manifestData.passengers || [];
  } catch (error) {
    notify.apiError(error);
    router.push({ name: 'operator-schedules' });
  } finally {
    loading.value = false;
  }
}

async function checkInPassenger(passenger: ManifestPassenger) {
  checkingIn.value = passenger.id;
  try {
    await operatorService.processCheckIn({ passenger_id: passenger.id });
    notify.success(`${passenger.name} checked in successfully`);
    await loadManifest();
  } catch (error) {
    notify.apiError(error);
  } finally {
    checkingIn.value = null;
  }
}

function printManifest() {
  window.print();
}

onMounted(() => {
  loadManifest();
});
</script>
