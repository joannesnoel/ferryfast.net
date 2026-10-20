<template>
  <q-page class="q-pa-md">
    <div class="page-narrow">
      <BookingStepper :current="5" />

      <div class="row q-col-gutter-lg">
        <!-- Payment Info -->
        <div class="col-12 col-md-7">
          <div class="text-h5 q-mb-md">Complete Your Payment</div>

          <!-- Payment Timer -->
          <q-banner class="q-mb-lg" :class="countdown < 120 ? 'bg-red-1 text-red-9' : 'bg-amber-1 text-amber-9'" rounded>
            <template #avatar>
              <q-icon name="mdi-timer-outline" :color="countdown < 120 ? 'negative' : 'amber-9'" />
            </template>
            <div class="text-body2">
              Complete your payment within
              <strong>{{ formatCountdown(countdown) }}</strong>
              to keep your seats.
            </div>
          </q-banner>

          <!-- PayMongo Info Card -->
          <q-card class="q-mb-lg">
            <q-card-section>
              <div class="row items-center no-wrap">
                <q-icon name="mdi-shield-check-outline" size="xl" color="positive" class="q-mr-md" />
                <div class="col">
                  <div class="text-subtitle1 text-weight-bold">Secure payment via PayMongo</div>
                  <div class="text-body2 text-grey-7">
                    You will be redirected to PayMongo's secure checkout page to complete your payment.
                  </div>
                </div>
              </div>
            </q-card-section>

            <q-separator />

            <q-card-section>
              <div class="text-subtitle2 q-mb-sm">Accepted payment methods</div>
              <div class="row q-col-gutter-md">
                <div v-for="method in paymentMethods" :key="method.label" class="col-4 col-sm-auto">
                  <div class="column items-center">
                    <q-avatar size="40px" :color="method.color" text-color="white">
                      <q-icon v-if="method.icon" :name="method.icon" />
                      <span v-else class="text-weight-bold">{{ method.letter }}</span>
                    </q-avatar>
                    <span class="text-caption q-mt-xs">{{ method.label }}</span>
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Important Notes -->
          <q-card flat bordered>
            <q-card-section>
              <div class="text-subtitle2 q-mb-sm">
                <q-icon name="mdi-information-outline" class="q-mr-xs" />
                Good to know
              </div>
              <ul class="q-pl-md q-my-none text-body2 text-grey-7">
                <li>Keep this tab open until the payment is complete</li>
                <li>Your booking is confirmed automatically after payment</li>
                <li>E-tickets are sent to {{ contactInfo.email }}</li>
                <li>Bring a valid ID for check-in at the port</li>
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
                <div class="text-caption text-grey-7">Trip</div>
                <div class="text-body1">
                  {{ schedule?.route?.origin_port?.name }}
                  <q-icon name="mdi-arrow-right" size="xs" class="q-mx-xs" />
                  {{ schedule?.route?.destination_port?.name }}
                </div>
                <div class="text-caption text-grey">
                  {{ formatDate(schedule?.departure_date, 'EEE, MMM d, yyyy') }}
                  at {{ formatTime(schedule?.departure_time) }}
                </div>
              </div>

              <q-separator class="q-my-md" />

              <!-- Passengers -->
              <div class="q-mb-md">
                <div class="text-caption text-grey-7">Passengers</div>
                <div class="text-body1">{{ passengers.length }} passenger{{ passengers.length > 1 ? 's' : '' }}</div>
                <div class="text-caption text-grey">{{ passengerSummary }}</div>
              </div>

              <q-separator class="q-my-md" />

              <!-- Price Breakdown -->
              <div class="q-gutter-y-sm">
                <div class="row justify-between">
                  <span class="text-grey-7">Fare subtotal</span>
                  <span>{{ formatCurrency(bookingStore.subtotal) }}</span>
                </div>
                <div v-if="bookingStore.platformFee > 0" class="row justify-between">
                  <span class="text-grey-7">Service fee</span>
                  <span>{{ formatCurrency(bookingStore.platformFee) }}</span>
                </div>
              </div>

              <q-separator class="q-my-md" />

              <!-- Total -->
              <div class="row justify-between items-center">
                <span class="text-h6">Total</span>
                <span class="text-h5 text-primary text-weight-bold">
                  {{ formatCurrency(bookingStore.totalAmount) }}
                </span>
              </div>
            </q-card-section>

            <q-card-section>
              <q-btn
                color="primary"
                unelevated
                size="lg"
                class="full-width"
                :label="hasPendingBooking ? 'Continue to payment' : 'Pay now'"
                icon="mdi-lock-outline"
                :loading="processing"
                @click="processPayment"
              />

              <div class="text-center q-mt-md">
                <q-icon name="mdi-lock-outline" size="xs" class="q-mr-xs text-grey-6" />
                <span class="text-caption text-grey-6">Payments are encrypted and handled by PayMongo</span>
              </div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <!-- Back Button -->
      <div class="row q-mt-xl">
        <q-btn outline color="primary" label="Back to review" icon="mdi-arrow-left" @click="goBack" />
      </div>
    </div>

    <!-- Processing Dialog -->
    <q-dialog v-model="showProcessing" persistent>
      <q-card style="width: 350px; max-width: 100%">
        <q-card-section class="text-center q-py-xl">
          <q-spinner-dots size="60px" color="primary" />
          <div class="text-h6 q-mt-lg">{{ processingMessage }}</div>
          <div class="text-body2 text-grey-7 q-mt-sm">Please wait...</div>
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
import { getAccommodationClassId } from '@/utils/pricing';
import BookingStepper from '@/components/BookingStepper.vue';

const router = useRouter();
const route = useRoute();
const bookingStore = useBookingStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, formatPassengerCount } = useFormatters();

// State
const processing = ref(false);
const showProcessing = ref(false);
const processingMessage = ref('Creating booking...');
const countdown = ref(15 * 60); // 15 minutes in seconds
let countdownInterval: ReturnType<typeof setInterval> | null = null;

const paymentMethods = [
  { label: 'Cards', icon: 'mdi-credit-card-outline', color: 'primary' },
  { label: 'GCash', letter: 'G', color: 'blue-7' },
  { label: 'Maya', letter: 'M', color: 'green-7' },
  { label: 'Bank', icon: 'mdi-bank-outline', color: 'grey-7' },
  { label: 'QR Ph', icon: 'mdi-qrcode', color: 'grey-7' },
];

// Computed
const schedule = computed(() => bookingStore.schedule);
const passengers = computed(() => bookingStore.passengers);
const contactInfo = computed(() => bookingStore.contactInfo);

const passengerSummary = computed(() =>
  formatPassengerCount(bookingStore.adultCount, bookingStore.childCount, bookingStore.infantCount)
);

/** A booking was already created for this exact selection (e.g. the user came back from PayMongo). */
const hasPendingBooking = computed(() => {
  const pending = bookingStore.pendingBooking;
  if (!pending || !schedule.value || pending.scheduleId !== schedule.value.id) return false;
  return new Date(pending.expiresAt).getTime() > Date.now();
});

// Methods
function formatCountdown(seconds: number): string {
  const mins = Math.floor(seconds / 60);
  const secs = seconds % 60;
  return `${mins}:${secs.toString().padStart(2, '0')}`;
}

function goBack() {
  router.push({ name: 'booking-review', query: route.query });
}

async function createBookingOnApi(): Promise<string> {
  // Group seats per schedule accommodation with a per-type breakdown
  const accommodations: {
    schedule_accommodation_id: number;
    adult_quantity: number;
    child_quantity: number;
    infant_quantity: number;
  }[] = [];

  bookingStore.selectedAccommodations.forEach((selection) => {
    const accClassId = getAccommodationClassId(selection.accommodation);
    const inThisClass = passengers.value.filter((p) => p.accommodation_class_id === accClassId);
    const adultsInAcc = inThisClass.filter((p) => p.type === 'adult').length;
    const childrenInAcc = inThisClass.filter((p) => p.type === 'child').length;
    const infantsInAcc = inThisClass.filter((p) => p.type === 'infant').length;

    if (adultsInAcc > 0 || childrenInAcc > 0 || infantsInAcc > 0) {
      accommodations.push({
        schedule_accommodation_id: selection.accommodation.id,
        adult_quantity: adultsInAcc,
        child_quantity: childrenInAcc,
        infant_quantity: infantsInAcc,
      });
    }
  });

  // Step 1: Create the booking (reserves the seats)
  processingMessage.value = 'Reserving your seats...';
  const bookingResponse = await passengerService.createBooking({
    schedule_id: schedule.value!.id,
    contact_name: contactInfo.value.name,
    contact_email: contactInfo.value.email,
    contact_phone: contactInfo.value.phone,
    adult_count: bookingStore.adultCount,
    child_count: bookingStore.childCount,
    infant_count: bookingStore.infantCount,
    accommodations,
  });

  bookingStore.setCurrentBooking(bookingResponse.booking);
  const bookingReference = bookingResponse.booking_reference;

  // Step 2: Add passengers to the booking
  processingMessage.value = 'Saving passenger details...';
  const passengersWithAccommodation = passengers.value.map((p) => ({
    ...p,
    schedule_accommodation_id: bookingStore.findAccommodationForClass(p.accommodation_class_id)?.id || 0,
  }));
  await passengerService.addPassengers(bookingReference, passengersWithAccommodation);

  bookingStore.setPendingBooking(bookingReference, bookingResponse.expires_at);
  return bookingReference;
}

async function processPayment() {
  processing.value = true;
  showProcessing.value = true;

  try {
    // Reuse the booking already created for this selection instead of
    // reserving the same seats a second time.
    const bookingReference = hasPendingBooking.value
      ? bookingStore.pendingBooking!.reference
      : await createBookingOnApi();

    // Step 3: Create PayMongo checkout session
    processingMessage.value = 'Redirecting to payment...';

    const baseUrl = window.location.origin;
    const successUrl = `${baseUrl}/booking/confirmation/${bookingReference}`;
    const query = new URLSearchParams(route.query as Record<string, string>).toString();
    const cancelUrl = `${baseUrl}/booking/payment${query ? `?${query}` : ''}`;

    const checkoutResult = await passengerService.createCheckoutSession(bookingReference, successUrl, cancelUrl);

    // Step 4: Redirect to PayMongo checkout
    window.location.href = checkoutResult.checkout_url;
  } catch (error) {
    const status = (error as { response?: { status?: number } })?.response?.status;
    // A booking the API no longer accepts (expired/confirmed) must not be reused
    if (status === 400 || status === 404) {
      bookingStore.clearPendingBooking();
    }
    notify.apiError(error, 'We could not start the payment. Please try again.');
    showProcessing.value = false;
  } finally {
    processing.value = false;
  }
}

// Countdown timer
function startCountdown() {
  // If seats are already reserved, count down to that reservation's expiry
  if (hasPendingBooking.value) {
    const remaining = Math.floor((new Date(bookingStore.pendingBooking!.expiresAt).getTime() - Date.now()) / 1000);
    countdown.value = Math.max(0, Math.min(remaining, 15 * 60));
  }

  countdownInterval = setInterval(() => {
    if (countdown.value > 0) {
      countdown.value--;
    } else {
      if (countdownInterval) clearInterval(countdownInterval);
      bookingStore.clearPendingBooking();
      notify.warning('Your booking session has expired. Please start again.');
      router.push({ name: 'search', query: route.query });
    }
  }, 1000);
}

onMounted(() => {
  bookingStore.initialize();

  if (!schedule.value || passengers.value.length === 0 || !contactInfo.value.name) {
    notify.warning('Please complete the previous steps first');
    router.push(schedule.value ? { name: 'booking-accommodation', query: route.query } : { name: 'search' });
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
