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
          <q-step :name="2" title="Accommodation" icon="mdi-seat" :done="true" />
          <q-step :name="3" title="Passengers" icon="mdi-account-group" :done="true" />
          <q-step :name="4" title="Review" icon="mdi-clipboard-check" :done="true" />
          <q-step :name="5" title="Payment" icon="mdi-credit-card" :done="false" />
        </q-stepper>

        <div class="row q-col-gutter-lg">
          <!-- Payment Info -->
          <div class="col-12 col-md-7">
            <div class="text-h5 q-mb-md">Complete Your Payment</div>

            <!-- Payment Timer -->
            <q-banner class="bg-warning-1 text-warning-9 q-mb-lg" rounded>
              <template #avatar>
                <q-icon name="mdi-clock" />
              </template>
              <div class="text-body2">
                Complete your payment within
                <strong>{{ formatCountdown(countdown) }}</strong>
                to secure your booking.
              </div>
            </q-banner>

            <!-- PayMongo Info Card -->
            <q-card class="q-mb-lg">
              <q-card-section>
                <div class="row items-center q-gutter-md">
                  <q-icon name="mdi-shield-check" size="xl" color="positive" />
                  <div class="col">
                    <div class="text-h6">Secure Payment via PayMongo</div>
                    <div class="text-body2 text-grey-7">
                      You will be redirected to PayMongo's secure checkout page to complete your payment.
                    </div>
                  </div>
                </div>
              </q-card-section>
              
              <q-separator />
              
              <q-card-section>
                <div class="text-subtitle2 q-mb-sm">Accepted Payment Methods</div>
                <div class="row q-gutter-md">
                  <div class="column items-center">
                    <q-icon name="mdi-credit-card" size="md" color="primary" />
                    <span class="text-caption">Cards</span>
                  </div>
                  <div class="column items-center">
                    <q-avatar size="md" color="blue" text-color="white">G</q-avatar>
                    <span class="text-caption">GCash</span>
                  </div>
                  <div class="column items-center">
                    <q-avatar size="md" color="green" text-color="white">M</q-avatar>
                    <span class="text-caption">Maya</span>
                  </div>
                  <div class="column items-center">
                    <q-icon name="mdi-bank" size="md" color="grey-7" />
                    <span class="text-caption">Bank</span>
                  </div>
                  <div class="column items-center">
                    <q-icon name="mdi-qrcode" size="md" color="grey-7" />
                    <span class="text-caption">QR Ph</span>
                  </div>
                </div>
              </q-card-section>
            </q-card>

            <!-- Important Notes -->
            <q-card flat bordered>
              <q-card-section>
                <div class="text-subtitle2 q-mb-sm">
                  <q-icon name="mdi-information" class="q-mr-xs" />
                  Important Notes
                </div>
                <ul class="q-pl-md q-my-none text-body2 text-grey-7">
                  <li>Do not close the browser until payment is complete</li>
                  <li>Your booking will be confirmed automatically after payment</li>
                  <li>E-tickets will be sent to your email</li>
                  <li>Bring a valid ID when boarding (for verification)</li>
                </ul>
              </q-card-section>
            </q-card>
          </div>

          <!-- Order Summary -->
          <div class="col-12 col-md-5">
            <q-card class="sticky-summary">
              <q-card-section class="bg-primary text-white">
                <div class="text-h6">Order Summary</div>
              </q-card-section>

              <q-card-section>
                <!-- Trip Info -->
                <div class="q-mb-md">
                  <div class="text-subtitle2 text-grey-7">Trip</div>
                  <div class="text-body1">
                    {{ schedule?.route?.origin_port?.name }}
                    <q-icon name="mdi-arrow-right" size="xs" class="q-mx-xs" />
                    {{ schedule?.route?.destination_port?.name }}
                  </div>
                  <div class="text-caption text-grey">
                    {{ formatDate(schedule?.departure_date || '', 'EEE, MMM d, yyyy') }}
                    at {{ formatTime(schedule?.departure_time || '') }}
                  </div>
                </div>

                <q-separator class="q-my-md" />

                <!-- Passengers -->
                <div class="q-mb-md">
                  <div class="text-subtitle2 text-grey-7">Passengers</div>
                  <div class="text-body1">{{ passengers.length }} passenger{{ passengers.length > 1 ? 's' : '' }}</div>
                  <div class="text-caption text-grey">{{ passengerSummary }}</div>
                </div>

                <q-separator class="q-my-md" />

                <!-- Price Breakdown -->
                <div class="q-gutter-y-sm">
                  <div class="row justify-between">
                    <span class="text-grey-7">Fare Subtotal</span>
                    <span>{{ formatCurrency(subtotal) }}</span>
                  </div>
                  <div v-if="platformFee > 0" class="row justify-between">
                    <span class="text-grey-7">Service Fee</span>
                    <span>{{ formatCurrency(platformFee) }}</span>
                  </div>
                </div>

                <q-separator class="q-my-md" />

                <!-- Total -->
                <div class="row justify-between items-center">
                  <span class="text-h6">Total</span>
                  <span class="text-h5 text-primary text-weight-bold">
                    {{ formatCurrency(totalAmount) }}
                  </span>
                </div>
              </q-card-section>

              <q-card-section>
                <q-btn
                  color="primary"
                  size="lg"
                  class="full-width"
                  label="Proceed to Payment"
                  icon="mdi-lock"
                  :loading="processing"
                  @click="processPayment"
                />

                <div class="text-center q-mt-md">
                  <q-icon name="mdi-lock" size="xs" class="q-mr-xs text-grey-6" />
                  <span class="text-caption text-grey-6">
                    Secured by 256-bit SSL encryption
                  </span>
                </div>
              </q-card-section>
            </q-card>
          </div>
        </div>

        <!-- Back Button -->
        <div class="row q-mt-xl">
          <q-btn
            outline
            color="primary"
            label="Back to Review"
            icon="mdi-arrow-left"
            @click="goBack"
          />
        </div>
      </div>
    </div>

    <!-- Processing Dialog -->
    <q-dialog v-model="showProcessing" persistent>
      <q-card style="min-width: 350px">
        <q-card-section class="text-center q-py-xl">
          <q-spinner-dots size="60px" color="primary" />
          <div class="text-h6 q-mt-lg">{{ processingMessage }}</div>
          <div class="text-body2 text-grey-7 q-mt-sm">
            Please wait...
          </div>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useBookingStore } from '@/stores/booking';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { passengerService } from '@/services';

const router = useRouter();
const route = useRoute();
const bookingStore = useBookingStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime } = useFormatters();

// State
const step = ref(5);
const processing = ref(false);
const showProcessing = ref(false);
const processingMessage = ref('Creating booking...');
const countdown = ref(15 * 60); // 15 minutes in seconds
let countdownInterval: ReturnType<typeof setInterval> | null = null;

// Computed
const schedule = computed(() => bookingStore.schedule);
const passengers = computed(() => bookingStore.passengers);
const contactInfo = computed(() => bookingStore.contactInfo);

const subtotal = computed(() => {
  return bookingStore.subtotal;
});

const platformFee = computed(() => {
  const fee = Math.max(subtotal.value * 0.025, 20);
  return Math.round(fee * 100) / 100;
});

const totalAmount = computed(() => subtotal.value + platformFee.value);

const passengerSummary = computed(() => {
  const adults = passengers.value.filter(p => p.type === 'adult').length;
  const children = passengers.value.filter(p => p.type === 'child').length;
  const infants = passengers.value.filter(p => p.type === 'infant').length;
  
  const parts = [];
  if (adults) parts.push(`${adults} adult${adults > 1 ? 's' : ''}`);
  if (children) parts.push(`${children} child${children > 1 ? 'ren' : ''}`);
  if (infants) parts.push(`${infants} infant${infants > 1 ? 's' : ''}`);
  return parts.join(', ');
});

// Methods
function formatCountdown(seconds: number): string {
  const mins = Math.floor(seconds / 60);
  const secs = seconds % 60;
  return `${mins}:${secs.toString().padStart(2, '0')}`;
}

function goBack() {
  router.push({
    name: 'booking-review',
    query: route.query,
  });
}

async function processPayment() {
  processing.value = true;
  showProcessing.value = true;
  processingMessage.value = 'Creating booking...';

  try {
    // Count passengers by type
    const adultCount = passengers.value.filter(p => p.type === 'adult').length;
    const childCount = passengers.value.filter(p => p.type === 'child').length;
    const infantCount = passengers.value.filter(p => p.type === 'infant').length;

    // Build accommodations array with passenger type breakdown
    const accommodations: { 
      schedule_accommodation_id: number; 
      adult_quantity: number;
      child_quantity: number;
      infant_quantity: number;
    }[] = [];
    
    bookingStore.selectedAccommodations.forEach((selection) => {
      const accClassId = selection.accommodation.vessel_accommodation?.accommodation_class_id || 
                         selection.accommodation.accommodation_class?.id;
      
      // Count how many of each passenger type are using this accommodation
      const adultsInAcc = passengers.value.filter(
        p => p.type === 'adult' && p.accommodation_class_id === accClassId
      ).length;
      const childrenInAcc = passengers.value.filter(
        p => p.type === 'child' && p.accommodation_class_id === accClassId
      ).length;
      const infantsInAcc = passengers.value.filter(
        p => p.type === 'infant' && p.accommodation_class_id === accClassId
      ).length;

      if (adultsInAcc > 0 || childrenInAcc > 0 || infantsInAcc > 0) {
        accommodations.push({
          schedule_accommodation_id: selection.accommodation.id,
          adult_quantity: adultsInAcc,
          child_quantity: childrenInAcc,
          infant_quantity: infantsInAcc,
        });
      }
    });

    // Step 1: Create the booking
    const bookingResponse = await passengerService.createBooking({
      schedule_id: schedule.value!.id,
      contact_name: contactInfo.value.name,
      contact_email: contactInfo.value.email,
      contact_phone: contactInfo.value.phone,
      adult_count: adultCount,
      child_count: childCount,
      infant_count: infantCount,
      accommodations: accommodations,
    });

    // Store the booking
    bookingStore.setCurrentBooking(bookingResponse.booking);
    const bookingReference = bookingResponse.booking_reference;

    // Step 2: Add passengers to the booking
    processingMessage.value = 'Adding passengers...';
    
    const passengersWithAccommodation = passengers.value.map(p => {
      // Find the schedule_accommodation_id for this passenger's accommodation class
      let scheduleAccommodationId = 0;
      bookingStore.selectedAccommodations.forEach((selection) => {
        if (selection.accommodation.vessel_accommodation?.accommodation_class_id === p.accommodation_class_id ||
            selection.accommodation.accommodation_class?.id === p.accommodation_class_id) {
          scheduleAccommodationId = selection.accommodation.id;
        }
      });
      return {
        ...p,
        schedule_accommodation_id: scheduleAccommodationId,
      };
    });

    await passengerService.addPassengers(bookingReference, passengersWithAccommodation);

    // Step 3: Create PayMongo checkout session
    processingMessage.value = 'Redirecting to payment...';
    
    const baseUrl = window.location.origin;
    const successUrl = `${baseUrl}/booking/confirmation/${bookingReference}`;
    const cancelUrl = `${baseUrl}/booking/payment?schedule=${schedule.value!.id}`;

    const checkoutResult = await passengerService.createCheckoutSession(
      bookingReference,
      successUrl,
      cancelUrl
    );

    // Step 4: Redirect to PayMongo checkout
    window.location.href = checkoutResult.checkout_url;

  } catch (error) {
    notify.apiError(error);
    showProcessing.value = false;
  } finally {
    processing.value = false;
  }
}

// Countdown timer
function startCountdown() {
  countdownInterval = setInterval(() => {
    if (countdown.value > 0) {
      countdown.value--;
    } else {
      if (countdownInterval) clearInterval(countdownInterval);
      notify.warning('Your booking session has expired. Please start again.');
      router.push({ name: 'search' });
    }
  }, 1000);
}

onMounted(() => {
  bookingStore.initialize();

  // Check if we have required data
  if (!schedule.value || passengers.value.length === 0 || !contactInfo.value.name) {
    notify.error('Please complete the previous steps first');
    router.push({ name: 'search' });
    return;
  }

  startCountdown();
});

onUnmounted(() => {
  if (countdownInterval) clearInterval(countdownInterval);
});
</script>

<style lang="scss" scoped>
.sticky-summary {
  position: sticky;
  top: 80px;
}

@media (max-width: 1023px) {
  .sticky-summary {
    position: relative;
    top: 0;
  }
}
</style>
