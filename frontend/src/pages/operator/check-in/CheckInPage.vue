<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <h1 class="text-h4 q-mb-xs">Passenger Check-In</h1>
        <p class="text-grey-7">Scan tickets or search by booking reference</p>
      </div>
      <div class="col-auto">
        <q-btn
          color="primary"
          icon="mdi-calendar"
          label="Select Schedule"
          @click="showScheduleSelector = true"
        />
      </div>
    </div>

    <!-- Active Schedule Banner -->
    <q-banner
      v-if="activeSchedule"
      class="bg-primary text-white q-mb-lg"
      rounded
    >
      <template #avatar>
        <q-icon name="mdi-ferry" />
      </template>
      <div class="row items-center">
        <div class="col">
          <div class="text-subtitle1 text-weight-bold">
            {{ activeSchedule.route?.origin_port?.name }}
            <q-icon name="mdi-arrow-right" size="xs" class="q-mx-xs" />
            {{ activeSchedule.route?.destination_port?.name }}
          </div>
          <div class="text-caption">
            {{ formatDate(activeSchedule.departure_date, 'EEE, MMM d, yyyy') }}
            at {{ formatTime(activeSchedule.departure_time) }}
            | {{ activeSchedule.vessel?.name }}
          </div>
        </div>
        <div class="col-auto">
          <q-badge
            :color="getStatusColor(activeSchedule.status)"
            class="text-capitalize q-mr-md"
          >
            {{ activeSchedule.status }}
          </q-badge>
          <q-btn
            flat
            dense
            icon="mdi-close"
            @click="activeSchedule = null"
          />
        </div>
      </div>
    </q-banner>

    <div class="row q-col-gutter-lg">
      <!-- Scanner Column -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-tabs
            v-model="scanTab"
            class="text-grey-7"
            active-color="primary"
            indicator-color="primary"
            align="justify"
          >
            <q-tab name="scan" icon="mdi-qrcode-scan" label="Scan QR" />
            <q-tab name="search" icon="mdi-magnify" label="Search" />
          </q-tabs>

          <q-separator />

          <q-tab-panels v-model="scanTab" animated>
            <!-- QR Scanner Tab -->
            <q-tab-panel name="scan" class="q-pa-none">
              <QrScanner
                ref="scannerRef"
                :auto-start="true"
                preferred-camera="back"
                @scan="handleScan"
                @error="handleScanError"
              />
            </q-tab-panel>

            <!-- Search Tab -->
            <q-tab-panel name="search">
              <div class="q-gutter-md">
                <q-input
                  v-model="searchQuery"
                  label="Booking Reference or Ticket Number"
                  outlined
                  autofocus
                  @keyup.enter="searchBooking"
                >
                  <template #prepend>
                    <q-icon name="mdi-magnify" />
                  </template>
                  <template #append>
                    <q-btn
                      round
                      flat
                      icon="mdi-send"
                      @click="searchBooking"
                      :loading="searching"
                    />
                  </template>
                </q-input>

                <!-- Recent Searches -->
                <div v-if="recentSearches.length > 0">
                  <div class="text-caption text-grey-7 q-mb-sm">Recent Searches</div>
                  <q-chip
                    v-for="search in recentSearches"
                    :key="search"
                    clickable
                    @click="searchQuery = search; searchBooking()"
                    class="q-mr-sm"
                  >
                    {{ search }}
                  </q-chip>
                </div>
              </div>
            </q-tab-panel>
          </q-tab-panels>
        </q-card>

        <!-- Check-in Stats -->
        <q-card class="q-mt-md" v-if="activeSchedule && stats">
          <q-card-section>
            <div class="text-subtitle1 q-mb-md">Check-in Statistics</div>
            <div class="row q-col-gutter-md text-center">
              <div class="col-4">
                <div class="text-h4 text-primary">{{ stats.total }}</div>
                <div class="text-caption text-grey">Total Passengers</div>
              </div>
              <div class="col-4">
                <div class="text-h4 text-positive">{{ stats.checked_in }}</div>
                <div class="text-caption text-grey">Checked In</div>
              </div>
              <div class="col-4">
                <div class="text-h4 text-warning">{{ stats.pending }}</div>
                <div class="text-caption text-grey">Pending</div>
              </div>
            </div>
            <q-linear-progress
              :value="stats.checked_in / stats.total"
              color="positive"
              class="q-mt-md"
              size="10px"
              rounded
            />
            <div class="text-caption text-center q-mt-xs text-grey-7">
              {{ Math.round((stats.checked_in / stats.total) * 100) }}% checked in
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Results Column -->
      <div class="col-12 col-md-6">
        <!-- Loading -->
        <div v-if="loading" class="text-center q-py-xl">
          <q-spinner-dots size="50px" color="primary" />
          <div class="q-mt-md text-grey-7">Looking up booking...</div>
        </div>

        <!-- No Result -->
        <q-card v-else-if="!lookupResult && !loading" class="text-center q-py-xl">
          <q-card-section>
            <q-icon name="mdi-qrcode-scan" size="80px" color="grey-4" />
            <div class="text-h6 q-mt-lg text-grey-6">Ready to Check-in</div>
            <div class="text-body2 text-grey-5 q-mt-sm">
              Scan a QR code or search for a booking to begin
            </div>
          </q-card-section>
        </q-card>

        <!-- Lookup Result -->
        <template v-else-if="lookupResult">
          <!-- Booking Info -->
          <q-card class="q-mb-md">
            <q-card-section>
              <div class="row items-center q-mb-md">
                <q-icon name="mdi-ticket-confirmation" size="md" color="primary" class="q-mr-sm" />
                <div class="col">
                  <div class="text-h6">{{ lookupResult.booking.reference }}</div>
                  <div class="text-caption text-grey">Booking Reference</div>
                </div>
                <div class="col-auto">
                  <q-badge
                    :color="getStatusColor(lookupResult.booking.status)"
                    class="text-capitalize"
                  >
                    {{ lookupResult.booking.status }}
                  </q-badge>
                </div>
              </div>

              <div class="row q-col-gutter-sm text-body2">
                <div class="col-12 col-sm-6">
                  <q-icon name="mdi-map-marker" size="xs" class="q-mr-xs" />
                  {{ lookupResult.booking.schedule.route.origin }}
                  <q-icon name="mdi-arrow-right" size="xs" class="q-mx-xs" />
                  {{ lookupResult.booking.schedule.route.destination }}
                </div>
                <div class="col-12 col-sm-6">
                  <q-icon name="mdi-clock" size="xs" class="q-mr-xs" />
                  {{ formatDateTime(lookupResult.booking.schedule.departure_at) }}
                </div>
                <div class="col-12">
                  <q-icon name="mdi-ferry" size="xs" class="q-mr-xs" />
                  {{ lookupResult.booking.schedule.vessel.name }}
                </div>
              </div>

              <!-- Payment Warning -->
              <q-banner
                v-if="lookupResult.booking.payment_status !== 'paid'"
                class="bg-warning-1 text-warning-9 q-mt-md"
                rounded
                dense
              >
                <template #avatar>
                  <q-icon name="mdi-alert" />
                </template>
                Payment status: {{ lookupResult.booking.payment_status }}
              </q-banner>
            </q-card-section>
          </q-card>

          <!-- Passengers List -->
          <q-card>
            <q-card-section>
              <div class="row items-center q-mb-md">
                <div class="text-subtitle1 col">
                  Passengers ({{ lookupResult.summary.checked_in }}/{{ lookupResult.summary.total }} checked in)
                </div>
                <q-btn
                  v-if="pendingPassengers.length > 0"
                  color="positive"
                  label="Check-in All"
                  icon="mdi-check-all"
                  @click="checkInAll"
                  :loading="checkingIn"
                />
              </div>

              <q-list separator>
                <q-item
                  v-for="passenger in lookupResult.passengers"
                  :key="passenger.id"
                  :class="{ 'bg-positive-1': passenger.boarding_status === 'checked_in' }"
                >
                  <q-item-section avatar>
                    <q-checkbox
                      v-model="selectedPassengers"
                      :val="passenger.id"
                      :disable="passenger.boarding_status === 'checked_in'"
                    />
                  </q-item-section>

                  <q-item-section avatar>
                    <q-avatar
                      :color="getPassengerTypeColor(passenger.type)"
                      text-color="white"
                      size="40px"
                    >
                      <q-icon name="mdi-account" />
                    </q-avatar>
                  </q-item-section>

                  <q-item-section>
                    <q-item-label>{{ passenger.name }}</q-item-label>
                    <q-item-label caption>
                      <q-badge
                        :color="getPassengerTypeColor(passenger.type)"
                        class="text-capitalize q-mr-xs"
                      >
                        {{ passenger.type }}
                      </q-badge>
                      {{ passenger.accommodation_class }}
                      <span v-if="passenger.ticket_number" class="q-ml-sm text-grey-6">
                        {{ passenger.ticket_number }}
                      </span>
                    </q-item-label>
                  </q-item-section>

                  <q-item-section side>
                    <q-badge
                      :color="getStatusColor(passenger.boarding_status)"
                      class="text-capitalize"
                    >
                      {{ formatBoardingStatus(passenger.boarding_status) }}
                    </q-badge>
                    <q-item-label v-if="passenger.checked_in_at" caption class="q-mt-xs">
                      {{ formatTime(passenger.checked_in_at) }}
                    </q-item-label>
                  </q-item-section>

                  <q-item-section side>
                    <!-- ID Verification -->
                    <q-btn
                      v-if="passenger.boarding_status !== 'checked_in' && passenger.id_type"
                      flat
                      round
                      icon="mdi-card-account-details"
                      @click="showIdVerification(passenger)"
                    >
                      <q-tooltip>View ID</q-tooltip>
                    </q-btn>
                    <q-btn
                      v-if="passenger.boarding_status !== 'checked_in'"
                      flat
                      round
                      color="positive"
                      icon="mdi-check"
                      @click="checkInSingle(passenger.id)"
                      :loading="checkingIn"
                    >
                      <q-tooltip>Check-in</q-tooltip>
                    </q-btn>
                  </q-item-section>
                </q-item>
              </q-list>

              <!-- Check-in Selected Button -->
              <div v-if="selectedPassengers.length > 0" class="q-mt-md">
                <q-btn
                  color="primary"
                  :label="`Check-in ${selectedPassengers.length} Selected`"
                  icon="mdi-check"
                  class="full-width"
                  @click="checkInSelected"
                  :loading="checkingIn"
                />
              </div>
            </q-card-section>
          </q-card>

          <!-- Clear Button -->
          <div class="text-center q-mt-md">
            <q-btn
              flat
              color="grey"
              label="Clear & Scan Next"
              icon="mdi-refresh"
              @click="clearResult"
            />
          </div>
        </template>
      </div>
    </div>

    <!-- Schedule Selector Dialog -->
    <q-dialog v-model="showScheduleSelector">
      <q-card style="min-width: 500px; max-width: 90vw">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Select Schedule</div>
          <q-space />
          <q-btn icon="mdi-close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section>
          <q-input
            v-model="scheduleDate"
            type="date"
            label="Date"
            outlined
            class="q-mb-md"
            @update:model-value="loadSchedules"
          />

          <div v-if="loadingSchedules" class="text-center q-py-lg">
            <q-spinner-dots size="40px" color="primary" />
          </div>

          <q-list v-else separator>
            <q-item
              v-for="schedule in schedules"
              :key="schedule.id"
              clickable
              @click="selectSchedule(schedule)"
            >
              <q-item-section avatar>
                <q-icon name="mdi-ferry" color="primary" />
              </q-item-section>
              <q-item-section>
                <q-item-label>
                  {{ schedule.route?.origin_port?.name }}
                  <q-icon name="mdi-arrow-right" size="xs" class="q-mx-xs" />
                  {{ schedule.route?.destination_port?.name }}
                </q-item-label>
                <q-item-label caption>
                  {{ formatTime(schedule.departure_time) }} - {{ schedule.vessel?.name }}
                </q-item-label>
              </q-item-section>
              <q-item-section side>
                <q-badge :color="getStatusColor(schedule.status)" class="text-capitalize">
                  {{ schedule.status }}
                </q-badge>
              </q-item-section>
            </q-item>

            <q-item v-if="schedules.length === 0">
              <q-item-section class="text-center text-grey-6">
                No schedules found for this date
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>
      </q-card>
    </q-dialog>

    <!-- ID Verification Dialog -->
    <q-dialog v-model="showIdDialog">
      <q-card style="min-width: 400px">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">ID Verification</div>
          <q-space />
          <q-btn icon="mdi-close" flat round dense v-close-popup />
        </q-card-section>

        <q-card-section v-if="selectedPassengerForId">
          <div class="q-mb-md">
            <div class="text-subtitle2">{{ selectedPassengerForId.name }}</div>
            <div class="text-caption text-grey">
              {{ formatIdType(selectedPassengerForId.id_type) }}: {{ selectedPassengerForId.id_number }}
            </div>
          </div>

          <div v-if="selectedPassengerForId.id_document_url" class="text-center">
            <q-img
              :src="selectedPassengerForId.id_document_url"
              style="max-height: 300px"
              fit="contain"
              class="rounded-borders"
            />
          </div>
          <div v-else class="text-center q-pa-lg bg-grey-2 rounded-borders">
            <q-icon name="mdi-file-document" size="60px" color="grey-5" />
            <div class="text-body2 text-grey-6 q-mt-sm">No ID document uploaded</div>
          </div>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Close" v-close-popup />
          <q-btn
            color="positive"
            label="Verify & Check-in"
            icon="mdi-check"
            @click="verifyAndCheckIn"
            :loading="checkingIn"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Success Dialog -->
    <q-dialog v-model="showSuccessDialog" persistent>
      <q-card style="min-width: 300px" class="text-center">
        <q-card-section class="q-pt-lg">
          <q-avatar size="80px" color="positive" text-color="white" class="q-mb-md">
            <q-icon name="mdi-check" size="50px" />
          </q-avatar>
          <div class="text-h6">Check-in Successful!</div>
          <div class="text-body2 text-grey-7 q-mt-sm">
            {{ lastCheckInCount }} passenger{{ lastCheckInCount > 1 ? 's' : '' }} checked in
          </div>
        </q-card-section>
        <q-card-actions align="center">
          <q-btn
            flat
            label="Scan Next"
            color="primary"
            @click="closeSuccessAndScanNext"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { format } from 'date-fns';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import QrScanner from '@/components/QrScanner.vue';
import type { Schedule, CheckInLookupResponse, CheckInPassenger } from '@/types';

const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, formatDateTime, getStatusColor, getPassengerTypeColor } = useFormatters();

// Refs
const scannerRef = ref<InstanceType<typeof QrScanner> | null>(null);

// State
const scanTab = ref('scan');
const searchQuery = ref('');
const searching = ref(false);
const loading = ref(false);
const checkingIn = ref(false);
const lookupResult = ref<CheckInLookupResponse | null>(null);
const selectedPassengers = ref<number[]>([]);
const recentSearches = ref<string[]>([]);

// Schedule Selection
const showScheduleSelector = ref(false);
const scheduleDate = ref(format(new Date(), 'yyyy-MM-dd'));
const schedules = ref<Schedule[]>([]);
const loadingSchedules = ref(false);
const activeSchedule = ref<Schedule | null>(null);

// Stats
const stats = ref<{ total: number; checked_in: number; pending: number } | null>(null);

// ID Verification
const showIdDialog = ref(false);
const selectedPassengerForId = ref<CheckInPassenger | null>(null);

// Success Dialog
const showSuccessDialog = ref(false);
const lastCheckInCount = ref(0);

// Computed
const pendingPassengers = computed(() => {
  return lookupResult.value?.passengers.filter(p => p.boarding_status !== 'checked_in') || [];
});

// Methods
function formatBoardingStatus(status: string): string {
  const labels: Record<string, string> = {
    pending: 'Pending',
    checked_in: 'Checked In',
    boarded: 'Boarded',
    no_show: 'No Show',
  };
  return labels[status] || status;
}

function formatIdType(type: string | null): string {
  if (!type) return 'ID';
  const labels: Record<string, string> = {
    passport: 'Passport',
    national_id: 'National ID',
    drivers_license: "Driver's License",
    postal_id: 'Postal ID',
    voters_id: "Voter's ID",
    prc_id: 'PRC ID',
    senior_citizen_id: 'Senior Citizen ID',
    pwd_id: 'PWD ID',
    company_id: 'Company ID',
    school_id: 'School ID',
    other: 'Other ID',
  };
  return labels[type] || type;
}

async function handleScan(code: string) {
  await lookupBooking(code);
}

function handleScanError(error: Error) {
  console.error('Scanner error:', error);
  notify.error('Scanner error: ' + error.message);
}

async function searchBooking() {
  if (!searchQuery.value) return;
  
  // Add to recent searches
  if (!recentSearches.value.includes(searchQuery.value)) {
    recentSearches.value.unshift(searchQuery.value);
    if (recentSearches.value.length > 5) {
      recentSearches.value.pop();
    }
  }

  await lookupBooking(searchQuery.value);
}

async function lookupBooking(query: string) {
  loading.value = true;
  searching.value = true;
  selectedPassengers.value = [];

  try {
    lookupResult.value = await operatorService.lookupCheckIn(query);
    
    // Update stats
    if (lookupResult.value) {
      stats.value = lookupResult.value.summary;
    }
  } catch (error) {
    notify.apiError(error);
    lookupResult.value = null;
  } finally {
    loading.value = false;
    searching.value = false;
  }
}

async function checkInSingle(passengerId: number) {
  await processCheckIn([passengerId]);
}

async function checkInSelected() {
  if (selectedPassengers.value.length === 0) return;
  await processCheckIn(selectedPassengers.value);
}

async function checkInAll() {
  const ids = pendingPassengers.value.map(p => p.id);
  await processCheckIn(ids);
}

async function processCheckIn(passengerIds: number[]) {
  if (!lookupResult.value) return;

  checkingIn.value = true;

  try {
    const response = await operatorService.processCheckIn({
      booking_reference: lookupResult.value.booking.reference,
      passenger_ids: passengerIds,
      id_verified: true,
    });

    // Update the lookup result
    response.checked_in.forEach(checkedIn => {
      const passenger = lookupResult.value!.passengers.find(p => p.id === checkedIn.passenger_id);
      if (passenger) {
        passenger.boarding_status = 'checked_in';
        passenger.checked_in_at = checkedIn.checked_in_at;
      }
    });

    // Update stats
    stats.value = response.summary;
    lookupResult.value!.summary = response.summary;

    // Clear selection
    selectedPassengers.value = [];

    // Show success
    lastCheckInCount.value = response.checked_in.length;
    showSuccessDialog.value = true;

    // Play success sound
    playSuccessSound();
  } catch (error) {
    notify.apiError(error);
  } finally {
    checkingIn.value = false;
  }
}

function showIdVerification(passenger: CheckInPassenger) {
  selectedPassengerForId.value = passenger;
  showIdDialog.value = true;
}

async function verifyAndCheckIn() {
  if (!selectedPassengerForId.value) return;
  
  await processCheckIn([selectedPassengerForId.value.id]);
  showIdDialog.value = false;
  selectedPassengerForId.value = null;
}

function clearResult() {
  lookupResult.value = null;
  selectedPassengers.value = [];
  searchQuery.value = '';
  
  // Resume scanning
  scannerRef.value?.resumeScanning();
}

function closeSuccessAndScanNext() {
  showSuccessDialog.value = false;
  
  // If all passengers are checked in, clear and scan next
  if (pendingPassengers.value.length === 0) {
    clearResult();
  }
}

function playSuccessSound() {
  const audioContext = new (window.AudioContext || (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext)();
  const oscillator = audioContext.createOscillator();
  const gainNode = audioContext.createGain();

  oscillator.connect(gainNode);
  gainNode.connect(audioContext.destination);

  // Play a pleasant success tone
  oscillator.frequency.value = 880;
  oscillator.type = 'sine';
  gainNode.gain.value = 0.3;

  oscillator.start();
  setTimeout(() => {
    oscillator.frequency.value = 1100;
  }, 100);
  setTimeout(() => oscillator.stop(), 200);
}

// Schedule Management
async function loadSchedules() {
  loadingSchedules.value = true;
  try {
    const result = await operatorService.getSchedules({ 
      date_from: scheduleDate.value,
      date_to: scheduleDate.value,
    });
    schedules.value = result.data;
  } catch (error) {
    notify.apiError(error);
  } finally {
    loadingSchedules.value = false;
  }
}

function selectSchedule(schedule: Schedule) {
  activeSchedule.value = schedule;
  showScheduleSelector.value = false;
  
  // Load stats for this schedule
  loadScheduleStats(schedule.id);
}

async function loadScheduleStats(scheduleId: number) {
  try {
    const manifest = await operatorService.getCheckInManifest(scheduleId);
    
    // Calculate stats from manifest
    let total = 0;
    let checkedIn = 0;
    
    manifest.forEach(booking => {
      total += booking.summary.total;
      checkedIn += booking.summary.checked_in;
    });
    
    stats.value = {
      total,
      checked_in: checkedIn,
      pending: total - checkedIn,
    };
  } catch (error) {
    console.error('Failed to load schedule stats:', error);
  }
}

onMounted(() => {
  loadSchedules();
});
</script>

<style lang="scss" scoped>
.bg-positive-1 {
  background-color: rgba(33, 186, 69, 0.1);
}

.bg-warning-1 {
  background-color: rgba(255, 193, 7, 0.1);
}
</style>
