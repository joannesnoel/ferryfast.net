<template>
  <q-page class="q-pa-md">
    <div class="row justify-center">
      <div class="col-12 col-md-10 col-lg-8">
        <!-- Booking Progress -->
        <q-stepper
          v-model="step"
          flat
          color="primary"
          animated
          class="q-mb-lg bg-transparent"
          header-nav
        >
          <q-step :name="1" title="Schedule" icon="mdi-calendar-clock" :done="true" />
          <q-step :name="2" title="Accommodation" icon="mdi-seat" :done="false" />
          <q-step :name="3" title="Passengers" icon="mdi-account-group" :done="false" />
          <q-step :name="4" title="Review" icon="mdi-clipboard-check" :done="false" />
          <q-step :name="5" title="Payment" icon="mdi-credit-card" :done="false" />
        </q-stepper>

        <!-- Trip Summary Card -->
        <q-card class="q-mb-lg bg-primary text-white">
          <q-card-section>
            <div class="row items-center">
              <div class="col">
                <div class="text-h6">
                  {{ schedule?.route?.origin_port?.name }}
                  <q-icon name="mdi-arrow-right" class="q-mx-sm" />
                  {{ schedule?.route?.destination_port?.name }}
                </div>
                <div class="text-body2 q-mt-xs">
                  {{ formatDate(schedule?.departure_date || '', 'EEEE, MMMM d, yyyy') }}
                  at {{ formatTime(schedule?.departure_time || '') }}
                  <q-separator vertical class="q-mx-sm bg-white-5" />
                  {{ schedule?.vessel?.name }}
                </div>
              </div>
              <div class="col-auto">
                <q-btn
                  flat
                  label="Change"
                  icon="mdi-pencil"
                  @click="goBack"
                />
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
          <div class="text-h5 q-mb-md">Select Accommodation</div>
          <p class="text-body2 text-grey-7 q-mb-lg">
            Choose accommodation class for each passenger requiring a seat: {{ totalPassengers }}
            ({{ passengerSummary }})
            <span v-if="searchParams.infants > 0" class="text-caption"><br/>Note: Infants ({{ searchParams.infants }}) don't require separate seats</span>
          </p>

          <!-- Accommodation Cards -->
          <div class="q-gutter-md q-mb-xl">
            <q-card
              v-for="acc in availableAccommodations"
              :key="acc.id"
              class="accommodation-card"
              :class="{ 
                'accommodation-card--unavailable': acc.available_slots === 0,
                'accommodation-card--selected': getSelectedQuantity(acc.id) > 0
              }"
            >
              <q-card-section>
                <div class="row items-center q-col-gutter-md">
                  <!-- Accommodation Info -->
                  <div class="col-12 col-sm-5">
                    <div class="row items-center no-wrap">
                      <q-avatar
                        :color="acc.vessel_accommodation?.accommodation_class?.color_code || 'primary'"
                        text-color="white"
                        size="50px"
                        class="q-mr-md"
                      >
                        <q-icon :name="acc.vessel_accommodation?.accommodation_class?.icon || 'mdi-seat'" />
                      </q-avatar>
                      <div>
                        <div class="text-h6">
                          {{ acc.vessel_accommodation?.accommodation_class?.name }}
                        </div>
                        <div class="text-caption text-grey">
                          {{ acc.vessel_accommodation?.section?.name || 'General Area' }}
                        </div>
                        <q-badge
                          v-if="acc.status === 'limited'"
                          color="warning"
                          label="Limited Seats"
                          class="q-mt-xs"
                        />
                        <q-badge
                          v-else-if="acc.status === 'sold_out'"
                          color="negative"
                          label="Sold Out"
                          class="q-mt-xs"
                        />
                      </div>
                    </div>
                    
                    <!-- Amenities -->
                    <div v-if="acc.vessel_accommodation?.accommodation_class?.amenities?.length" class="q-mt-md">
                      <q-chip
                        v-for="amenity in acc.vessel_accommodation.accommodation_class.amenities.slice(0, 3)"
                        :key="amenity"
                        dense
                        size="sm"
                        color="grey-3"
                        text-color="grey-8"
                      >
                        {{ amenity }}
                      </q-chip>
                      <q-chip
                        v-if="acc.vessel_accommodation.accommodation_class.amenities.length > 3"
                        dense
                        size="sm"
                        color="grey-3"
                        text-color="grey-8"
                      >
                        +{{ acc.vessel_accommodation.accommodation_class.amenities.length - 3 }} more
                      </q-chip>
                    </div>
                  </div>

                  <!-- Availability -->
                  <div class="col-6 col-sm-2">
                    <div class="text-caption text-grey">Available</div>
                    <div class="text-body1 text-weight-medium">
                      {{ acc.available_slots }} / {{ acc.total_slots }}
                    </div>
                    <q-linear-progress
                      :value="acc.available_slots / acc.total_slots"
                      :color="acc.available_slots / acc.total_slots < 0.2 ? 'negative' : 'positive'"
                      class="q-mt-xs"
                      size="4px"
                      rounded
                    />
                  </div>

                  <!-- Prices -->
                  <div class="col-6 col-sm-2 text-right">
                    <div class="text-caption text-grey">Fares</div>
                    <div class="text-body1 text-primary text-weight-bold">
                      {{ formatCurrency(acc.adult_price || acc.price) }}
                    </div>
                    <div class="text-caption text-grey-7">
                      Child: {{ formatCurrency(acc.child_price || (acc.adult_price || acc.price) * 0.5) }}
                    </div>
                    <div class="text-caption text-grey-7" v-if="searchParams.infants > 0">
                      Infant: {{ acc.infant_price > 0 ? formatCurrency(acc.infant_price) : 'Free' }}
                    </div>
                  </div>

                  <!-- Quantity Selector -->
                  <div class="col-12 col-sm-3">
                    <div class="text-caption text-grey q-mb-sm text-center">Passengers</div>
                    <div class="row items-center justify-center no-wrap">
                      <q-btn
                        round
                        flat
                        icon="mdi-minus"
                        color="primary"
                        :disable="getSelectedQuantity(acc.id) === 0"
                        @click="decreaseQuantity(acc)"
                      />
                      <div class="text-h5 q-mx-md" style="min-width: 40px; text-align: center">
                        {{ getSelectedQuantity(acc.id) }}
                      </div>
                      <q-btn
                        round
                        flat
                        icon="mdi-plus"
                        color="primary"
                        :disable="!canIncrease(acc)"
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
                label="View Details"
                header-class="text-primary"
              >
                <q-card-section class="q-pt-none">
                  <p class="text-body2 text-grey-8">
                    {{ acc.vessel_accommodation.accommodation_class.description }}
                  </p>
                </q-card-section>
              </q-expansion-item>
            </q-card>
          </div>

          <!-- Selection Summary -->
          <q-card v-if="selectedCount > 0" class="bg-grey-1">
            <q-card-section>
              <div class="text-subtitle1 q-mb-sm">Selection Summary</div>
              <q-list dense>
                <q-item v-for="[accId, selection] in bookingStore.selectedAccommodations" :key="accId">
                  <q-item-section>
                    <q-item-label>
                      {{ selection.accommodation.vessel_accommodation?.accommodation_class?.name }}
                    </q-item-label>
                    <q-item-label caption>
                      {{ selection.quantity }} passenger{{ selection.quantity > 1 ? 's' : '' }}
                    </q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <q-item-label class="text-weight-medium">
                      {{ formatCurrency(selection.accommodation.price * selection.quantity) }}
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-separator class="q-my-sm" />
                <q-item>
                  <q-item-section>
                    <q-item-label class="text-weight-bold">Subtotal</q-item-label>
                    <q-item-label caption>
                      {{ selectedCount }} of {{ totalPassengers }} passengers selected
                    </q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <q-item-label class="text-h6 text-primary">
                      {{ formatCurrency(subtotal) }}
                    </q-item-label>
                  </q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </q-card>

          <!-- Validation Error -->
          <q-banner
            v-if="showValidationError"
            class="bg-negative text-white q-mt-md"
            rounded
          >
            <template #avatar>
              <q-icon name="mdi-alert-circle" />
            </template>
            Please select accommodation for all {{ totalPassengers }} passengers.
            You have selected {{ selectedCount }}.
          </q-banner>

          <!-- Navigation Buttons -->
          <div class="row q-mt-xl q-gutter-md justify-between">
            <q-btn
              outline
              color="primary"
              label="Back to Schedules"
              icon="mdi-arrow-left"
              @click="goBack"
            />
            <q-btn
              color="primary"
              :label="`Continue to Passengers`"
              icon-right="mdi-arrow-right"
              :disable="!isValid"
              @click="continueToPassengers"
            />
          </div>
        </template>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useBookingStore } from '@/stores/booking';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { passengerService } from '@/services';
import type { Schedule, ScheduleAccommodation, PassengerForm } from '@/types';

const router = useRouter();
const route = useRoute();
const bookingStore = useBookingStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime } = useFormatters();

// State
const loading = ref(false);
const step = ref(2);
const showValidationError = ref(false);

// Get schedule from store or fetch it
const schedule = computed(() => bookingStore.schedule);

// Get passenger counts from query params
const searchParams = computed(() => ({
  adults: parseInt(route.query.adults as string) || 1,
  children: parseInt(route.query.children as string) || 0,
  infants: parseInt(route.query.infants as string) || 0,
}));

// Infants don't need their own seat/accommodation - they sit on adult's lap
const totalPassengers = computed(() => 
  searchParams.value.adults + searchParams.value.children
);

const passengerSummary = computed(() => {
  const parts = [];
  if (searchParams.value.adults) parts.push(`${searchParams.value.adults} adult${searchParams.value.adults > 1 ? 's' : ''}`);
  if (searchParams.value.children) parts.push(`${searchParams.value.children} child${searchParams.value.children > 1 ? 'ren' : ''}`);
  if (searchParams.value.infants) parts.push(`${searchParams.value.infants} infant${searchParams.value.infants > 1 ? 's' : ''}`);
  return parts.join(', ');
});

// Available accommodations from schedule
const availableAccommodations = computed(() => {
  return schedule.value?.accommodations?.filter(acc => acc.status !== 'closed') || [];
});

// Calculate selected count
const selectedCount = computed(() => {
  let count = 0;
  bookingStore.selectedAccommodations.forEach(selection => {
    count += selection.quantity;
  });
  return count;
});

// Calculate subtotal
const subtotal = computed(() => {
  let total = 0;
  bookingStore.selectedAccommodations.forEach(selection => {
    total += selection.accommodation.price * selection.quantity;
  });
  return total;
});

// Check if selection is valid
const isValid = computed(() => selectedCount.value === totalPassengers.value);

// Methods
function getSelectedQuantity(accommodationId: number): number {
  return bookingStore.selectedAccommodations.get(accommodationId)?.quantity || 0;
}

function canIncrease(acc: ScheduleAccommodation): boolean {
  const currentQty = getSelectedQuantity(acc.id);
  const remainingToSelect = totalPassengers.value - selectedCount.value;
  return (
    acc.available_slots > currentQty && 
    remainingToSelect > 0
  );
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
  router.push({
    name: 'schedules',
    query: route.query,
  });
}

function continueToPassengers() {
  if (!isValid.value) {
    showValidationError.value = true;
    notify.error('Please select accommodation for all passengers');
    return;
  }

  // Create passenger forms based on selections
  const passengers: PassengerForm[] = [];
  const { adults, children, infants } = searchParams.value;
  
  // Distribute passengers across selected accommodations
  let adultsRemaining = adults;
  let childrenRemaining = children;
  let infantsRemaining = infants;

  bookingStore.selectedAccommodations.forEach(({ accommodation, quantity }) => {
    for (let i = 0; i < quantity; i++) {
      let type: 'adult' | 'child' | 'infant';
      
      // Assign passenger type based on remaining counts
      if (adultsRemaining > 0) {
        type = 'adult';
        adultsRemaining--;
      } else if (childrenRemaining > 0) {
        type = 'child';
        childrenRemaining--;
      } else {
        type = 'infant';
        infantsRemaining--;
      }

      passengers.push({
        type,
        accommodation_class_id: accommodation.vessel_accommodation?.accommodation_class_id || 0,
        first_name: '',
        last_name: '',
        gender: undefined,
        birthdate: undefined,
        nationality: 'PH',
        id_type: undefined,
        id_number: undefined,
        special_requests: undefined,
        requires_assistance: false,
      });
    }
  });

  bookingStore.setPassengers(passengers);
  bookingStore.setCurrentStep(3);

  router.push({
    name: 'booking-passengers',
    query: route.query,
  });
}

async function loadSchedule() {
  const scheduleId = route.query.schedule as string;
  
  if (!scheduleId) {
    notify.error('No schedule selected');
    router.push({ name: 'search' });
    return;
  }

  // Always fetch full schedule details to get accommodations
  // (search results don't include accommodations array)
  const needsFetch = !schedule.value || 
    schedule.value.id !== parseInt(scheduleId) ||
    !schedule.value.accommodations ||
    schedule.value.accommodations.length === 0;

  if (needsFetch) {
    loading.value = true;
    try {
      const fetchedSchedule = await passengerService.getSchedule(parseInt(scheduleId));
      bookingStore.setSchedule(fetchedSchedule);
    } catch (error) {
      notify.apiError(error);
      router.push({ name: 'search' });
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
  transition: all 0.2s ease;
  border: 2px solid transparent;

  &:hover:not(&--unavailable) {
    border-color: var(--q-primary);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  }

  &--selected {
    border-color: var(--q-primary);
    background-color: rgba(var(--q-primary-rgb), 0.05);
  }

  &--unavailable {
    opacity: 0.6;
    cursor: not-allowed;
  }
}
</style>
