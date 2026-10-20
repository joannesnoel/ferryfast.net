<template>
  <q-page class="q-pa-md">
    <div class="page-narrow">
      <!-- Search Summary & Modify -->
      <q-card class="q-mb-md bg-primary text-white">
        <q-card-section>
          <div class="row items-center no-wrap">
            <div class="col">
              <div class="text-subtitle1 text-weight-bold">
                {{ originPort?.name || 'Origin' }}
                <q-icon name="mdi-arrow-right" class="q-mx-xs" />
                {{ destinationPort?.name || 'Destination' }}
              </div>
              <div class="text-body2 q-mt-xs">
                {{ formatDate(searchParams.date, 'EEE, MMM d, yyyy') }} &bull; {{ passengerLabel }}
              </div>
            </div>
            <div class="col-auto">
              <q-btn flat dense :label="$q.screen.gt.xs ? 'Modify' : undefined" icon="mdi-pencil" :to="{ name: 'search', query: $route.query }" aria-label="Modify search" />
            </div>
          </div>
        </q-card-section>
      </q-card>

      <!-- Date Navigation -->
      <div class="date-nav row no-wrap q-mb-lg q-gutter-sm">
        <q-btn
          v-for="dateOption in dateOptions"
          :key="dateOption.value"
          :outline="dateOption.value !== searchParams.date"
          :unelevated="dateOption.value === searchParams.date"
          :color="dateOption.value === searchParams.date ? 'primary' : 'grey-7'"
          :label="dateOption.label"
          no-caps
          dense
          class="col-auto"
          @click="changeDate(dateOption.value)"
        />
        <q-btn outline color="grey-7" icon="mdi-calendar-outline" dense class="col-auto" aria-label="Pick another date" @click="showDatePicker = true" />
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="text-center q-py-xl">
        <q-spinner-dots size="50px" color="primary" />
        <div class="q-mt-md text-grey-7">Searching for available ferries...</div>
      </div>

      <!-- Missing search -->
      <q-card v-else-if="!searchParams.origin_port_id || !searchParams.destination_port_id" class="text-center q-py-xl">
        <q-card-section>
          <q-icon name="mdi-map-search-outline" size="80px" color="grey-5" />
          <div class="text-h6 q-mt-lg">Where are you sailing?</div>
          <div class="text-body2 text-grey-7 q-mt-sm">Choose an origin and destination to see available ferries.</div>
          <q-btn color="primary" unelevated label="Start a search" class="q-mt-lg" :to="{ name: 'search' }" />
        </q-card-section>
      </q-card>

      <!-- No Results -->
      <q-card v-else-if="schedules.length === 0" class="text-center q-py-xl">
        <q-card-section>
          <q-icon name="mdi-ferry" size="80px" color="grey-5" />
          <div class="text-h6 q-mt-lg">No ferries available</div>
          <div class="text-body2 text-grey-7 q-mt-sm">
            There are no sailings on this route for {{ formatDate(searchParams.date, 'EEEE, MMM d') }}
            with room for {{ seatedCount }} passenger{{ seatedCount > 1 ? 's' : '' }}.
          </div>
          <q-btn color="primary" unelevated label="Try another date" class="q-mt-lg" @click="showDatePicker = true" />
        </q-card-section>
      </q-card>

      <!-- Schedule List -->
      <div v-else>
        <div class="text-caption text-grey-7 q-mb-sm">
          {{ schedules.length }} sailing{{ schedules.length > 1 ? 's' : '' }} found
        </div>
        <q-card
          v-for="schedule in schedules"
          :key="schedule.id"
          class="schedule-card cursor-pointer q-mb-md"
          :class="{ 'schedule-card--selected': selectedSchedule?.id === schedule.id }"
          @click="selectSchedule(schedule)"
        >
          <q-card-section>
            <div class="row items-center q-col-gutter-md">
              <!-- Time & Duration -->
              <div class="col-12 col-sm-5">
                <div class="row items-center no-wrap">
                  <div>
                    <div class="text-h5 text-weight-bold">{{ formatTime(schedule.departure_time) }}</div>
                    <div class="text-caption text-grey ellipsis">{{ originPort?.code || originPort?.name }}</div>
                  </div>
                  <div class="col text-center q-px-sm">
                    <div class="text-caption text-grey-6">{{ formatTimeRange(schedule.departure_time, schedule.arrival_time) }}</div>
                    <div class="route-line"><q-icon name="mdi-ferry" size="xs" class="text-grey-5" /></div>
                  </div>
                  <div class="text-right">
                    <div class="text-h5 text-weight-bold">{{ formatTime(schedule.arrival_time) }}</div>
                    <div class="text-caption text-grey ellipsis">{{ destinationPort?.code || destinationPort?.name }}</div>
                  </div>
                </div>
                <div class="text-body2 q-mt-sm">
                  <q-icon name="mdi-ferry" size="xs" class="q-mr-xs text-grey" />
                  {{ schedule.vessel?.name }}
                  <span class="text-grey-6">· {{ vesselTypeLabel(schedule.vessel?.type) }}</span>
                  <q-badge
                    v-if="schedule.status !== 'scheduled'"
                    :color="getStatusColor(schedule.status)"
                    :label="formatStatus(schedule.status)"
                    class="q-ml-sm"
                  />
                </div>
              </div>

              <!-- Availability -->
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Seats left</div>
                <div class="text-body1 text-weight-medium">
                  {{ getTotalAvailable(schedule) }}
                </div>
                <q-badge v-if="getTotalAvailable(schedule) <= 10" color="warning" label="Selling fast" class="q-mt-xs" />
              </div>

              <!-- Price & Select -->
              <div class="col-6 col-sm-4 text-right">
                <div class="text-caption text-grey">From</div>
                <div class="text-h5 text-primary text-weight-bold">
                  {{ formatCurrency(getLowestPrice(schedule)) }}
                </div>
                <q-btn
                  :color="selectedSchedule?.id === schedule.id ? 'positive' : 'primary'"
                  :outline="selectedSchedule?.id !== schedule.id"
                  :unelevated="selectedSchedule?.id === schedule.id"
                  :label="selectedSchedule?.id === schedule.id ? 'Selected' : 'Select'"
                  :icon="selectedSchedule?.id === schedule.id ? 'mdi-check' : undefined"
                  dense
                  class="q-mt-sm q-px-md"
                  @click.stop="selectSchedule(schedule)"
                />
              </div>
            </div>

            <!-- Accommodation Classes Preview -->
            <q-slide-transition>
              <div v-if="selectedSchedule?.id === schedule.id && schedule.accommodations?.length" class="q-mt-md">
                <q-separator class="q-mb-md" />
                <div class="text-subtitle2 q-mb-sm">Available accommodations</div>
                <div class="row q-col-gutter-sm">
                  <div v-for="acc in schedule.accommodations" :key="acc.id" class="col-6 col-sm-4 col-md-3">
                    <q-card flat bordered class="q-pa-sm">
                      <div class="text-body2 text-weight-medium">{{ getAccommodationClassName(acc) }}</div>
                      <div class="text-caption text-grey">{{ acc.available_slots }} / {{ acc.total_slots || acc.total_capacity }} available</div>
                      <div class="text-subtitle1 text-primary q-mt-xs">{{ formatCurrency(acc.adult_price ?? acc.price) }}</div>
                      <q-badge v-if="acc.status === 'limited'" color="warning" label="Limited" class="q-mt-xs" />
                      <q-badge v-else-if="acc.status === 'sold_out'" color="negative" label="Sold out" class="q-mt-xs" />
                    </q-card>
                  </div>
                </div>
              </div>
            </q-slide-transition>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Sticky continue bar -->
    <q-page-sticky v-if="selectedSchedule" position="bottom" expand class="continue-bar bg-white no-print">
      <div class="page-narrow row items-center q-pa-md full-width">
        <div class="col">
          <div class="text-caption text-grey">Selected sailing</div>
          <div class="text-body2 text-weight-medium">
            {{ formatTime(selectedSchedule.departure_time) }} · {{ selectedSchedule.vessel?.name }}
          </div>
        </div>
        <div class="col-auto">
          <q-btn color="primary" unelevated label="Continue" icon-right="mdi-arrow-right" @click="continueBooking" />
        </div>
      </div>
    </q-page-sticky>

    <!-- Date Picker Dialog -->
    <q-dialog v-model="showDatePicker">
      <q-card style="width: 320px; max-width: 100%">
        <q-card-section class="q-pb-none">
          <div class="text-h6">Select date</div>
        </q-card-section>
        <q-card-section class="flex flex-center">
          <q-date v-model="newDate" mask="YYYY-MM-DD" :options="validDateOptions" minimal />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn color="primary" label="Apply" @click="applyNewDate" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useQuasar } from 'quasar';
import { format, addDays, parseISO, isValid } from 'date-fns';
import { passengerService } from '@/services';
import { useBookingStore } from '@/stores/booking';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters, toAmount } from '@/composables/useFormatters';
import { getAccommodationClassName } from '@/utils/pricing';
import type { Port, Schedule } from '@/types';

type ScheduleSummary = Schedule & { available_slots?: number; lowest_price?: number | string };

const $q = useQuasar();
const router = useRouter();
const route = useRoute();
const bookingStore = useBookingStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, formatTimeRange, formatStatus, getStatusColor, formatPassengerCount } =
  useFormatters();

// State
const loading = ref(false);
const ports = ref<Port[]>([]);
const schedules = ref<ScheduleSummary[]>([]);
const selectedSchedule = ref<ScheduleSummary | null>(null);
const showDatePicker = ref(false);
const newDate = ref('');

const today = () => format(new Date(), 'yyyy-MM-dd');

// Search params from query
const searchParams = computed(() => {
  const queryDate = route.query.date as string | undefined;
  const parsed = queryDate ? parseISO(queryDate) : null;
  return {
    origin_port_id: parseInt(route.query.origin as string) || 0,
    destination_port_id: parseInt(route.query.destination as string) || 0,
    date: parsed && isValid(parsed) ? queryDate! : format(addDays(new Date(), 1), 'yyyy-MM-dd'),
    adults: parseInt(route.query.adults as string) || 1,
    children: parseInt(route.query.children as string) || 0,
    infants: parseInt(route.query.infants as string) || 0,
  };
});

const seatedCount = computed(() => searchParams.value.adults + searchParams.value.children);

const originPort = computed(() => ports.value.find((p) => p.id === searchParams.value.origin_port_id));
const destinationPort = computed(() => ports.value.find((p) => p.id === searchParams.value.destination_port_id));

const passengerLabel = computed(() =>
  formatPassengerCount(searchParams.value.adults, searchParams.value.children, searchParams.value.infants)
);

const dateOptions = computed(() => {
  const baseDate = parseISO(searchParams.value.date);
  const options = [-1, 0, 1, 2].map((offset) => ({
    label: format(addDays(baseDate, offset), 'EEE, MMM d'),
    value: format(addDays(baseDate, offset), 'yyyy-MM-dd'),
  }));
  return options.filter((d) => d.value >= today());
});

// Methods
function validDateOptions(date: string) {
  return date >= format(new Date(), 'yyyy/MM/dd');
}

function vesselTypeLabel(type: string | null | undefined): string {
  const labels: Record<string, string> = {
    roro: 'RORO ferry',
    fastcraft: 'Fast craft',
    cargo: 'Cargo ferry',
    passenger: 'Passenger ferry',
    catamaran: 'Catamaran',
  };
  return (type && labels[type]) || type || 'Ferry';
}

function getTotalAvailable(schedule: ScheduleSummary): number {
  if (typeof schedule.available_slots === 'number') {
    return schedule.available_slots;
  }
  return schedule.accommodations?.reduce((sum, acc) => sum + acc.available_slots, 0) || 0;
}

function getLowestPrice(schedule: ScheduleSummary): number {
  if (schedule.lowest_price !== undefined && schedule.lowest_price !== null) {
    return toAmount(schedule.lowest_price);
  }
  const prices = schedule.accommodations?.map((a) => toAmount(a.adult_price ?? a.price)).filter((p) => p > 0) || [];
  return prices.length > 0 ? Math.min(...prices) : 0;
}

function selectSchedule(schedule: ScheduleSummary) {
  selectedSchedule.value = schedule;
}

function changeDate(newDateValue: string) {
  router.replace({ query: { ...route.query, date: newDateValue } });
}

function applyNewDate() {
  if (newDate.value) {
    changeDate(newDate.value);
  }
}

function continueBooking() {
  if (!selectedSchedule.value) return;

  bookingStore.setSchedule(selectedSchedule.value);

  router.push({
    name: 'booking-accommodation',
    query: { ...route.query, schedule: selectedSchedule.value.id.toString() },
  });
}

async function loadPorts() {
  try {
    ports.value = await passengerService.getPorts();
  } catch (error) {
    notify.apiError(error, 'We could not load the list of ports');
  }
}

async function searchSchedules() {
  const { origin_port_id, destination_port_id } = searchParams.value;
  if (!origin_port_id || !destination_port_id) {
    schedules.value = [];
    return;
  }

  loading.value = true;
  selectedSchedule.value = null;
  try {
    schedules.value = await passengerService.searchSchedules({
      origin_port_id,
      destination_port_id,
      date: searchParams.value.date,
      adults: searchParams.value.adults,
      children: searchParams.value.children,
      infants: searchParams.value.infants,
    });
  } catch (error) {
    notify.apiError(error, 'We could not search for ferries right now');
    schedules.value = [];
  } finally {
    loading.value = false;
  }
}

// Watch for query changes
watch(
  () => route.query,
  () => {
    newDate.value = searchParams.value.date;
    searchSchedules();
  },
  { deep: true }
);

onMounted(async () => {
  bookingStore.initialize();
  newDate.value = searchParams.value.date;
  await Promise.all([loadPorts(), searchSchedules()]);
});
</script>

<style lang="scss" scoped>
.date-nav {
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: none;
  padding-bottom: 2px;

  &::-webkit-scrollbar {
    display: none;
  }
}

.route-line {
  position: relative;
  height: 16px;

  &::before {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    top: 50%;
    border-top: 1px dashed #c3ccd6;
  }

  .q-icon {
    position: relative;
    background: #fff;
    padding: 0 4px;
  }
}

.schedule-card {
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
  border: 2px solid transparent;

  @media (hover: hover) {
    &:hover {
      border-color: var(--q-primary);
    }
  }

  &--selected {
    border-color: var(--q-primary);
    background-color: rgba(11, 99, 179, 0.04);
  }
}

.continue-bar {
  box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.08);
  z-index: 10;
}
</style>
