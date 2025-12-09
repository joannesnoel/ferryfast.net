<template>
  <q-page class="q-pa-md">
    <div class="row justify-center">
      <div class="col-12 col-md-10 col-lg-8">
        <!-- Search Summary & Modify -->
        <q-card class="q-mb-lg bg-primary text-white">
          <q-card-section>
            <div class="row items-center">
              <div class="col">
                <div class="text-h6">
                  {{ originPort?.name }} <q-icon name="mdi-arrow-right" class="q-mx-sm" /> {{ destinationPort?.name }}
                </div>
                <div class="text-body2 q-mt-xs">
                  {{ formatDate(searchParams.date, 'EEEE, MMMM d, yyyy') }} &bull; {{ passengerLabel }}
                </div>
              </div>
              <div class="col-auto">
                <q-btn flat label="Modify Search" icon="mdi-pencil" :to="{ name: 'search', query: $route.query }" />
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Date Navigation -->
        <div class="row q-mb-lg q-gutter-sm justify-center">
          <q-btn
            v-for="dateOption in dateOptions"
            :key="dateOption.value"
            :outline="dateOption.value !== searchParams.date"
            :unelevated="dateOption.value === searchParams.date"
            :color="dateOption.value === searchParams.date ? 'primary' : 'grey-7'"
            :label="dateOption.label"
            @click="changeDate(dateOption.value)"
          />
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="text-center q-py-xl">
          <q-spinner-dots size="50px" color="primary" />
          <div class="q-mt-md text-grey-7">Searching for available ferries...</div>
        </div>

        <!-- No Results -->
        <q-card v-else-if="schedules.length === 0" class="text-center q-py-xl">
          <q-card-section>
            <q-icon name="mdi-ferry" size="80px" color="grey-5" />
            <div class="text-h6 q-mt-lg">No ferries available</div>
            <div class="text-body2 text-grey-7 q-mt-sm">
              There are no ferries scheduled for this route on the selected date.
            </div>
            <q-btn color="primary" label="Try Different Dates" class="q-mt-lg" @click="showDatePicker = true" />
          </q-card-section>
        </q-card>

        <!-- Schedule List -->
        <div v-else class="q-gutter-md">
          <q-card
            v-for="schedule in schedules"
            :key="schedule.id"
            class="schedule-card cursor-pointer"
            :class="{ 'schedule-card--selected': selectedSchedule?.id === schedule.id }"
            @click="selectSchedule(schedule)"
          >
            <q-card-section>
              <div class="row items-center q-col-gutter-md">
                <!-- Time & Duration -->
                <div class="col-12 col-sm-4">
                  <div class="row items-center no-wrap">
                    <div class="text-center">
                      <div class="text-h5 text-weight-bold">{{ formatTime(schedule.departure_time) }}</div>
                      <div class="text-caption text-grey">{{ originPort?.name }}</div>
                    </div>
                    <div class="q-mx-md text-center">
                      <q-icon name="mdi-arrow-right" size="sm" class="text-grey-5" />
                      <div class="text-caption text-grey-6">{{ getDuration(schedule) }}</div>
                    </div>
                    <div class="text-center">
                      <div class="text-h5 text-weight-bold">{{ formatTime(schedule.arrival_time) }}</div>
                      <div class="text-caption text-grey">{{ destinationPort?.name }}</div>
                    </div>
                  </div>
                </div>

                <!-- Vessel Info -->
                <div class="col-12 col-sm-3">
                  <div class="text-subtitle1">{{ schedule.vessel?.name }}</div>
                  <div class="text-caption text-grey">
                    <q-icon name="mdi-ferry" size="xs" class="q-mr-xs" />
                    {{ schedule.vessel?.type || 'Ferry' }}
                  </div>
                  <div class="q-mt-xs">
                    <q-badge
                      :color="getStatusColor(schedule.status)"
                      :label="schedule.status"
                      class="text-capitalize"
                    />
                  </div>
                </div>

                <!-- Availability -->
                <div class="col-6 col-sm-2">
                  <div class="text-caption text-grey">Available</div>
                  <div class="text-body1">
                    {{ getTotalAvailable(schedule) }} slots
                  </div>
                  <q-linear-progress
                    :value="getAvailabilityPercent(schedule)"
                    :color="getAvailabilityPercent(schedule) < 0.2 ? 'negative' : 'positive'"
                    class="q-mt-xs"
                    size="4px"
                    rounded
                  />
                </div>

                <!-- Price & Select -->
                <div class="col-6 col-sm-3 text-right">
                  <div class="text-caption text-grey">From</div>
                  <div class="text-h5 text-primary text-weight-bold">
                    {{ formatCurrency(getLowestPrice(schedule)) }}
                  </div>
                  <q-btn
                    :color="selectedSchedule?.id === schedule.id ? 'positive' : 'primary'"
                    :label="selectedSchedule?.id === schedule.id ? 'Selected' : 'Select'"
                    :icon="selectedSchedule?.id === schedule.id ? 'mdi-check' : undefined"
                    dense
                    class="q-mt-sm"
                    @click.stop="selectSchedule(schedule)"
                  />
                </div>
              </div>

              <!-- Accommodation Classes Preview -->
              <q-slide-transition>
                <div v-if="selectedSchedule?.id === schedule.id" class="q-mt-md">
                  <q-separator class="q-mb-md" />
                  <div class="text-subtitle2 q-mb-sm">Available Accommodations</div>
                  <div class="row q-col-gutter-sm">
                    <div
                      v-for="acc in schedule.accommodations"
                      :key="acc.id"
                      class="col-6 col-sm-4 col-md-3"
                    >
                      <q-card flat bordered class="q-pa-sm">
                        <div class="text-body2 text-weight-medium">
                          {{ acc.vessel_accommodation?.accommodation_class?.name }}
                        </div>
                        <div class="text-caption text-grey">
                          {{ acc.available_slots }} / {{ acc.total_slots }} available
                        </div>
                        <div class="text-subtitle1 text-primary q-mt-xs">
                          {{ formatCurrency(acc.price) }}
                        </div>
                        <q-badge
                          v-if="acc.status === 'limited'"
                          color="warning"
                          label="Limited"
                          class="q-mt-xs"
                        />
                        <q-badge
                          v-else-if="acc.status === 'sold_out'"
                          color="negative"
                          label="Sold Out"
                          class="q-mt-xs"
                        />
                      </q-card>
                    </div>
                  </div>
                </div>
              </q-slide-transition>
            </q-card-section>
          </q-card>
        </div>

        <!-- Continue Button -->
        <div v-if="selectedSchedule" class="row justify-center q-mt-xl">
          <q-btn
            color="primary"
            size="lg"
            label="Continue to Accommodation"
            icon-right="mdi-arrow-right"
            @click="continueBooking"
            class="q-px-xl"
          />
        </div>
      </div>
    </div>

    <!-- Date Picker Dialog -->
    <q-dialog v-model="showDatePicker">
      <q-card style="min-width: 300px">
        <q-card-section class="q-pb-none">
          <div class="text-h6">Select Date</div>
        </q-card-section>
        <q-card-section>
          <q-date
            v-model="newDate"
            mask="YYYY-MM-DD"
            :options="validDateOptions"
          />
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
  import { format, addDays, parseISO } from 'date-fns';
  import { passengerService } from '@/services';
  import { useBookingStore } from '@/stores/booking';
  import { useNotificationStore } from '@/stores/notification';
  import { useFormatters } from '@/composables/useFormatters';
  import type { Port, Schedule } from '@/types';

  const router = useRouter();
  const route = useRoute();
  const bookingStore = useBookingStore();
  const notify = useNotificationStore();
  const { formatCurrency, formatDate, formatTime, getStatusColor, formatDuration } = useFormatters();

  // State
  const loading = ref(false);
  const ports = ref<Port[]>([]);
  const schedules = ref<Schedule[]>([]);
  const selectedSchedule = ref<Schedule | null>(null);
  const showDatePicker = ref(false);
  const newDate = ref('');

  // Search params from query
  const searchParams = computed(() => ({
    origin_port_id: parseInt(route.query.origin as string) || 0,
    destination_port_id: parseInt(route.query.destination as string) || 0,
    date: (route.query.date as string) || format(addDays(new Date(), 1), 'yyyy-MM-dd'),
    adults: parseInt(route.query.adults as string) || 1,
    children: parseInt(route.query.children as string) || 0,
    infants: parseInt(route.query.infants as string) || 0,
  }));

  const originPort = computed(() => ports.value.find(p => p.id === searchParams.value.origin_port_id));
  const destinationPort = computed(() => ports.value.find(p => p.id === searchParams.value.destination_port_id));

  const passengerLabel = computed(() => {
    const { adults, children, infants } = searchParams.value;
    const parts = [];
    if (adults) parts.push(`${adults} Adult${adults > 1 ? 's' : ''}`);
    if (children) parts.push(`${children} Child${children > 1 ? 'ren' : ''}`);
    if (infants) parts.push(`${infants} Infant${infants > 1 ? 's' : ''}`);
    return parts.join(', ');
  });

  const dateOptions = computed(() => {
    const baseDate = parseISO(searchParams.value.date);
    return [
      { label: format(addDays(baseDate, -1), 'EEE, MMM d'), value: format(addDays(baseDate, -1), 'yyyy-MM-dd') },
      { label: format(baseDate, 'EEE, MMM d'), value: format(baseDate, 'yyyy-MM-dd') },
      { label: format(addDays(baseDate, 1), 'EEE, MMM d'), value: format(addDays(baseDate, 1), 'yyyy-MM-dd') },
      { label: format(addDays(baseDate, 2), 'EEE, MMM d'), value: format(addDays(baseDate, 2), 'yyyy-MM-dd') },
    ].filter(d => d.value >= format(new Date(), 'yyyy-MM-dd'));
  });

  // Methods
  function validDateOptions(date: string) {
    return date >= format(new Date(), 'yyyy/MM/dd');
  }

  function getDuration(schedule: Schedule): string {
    // Calculate from departure and arrival time
    const [depH, depM] = schedule.departure_time.split(':').map(Number);
    const [arrH, arrM] = schedule.arrival_time.split(':').map(Number);
    let minutes = (arrH * 60 + arrM) - (depH * 60 + depM);
    if (minutes < 0) minutes += 24 * 60; // Next day arrival
    return formatDuration(minutes);
  }

  function getTotalAvailable(schedule: Schedule): number {
    // Use available_slots from API if present, otherwise calculate from accommodations
    if (typeof (schedule as any).available_slots === 'number') {
      return (schedule as any).available_slots;
    }
    return schedule.accommodations?.reduce((sum, acc) => sum + acc.available_slots, 0) || 0;
  }

  function getTotalSlots(schedule: Schedule): number {
    return schedule.accommodations?.reduce((sum, acc) => sum + (acc.total_slots || acc.total_capacity || 0), 0) || 0;
  }

  function getAvailabilityPercent(schedule: Schedule): number {
    const available = getTotalAvailable(schedule);
    const total = getTotalSlots(schedule);
    // If we don't have accommodation details, assume 50% capacity for display
    if (total === 0) {
      return available > 0 ? 0.5 : 0;
    }
    return available / total;
  }

  function getLowestPrice(schedule: Schedule): number {
    // Use lowest_price from API if present, otherwise calculate from accommodations
    if (typeof (schedule as any).lowest_price === 'number') {
      return (schedule as any).lowest_price;
    }
    const prices = schedule.accommodations?.map(a => a.price).filter(p => p > 0) || [];
    return prices.length > 0 ? Math.min(...prices) : 0;
  }

  function selectSchedule(schedule: Schedule) {
    selectedSchedule.value = schedule;
  }

  function changeDate(newDateValue: string) {
    router.replace({
      query: { ...route.query, date: newDateValue }
    });
  }

  function applyNewDate() {
    if (newDate.value) {
      changeDate(newDate.value);
    }
  }

  function continueBooking() {
    if (!selectedSchedule.value) return;

    // Save to booking store
    bookingStore.setSchedule(selectedSchedule.value);

    // Navigate to accommodation selection
    router.push({
      name: 'booking-accommodation',
      query: {
        ...route.query,
        schedule: selectedSchedule.value.id.toString(),
      },
    });
  }

  async function loadPorts() {
    try {
      ports.value = await passengerService.getPorts();
    } catch (error) {
      notify.apiError(error);
    }
  }

  async function searchSchedules() {
    loading.value = true;
    selectedSchedule.value = null;
    try {
      schedules.value = await passengerService.searchSchedules({
        origin_port_id: searchParams.value.origin_port_id,
        destination_port_id: searchParams.value.destination_port_id,
        date: searchParams.value.date,
        adults: searchParams.value.adults,
        children: searchParams.value.children,
        infants: searchParams.value.infants,
      });
    } catch (error) {
      notify.apiError(error);
      schedules.value = [];
    } finally {
      loading.value = false;
    }
  }

  // Watch for query changes
  watch(() => route.query, () => {
    searchSchedules();
  }, { deep: true });

  onMounted(async () => {
    await loadPorts();
    await searchSchedules();
    newDate.value = searchParams.value.date;
  });
</script>

<style lang="scss" scoped>
.schedule-card {
  transition: all 0.2s ease;
  border: 2px solid transparent;

  &:hover {
    border-color: var(--q-primary);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  }

  &--selected {
    border-color: var(--q-primary);
    background-color: rgba(var(--q-primary-rgb), 0.05);
  }
}
</style>
