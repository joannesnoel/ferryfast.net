<template>
  <q-page class="q-pa-md">
    <div class="page-narrow">
      <BookingStepper :current="2" />

      <!-- Trip Summary Card -->
      <q-card class="q-mb-lg bg-primary text-white">
        <q-card-section>
          <div class="row items-center no-wrap">
            <div class="col">
              <div class="text-subtitle1 text-weight-bold">
                {{ schedule?.route?.origin_port?.name }}
                <q-icon name="mdi-arrow-right" class="q-mx-xs" />
                {{ schedule?.route?.destination_port?.name }}
              </div>
              <div class="text-body2 q-mt-xs">
                {{ formatDate(schedule?.departure_date, 'EEE, MMM d, yyyy') }}
                at {{ formatTime(schedule?.departure_time) }}
                <span class="q-mx-xs">·</span>
                {{ schedule?.vessel?.name }}
              </div>
            </div>
            <div class="col-auto">
              <q-btn flat dense :label="$q.screen.gt.xs ? 'Change' : undefined" icon="mdi-pencil" @click="goBack" />
            </div>
          </div>
        </q-card-section>
      </q-card>

      <!-- Loading State -->
      <div v-if="loading" class="text-center q-py-xl">
        <q-spinner-dots size="50px" color="primary" />
        <div class="q-mt-md text-grey-7">Loading accommodations...</div>
      </div>

      <!-- Accommodation Selection -->
      <template v-else>
        <div class="text-h5 q-mb-xs">Select Accommodation</div>
        <p class="text-body2 text-grey-7 q-mb-lg">
          Choose a seat class for each of your {{ seatedPassengers }} seated passenger{{ seatedPassengers > 1 ? 's' : '' }}
          ({{ passengerSummary }}).
          <span v-if="searchParams.infants > 0">Infants travel on an adult's lap and do not need a seat.</span>
        </p>

        <q-banner v-if="availableAccommodations.length === 0" class="bg-amber-1 text-amber-9 q-mb-lg" rounded>
          <template #avatar>
            <q-icon name="mdi-alert-circle-outline" />
          </template>
          This sailing has no accommodation open for booking. Please pick a different schedule.
        </q-banner>

        <!-- Accommodation Cards -->
        <div class="q-mb-xl">
          <q-card
            v-for="acc in availableAccommodations"
            :key="acc.id"
            class="accommodation-card q-mb-md"
            :class="{
              'accommodation-card--unavailable': acc.available_slots === 0,
              'accommodation-card--selected': getSelectedQuantity(acc.id) > 0,
            }"
          >
            <q-card-section>
              <div class="row items-center q-col-gutter-md">
                <!-- Accommodation Info -->
                <div class="col-12 col-sm-5">
                  <div class="row items-center no-wrap">
                    <q-avatar
                      :style="avatarStyle(acc)"
                      text-color="white"
                      size="48px"
                      class="q-mr-md"
                    >
                      <q-icon :name="acc.vessel_accommodation?.accommodation_class?.icon || 'mdi-seat'" />
                    </q-avatar>
                    <div>
                      <div class="text-subtitle1 text-weight-bold">
                        {{ getAccommodationClassName(acc) }}
                      </div>
                      <div class="text-caption text-grey">
                        {{ acc.vessel_accommodation?.section?.name || 'General Area' }}
                      </div>
                      <q-badge
                        v-if="acc.status === 'limited'"
                        color="warning"
                        label="Limited seats"
                        class="q-mt-xs"
                      />
                      <q-badge
                        v-else-if="acc.status === 'sold_out' || acc.available_slots === 0"
                        color="negative"
                        label="Sold out"
                        class="q-mt-xs"
                      />
                    </div>
                  </div>

                  <!-- Amenities -->
                  <div v-if="amenities(acc).length" class="q-mt-sm">
                    <q-chip
                      v-for="amenity in amenities(acc).slice(0, 3)"
                      :key="amenity"
                      dense
                      size="sm"
                      color="grey-3"
                      text-color="grey-8"
                    >
                      {{ amenity }}
                    </q-chip>
                    <q-chip v-if="amenities(acc).length > 3" dense size="sm" color="grey-3" text-color="grey-8">
                      +{{ amenities(acc).length - 3 }} more
                    </q-chip>
                  </div>
                </div>

                <!-- Availability -->
                <div class="col-6 col-sm-2">
                  <div class="text-caption text-grey">Available</div>
                  <div class="text-body1 text-weight-medium">
                    {{ acc.available_slots }} / {{ acc.total_slots || acc.total_capacity || acc.available_slots }}
                  </div>
                  <q-linear-progress
                    :value="availabilityRatio(acc)"
                    :color="availabilityRatio(acc) < 0.2 ? 'negative' : 'positive'"
                    class="q-mt-xs"
                    size="4px"
                    rounded
                  />
                </div>

                <!-- Prices -->
                <div class="col-6 col-sm-2 text-right">
                  <div class="text-caption text-grey">Fare</div>
                  <div class="text-body1 text-primary text-weight-bold">
                    {{ formatCurrency(getFareForType(acc, 'adult')) }}
                  </div>
                  <div v-if="searchParams.children > 0" class="text-caption text-grey-7">
                    Child: {{ formatCurrency(getFareForType(acc, 'child')) }}
                  </div>
                  <div v-if="searchParams.infants > 0" class="text-caption text-grey-7">
                    Infant: {{ getFareForType(acc, 'infant') > 0 ? formatCurrency(getFareForType(acc, 'infant')) : 'Free' }}
                  </div>
                </div>

                <!-- Quantity Selector -->
                <div class="col-12 col-sm-3">
                  <div class="text-caption text-grey q-mb-xs text-center">Seats</div>
                  <div class="row items-center justify-center no-wrap">
                    <q-btn
                      round
                      unelevated
                      size="sm"
                      icon="mdi-minus"
                      color="grey-3"
                      text-color="primary"
                      :disable="getSelectedQuantity(acc.id) === 0"
                      aria-label="Remove a seat"
                      @click="decreaseQuantity(acc)"
                    />
                    <div class="text-h5 q-mx-md" style="min-width: 32px; text-align: center">
                      {{ getSelectedQuantity(acc.id) }}
                    </div>
                    <q-btn
                      round
                      unelevated
                      size="sm"
                      icon="mdi-plus"
                      color="primary"
                      :disable="!canIncrease(acc)"
                      aria-label="Add a seat"
                      @click="increaseQuantity(acc)"
                    />
                  </div>
                </div>
              </div>
            </q-card-section>

            <!-- Description Expansion -->
            <q-expansion-item
              v-if="acc.vessel_accommodation?.accommodation_class?.description"
              dense
              label="View details"
              header-class="text-primary"
            >
              <q-card-section class="q-pt-none">
                <p class="text-body2 text-grey-8 q-mb-none">
                  {{ acc.vessel_accommodation.accommodation_class.description }}
                </p>
              </q-card-section>
            </q-expansion-item>
          </q-card>
        </div>

        <!-- Selection Summary -->
        <q-card v-if="selectedCount > 0" flat bordered class="q-mb-md">
          <q-card-section>
            <div class="text-subtitle1 q-mb-sm">Your selection</div>
            <q-list dense>
              <q-item v-for="[accId, selection] in bookingStore.selectedAccommodations" :key="accId">
                <q-item-section>
                  <q-item-label>{{ getAccommodationClassName(selection.accommodation) }}</q-item-label>
                  <q-item-label caption>
                    {{ selection.quantity }} seat{{ selection.quantity > 1 ? 's' : '' }}
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-item-label class="text-weight-medium">
                    {{ formatCurrency(selectionTotal(selection)) }}
                  </q-item-label>
                </q-item-section>
              </q-item>
              <q-separator class="q-my-sm" />
              <q-item>
                <q-item-section>
                  <q-item-label class="text-weight-bold">Fare subtotal</q-item-label>
                  <q-item-label caption>
                    {{ selectedCount }} of {{ seatedPassengers }} seats selected
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-item-label class="text-h6 text-primary">
                    {{ formatCurrency(previewSubtotal) }}
                  </q-item-label>
                </q-item-section>
              </q-item>
            </q-list>
          </q-card-section>
        </q-card>

        <!-- Validation Error -->
        <q-banner v-if="showValidationError" class="bg-red-1 text-red-9 q-mb-md" rounded>
          <template #avatar>
            <q-icon name="mdi-alert-circle" color="negative" />
          </template>
          Please select a seat for all {{ seatedPassengers }} passengers. You have selected {{ selectedCount }}.
        </q-banner>

        <!-- Navigation Buttons -->
        <div class="row q-col-gutter-sm q-mt-lg justify-between">
          <div class="col-12 col-sm-auto">
            <q-btn outline color="primary" label="Back to schedules" icon="mdi-arrow-left" class="full-width" @click="goBack" />
          </div>
          <div class="col-12 col-sm-auto">
            <q-btn
              color="primary"
              unelevated
              label="Continue to passengers"
              icon-right="mdi-arrow-right"
              class="full-width"
              :disable="!isValid"
              @click="continueToPassengers"
            />
          </div>
        </div>
      </template>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useQuasar } from 'quasar';
import { useBookingStore, type AccommodationSelection } from '@/stores/booking';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { passengerService } from '@/services';
import { getAccommodationClassId, getAccommodationClassName, getFareForType } from '@/utils/pricing';
import BookingStepper from '@/components/BookingStepper.vue';
import type { ScheduleAccommodation, PassengerForm } from '@/types';

const $q = useQuasar();
const router = useRouter();
const route = useRoute();
const bookingStore = useBookingStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime } = useFormatters();

// State
const loading = ref(false);
const showValidationError = ref(false);

const schedule = computed(() => bookingStore.schedule);

// Passenger counts from the search query
const searchParams = computed(() => ({
  adults: parseInt(route.query.adults as string) || 1,
  children: parseInt(route.query.children as string) || 0,
  infants: parseInt(route.query.infants as string) || 0,
}));

// Infants sit on an adult's lap and do not take a seat
const seatedPassengers = computed(() => searchParams.value.adults + searchParams.value.children);

const passengerSummary = computed(() => {
  const parts = [];
  const { adults, children, infants } = searchParams.value;
  if (adults) parts.push(`${adults} adult${adults > 1 ? 's' : ''}`);
  if (children) parts.push(`${children} child${children > 1 ? 'ren' : ''}`);
  if (infants) parts.push(`${infants} infant${infants > 1 ? 's' : ''}`);
  return parts.join(', ');
});

const availableAccommodations = computed(
  () => schedule.value?.accommodations?.filter((acc) => acc.status !== 'closed') || []
);

const selectedCount = computed(() => bookingStore.selectedSeatCount);

/**
 * Preview total before passengers are assigned: adults fill seats first,
 * then children, mirroring how the passenger list is built below.
 */
const previewSubtotal = computed(() => {
  let adultsLeft = searchParams.value.adults;
  let childrenLeft = searchParams.value.children;
  let total = 0;
  bookingStore.selectedAccommodations.forEach(({ accommodation, quantity }) => {
    for (let i = 0; i < quantity; i++) {
      if (adultsLeft > 0) {
        total += getFareForType(accommodation, 'adult');
        adultsLeft--;
      } else if (childrenLeft > 0) {
        total += getFareForType(accommodation, 'child');
        childrenLeft--;
      }
    }
  });
  // Infants ride with the first selected accommodation
  const first = bookingStore.selectedAccommodations.values().next().value as AccommodationSelection | undefined;
  if (first) {
    total += getFareForType(first.accommodation, 'infant') * searchParams.value.infants;
  }
  return total;
});

const isValid = computed(() => selectedCount.value === seatedPassengers.value && seatedPassengers.value > 0);

// Methods
function selectionTotal(selection: AccommodationSelection): number {
  return getFareForType(selection.accommodation, 'adult') * selection.quantity;
}

function amenities(acc: ScheduleAccommodation): string[] {
  return acc.vessel_accommodation?.accommodation_class?.amenities || acc.accommodation_class?.amenities || [];
}

function availabilityRatio(acc: ScheduleAccommodation): number {
  const total = acc.total_slots || acc.total_capacity || 0;
  return total > 0 ? acc.available_slots / total : acc.available_slots > 0 ? 1 : 0;
}

function avatarStyle(acc: ScheduleAccommodation) {
  const color = acc.vessel_accommodation?.accommodation_class?.color_code;
  // Class colours are stored as hex codes; fall back to the brand colour
  return { backgroundColor: color && color.startsWith('#') ? color : 'var(--q-primary)' };
}

function getSelectedQuantity(accommodationId: number): number {
  return bookingStore.selectedAccommodations.get(accommodationId)?.quantity || 0;
}

function canIncrease(acc: ScheduleAccommodation): boolean {
  const currentQty = getSelectedQuantity(acc.id);
  const remainingToSelect = seatedPassengers.value - selectedCount.value;
  return acc.available_slots > currentQty && remainingToSelect > 0;
}

function increaseQuantity(acc: ScheduleAccommodation) {
  const currentQty = getSelectedQuantity(acc.id);
  if (canIncrease(acc)) {
    bookingStore.selectAccommodation(acc.id, acc, currentQty + 1);
    showValidationError.value = false;
  }
}

function decreaseQuantity(acc: ScheduleAccommodation) {
  const currentQty = getSelectedQuantity(acc.id);
  if (currentQty > 0) {
    bookingStore.selectAccommodation(acc.id, acc, currentQty - 1);
  }
}

function goBack() {
  router.push({ name: 'schedules', query: route.query });
}

function blankPassenger(type: PassengerForm['type'], accommodationClassId: number): PassengerForm {
  return {
    type,
    accommodation_class_id: accommodationClassId,
    first_name: '',
    last_name: '',
    gender: undefined,
    birthdate: undefined,
    nationality: 'PH',
    special_requests: undefined,
    requires_assistance: false,
  };
}

function continueToPassengers() {
  if (!isValid.value) {
    showValidationError.value = true;
    notify.error('Please select a seat for every passenger');
    return;
  }

  const { adults, children, infants } = searchParams.value;
  let adultsRemaining = adults;
  let childrenRemaining = children;

  // Keep names already typed if the traveller came back to change seats
  const previous = bookingStore.passengers;
  const passengers: PassengerForm[] = [];

  // Seated passengers: adults fill seats first, then children
  bookingStore.selectedAccommodations.forEach(({ accommodation, quantity }) => {
    const classId = getAccommodationClassId(accommodation);
    for (let i = 0; i < quantity; i++) {
      let type: PassengerForm['type'];
      if (adultsRemaining > 0) {
        type = 'adult';
        adultsRemaining--;
      } else {
        type = 'child';
        childrenRemaining--;
      }
      passengers.push(blankPassenger(type, classId));
    }
  });

  // Infants have no seat; they are attached to the first selected accommodation
  const first = bookingStore.selectedAccommodations.values().next().value as AccommodationSelection | undefined;
  const infantClassId = first ? getAccommodationClassId(first.accommodation) : 0;
  for (let i = 0; i < infants; i++) {
    passengers.push(blankPassenger('infant', infantClassId));
  }

  // Carry over details typed earlier for the same passenger slot
  passengers.forEach((p, index) => {
    const prev = previous[index];
    if (prev && prev.type === p.type) {
      Object.assign(p, prev, { accommodation_class_id: p.accommodation_class_id });
    }
  });

  bookingStore.setPassengers(passengers);
  bookingStore.setCurrentStep(3);

  router.push({ name: 'booking-passengers', query: route.query });
}

async function loadSchedule() {
  const scheduleId = parseInt(route.query.schedule as string);

  if (!scheduleId) {
    notify.error('No schedule selected');
    router.push({ name: 'search' });
    return;
  }

  // Search results do not include accommodations, so fetch the full schedule
  const needsFetch =
    !schedule.value ||
    schedule.value.id !== scheduleId ||
    !schedule.value.accommodations ||
    schedule.value.accommodations.length === 0;

  if (needsFetch) {
    loading.value = true;
    try {
      const fetchedSchedule = await passengerService.getSchedule(scheduleId);
      bookingStore.setSchedule(fetchedSchedule);
    } catch (error) {
      notify.apiError(error, 'This schedule is no longer available for booking');
      router.push({ name: 'search', query: route.query });
    } finally {
      loading.value = false;
    }
  }
}

onMounted(() => {
  bookingStore.initialize();
  loadSchedule();
});
</script>

<style lang="scss" scoped>
.accommodation-card {
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
  border: 2px solid transparent;

  &--selected {
    border-color: var(--q-primary);
    background-color: rgba(11, 99, 179, 0.04);
  }

  &--unavailable {
    opacity: 0.6;
  }
}
</style>
