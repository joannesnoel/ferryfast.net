<template>
  <q-page class="q-pa-md">
    <div class="page-narrow">
      <BookingStepper :current="4" />

      <div class="text-h5 q-mb-lg">Review Your Booking</div>

      <!-- Trip Details -->
      <q-card class="q-mb-md">
        <q-card-section>
          <div class="row items-center q-mb-md">
            <q-icon name="mdi-ferry" size="md" color="primary" class="q-mr-sm" />
            <div class="text-h6">Trip Details</div>
            <q-space />
            <q-btn flat dense color="primary" label="Change" icon="mdi-pencil" @click="editSchedule" />
          </div>

          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
              <div class="text-caption text-grey">Route</div>
              <div class="text-body1">
                {{ schedule?.route?.origin_port?.name }}
                <q-icon name="mdi-arrow-right" class="q-mx-xs text-grey" />
                {{ schedule?.route?.destination_port?.name }}
              </div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="text-caption text-grey">Date</div>
              <div class="text-body1">{{ formatDate(schedule?.departure_date, 'EEE, MMM d, yyyy') }}</div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="text-caption text-grey">Departure</div>
              <div class="text-body1">{{ formatTime(schedule?.departure_time) }}</div>
            </div>
            <div class="col-12 col-sm-6">
              <div class="text-caption text-grey">Vessel</div>
              <div class="text-body1">
                {{ schedule?.vessel?.name }}
                <span class="text-grey-6">({{ schedule?.vessel?.type || 'Ferry' }})</span>
              </div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="text-caption text-grey">Arrival</div>
              <div class="text-body1">{{ formatTime(schedule?.arrival_time) }}</div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="text-caption text-grey">Duration</div>
              <div class="text-body1">{{ formatTimeRange(schedule?.departure_time, schedule?.arrival_time) }}</div>
            </div>
          </div>
        </q-card-section>
      </q-card>

      <!-- Contact Information -->
      <q-card class="q-mb-md">
        <q-card-section>
          <div class="row items-center q-mb-md">
            <q-icon name="mdi-account-circle-outline" size="md" color="primary" class="q-mr-sm" />
            <div class="text-h6">Contact Information</div>
            <q-space />
            <q-btn flat dense color="primary" label="Edit" icon="mdi-pencil" @click="editPassengers" />
          </div>

          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-4">
              <div class="text-caption text-grey">Name</div>
              <div class="text-body1">{{ contactInfo.name }}</div>
            </div>
            <div class="col-12 col-sm-4">
              <div class="text-caption text-grey">Email</div>
              <div class="text-body1 word-break">{{ contactInfo.email }}</div>
            </div>
            <div class="col-12 col-sm-4">
              <div class="text-caption text-grey">Mobile</div>
              <div class="text-body1">{{ formatPhone(contactInfo.phone) }}</div>
            </div>
          </div>
        </q-card-section>
      </q-card>

      <!-- Passengers -->
      <q-card class="q-mb-md">
        <q-card-section>
          <div class="row items-center q-mb-md">
            <q-icon name="mdi-account-group-outline" size="md" color="primary" class="q-mr-sm" />
            <div class="text-h6">Passengers ({{ passengers.length }})</div>
            <q-space />
            <q-btn flat dense color="primary" label="Edit" icon="mdi-pencil" @click="editPassengers" />
          </div>

          <q-list separator>
            <q-item v-for="(passenger, index) in passengers" :key="index" class="q-px-none">
              <q-item-section avatar>
                <q-avatar :color="getPassengerTypeColor(passenger.type)" text-color="white" size="40px">
                  <q-icon :name="getPassengerTypeIcon(passenger.type)" />
                </q-avatar>
              </q-item-section>
              <q-item-section>
                <q-item-label>{{ passenger.first_name }} {{ passenger.last_name }}</q-item-label>
                <q-item-label caption class="text-capitalize">
                  {{ passenger.type }} · {{ getAccommodationName(passenger.accommodation_class_id) }}
                  <span v-if="passenger.type === 'infant'">· lap infant</span>
                </q-item-label>
              </q-item-section>
              <q-item-section side>
                <q-item-label class="text-weight-medium text-dark">
                  {{ formatCurrency(bookingStore.getPassengerFare(passenger)) }}
                </q-item-label>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>
      </q-card>

      <!-- Fare Breakdown -->
      <q-card class="q-mb-lg">
        <q-card-section>
          <div class="row items-center q-mb-md">
            <q-icon name="mdi-receipt-text-outline" size="md" color="primary" class="q-mr-sm" />
            <div class="text-h6">Fare Summary</div>
          </div>

          <q-list>
            <q-item v-for="line in fareLines" :key="line.key" class="q-px-none">
              <q-item-section>
                <q-item-label>{{ line.label }}</q-item-label>
                <q-item-label caption>{{ formatCurrency(line.unit) }} × {{ line.count }}</q-item-label>
              </q-item-section>
              <q-item-section side>
                <q-item-label class="text-weight-medium text-dark">{{ formatCurrency(line.total) }}</q-item-label>
              </q-item-section>
            </q-item>

            <q-separator />

            <q-item class="q-px-none">
              <q-item-section>
                <q-item-label>Subtotal</q-item-label>
              </q-item-section>
              <q-item-section side>
                <q-item-label class="text-weight-medium text-dark">{{ formatCurrency(bookingStore.subtotal) }}</q-item-label>
              </q-item-section>
            </q-item>

            <q-item v-if="bookingStore.platformFee > 0" class="q-px-none">
              <q-item-section>
                <q-item-label>Service Fee</q-item-label>
                <q-item-label caption>{{ feePercentLabel }} booking and processing fee</q-item-label>
              </q-item-section>
              <q-item-section side>
                <q-item-label class="text-weight-medium text-dark">{{ formatCurrency(bookingStore.platformFee) }}</q-item-label>
              </q-item-section>
            </q-item>

            <q-separator />

            <q-item class="q-px-none">
              <q-item-section>
                <q-item-label class="text-h6">Total Amount</q-item-label>
              </q-item-section>
              <q-item-section side>
                <q-item-label class="text-h5 text-primary text-weight-bold">
                  {{ formatCurrency(bookingStore.totalAmount) }}
                </q-item-label>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>
      </q-card>

      <!-- Terms & Conditions -->
      <q-card class="q-mb-lg">
        <q-card-section>
          <div>
            <q-checkbox v-model="acceptTerms">
              <span class="text-body2">
                I agree to the
                <a href="#" class="text-primary" @click.prevent.stop="showTerms = true">Terms &amp; Conditions</a>
                and
                <a href="#" class="text-primary" @click.prevent.stop="showPrivacy = true">Privacy Policy</a>
              </span>
            </q-checkbox>
          </div>

          <div class="q-mt-sm">
            <q-checkbox v-model="acceptCancellation">
              <span class="text-body2">
                I understand the
                <a href="#" class="text-primary" @click.prevent.stop="showCancellation = true">Cancellation Policy</a>
                and booking conditions
              </span>
            </q-checkbox>
          </div>
        </q-card-section>
      </q-card>

      <!-- Booking Expiry Notice -->
      <q-banner class="bg-amber-1 text-amber-9 q-mb-lg" rounded>
        <template #avatar>
          <q-icon name="mdi-clock-alert-outline" color="amber-9" />
        </template>
        <div class="text-body2">
          <strong>Seats are held for 15 minutes</strong> once you proceed to payment.
          Complete the payment within that time to keep your booking.
        </div>
      </q-banner>

      <!-- Navigation Buttons -->
      <div class="row q-col-gutter-sm q-mt-lg justify-between">
        <div class="col-12 col-sm-auto">
          <q-btn outline color="primary" label="Back to passengers" icon="mdi-arrow-left" class="full-width" @click="goBack" />
        </div>
        <div class="col-12 col-sm-auto">
          <q-btn
            color="primary"
            unelevated
            size="lg"
            label="Proceed to payment"
            icon-right="mdi-arrow-right"
            class="full-width"
            :disable="!canProceed"
            :loading="loading"
            @click="proceedToPayment"
          />
        </div>
      </div>
    </div>

    <!-- Terms Dialog -->
    <q-dialog v-model="showTerms">
      <q-card style="width: 600px; max-width: 100%">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Terms &amp; Conditions</div>
          <q-space />
          <q-btn icon="mdi-close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section class="scroll" style="max-height: 60vh">
          <p class="text-body2">By completing this booking, you agree to the following terms and conditions:</p>
          <ol class="text-body2">
            <li class="q-mb-sm">All passengers must present valid identification upon boarding.</li>
            <li class="q-mb-sm">Passengers should arrive at the port at least 1 hour before departure.</li>
            <li class="q-mb-sm">The ferry operator reserves the right to refuse boarding to passengers who fail to meet the boarding requirements.</li>
            <li class="q-mb-sm">Ticket prices are non-refundable unless cancelled within the allowed cancellation window.</li>
            <li class="q-mb-sm">The ferry operator is not liable for delays caused by weather conditions or other force majeure events.</li>
            <li class="q-mb-sm">Passengers are responsible for their personal belongings.</li>
          </ol>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Close" color="primary" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Privacy Dialog -->
    <q-dialog v-model="showPrivacy">
      <q-card style="width: 600px; max-width: 100%">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Privacy Policy</div>
          <q-space />
          <q-btn icon="mdi-close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section class="scroll" style="max-height: 60vh">
          <p class="text-body2">
            Your privacy is important to us. We collect and process your personal information solely for the purpose of:
          </p>
          <ul class="text-body2">
            <li class="q-mb-sm">Processing your ferry booking</li>
            <li class="q-mb-sm">Sending booking confirmations and tickets</li>
            <li class="q-mb-sm">Compliance with maritime safety regulations</li>
            <li class="q-mb-sm">Customer support and service improvement</li>
          </ul>
          <p class="text-body2">
            We do not share your personal information with third parties except as required by law or to complete your booking.
          </p>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Close" color="primary" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Cancellation Policy Dialog -->
    <q-dialog v-model="showCancellation">
      <q-card style="width: 600px; max-width: 100%">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Cancellation Policy</div>
          <q-space />
          <q-btn icon="mdi-close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section class="scroll" style="max-height: 60vh">
          <p class="text-body2">Our cancellation policy is as follows:</p>
          <ul class="text-body2">
            <li class="q-mb-sm"><strong>More than 24 hours before departure:</strong> Full refund minus processing fee</li>
            <li class="q-mb-sm"><strong>12-24 hours before departure:</strong> 50% refund</li>
            <li class="q-mb-sm"><strong>Less than 12 hours before departure:</strong> No refund</li>
            <li class="q-mb-sm"><strong>Weather-related cancellations:</strong> Full refund or rebooking at no extra cost</li>
          </ul>
          <p class="text-body2">
            To request a cancellation, please contact customer support or use the cancellation feature in your booking management page.
          </p>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Close" color="primary" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useBookingStore } from '@/stores/booking';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { getAccommodationClassName, PLATFORM_FEE_RATE } from '@/utils/pricing';
import BookingStepper from '@/components/BookingStepper.vue';

const router = useRouter();
const route = useRoute();
const bookingStore = useBookingStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, formatTimeRange, formatPhone, getPassengerTypeColor, getPassengerTypeIcon } =
  useFormatters();

// State
const loading = ref(false);
const acceptTerms = ref(false);
const acceptCancellation = ref(false);
const showTerms = ref(false);
const showPrivacy = ref(false);
const showCancellation = ref(false);

// Computed
const schedule = computed(() => bookingStore.schedule);
const passengers = computed(() => bookingStore.passengers);
const contactInfo = computed(() => bookingStore.contactInfo);

const feePercentLabel = computed(() => `${(PLATFORM_FEE_RATE * 100).toFixed(1).replace(/\.0$/, '')}%`);

/** One line per accommodation class and passenger type, e.g. "Economy · Adult  ₱500 × 2". */
const fareLines = computed(() => {
  const lines = new Map<string, { key: string; label: string; unit: number; count: number; total: number }>();
  passengers.value.forEach((p) => {
    const unit = bookingStore.getPassengerFare(p);
    const key = `${p.accommodation_class_id}-${p.type}`;
    const existing = lines.get(key);
    if (existing) {
      existing.count++;
      existing.total += unit;
    } else {
      const typeLabel = p.type.charAt(0).toUpperCase() + p.type.slice(1);
      lines.set(key, {
        key,
        label: `${getAccommodationName(p.accommodation_class_id)} · ${typeLabel}`,
        unit,
        count: 1,
        total: unit,
      });
    }
  });
  return Array.from(lines.values());
});

const canProceed = computed(() => acceptTerms.value && acceptCancellation.value);

// Methods
function getAccommodationName(accommodationClassId: number): string {
  const acc = bookingStore.findAccommodationForClass(accommodationClassId);
  return acc ? getAccommodationClassName(acc) : 'Standard';
}

function editSchedule() {
  router.push({ name: 'schedules', query: route.query });
}

function editPassengers() {
  router.push({ name: 'booking-passengers', query: route.query });
}

function goBack() {
  router.push({ name: 'booking-passengers', query: route.query });
}

function proceedToPayment() {
  if (!canProceed.value) {
    notify.error('Please accept the terms and conditions');
    return;
  }

  loading.value = true;
  bookingStore.setCurrentStep(5);
  router.push({ name: 'booking-payment', query: route.query });
}

onMounted(() => {
  bookingStore.initialize();

  if (!schedule.value || passengers.value.length === 0 || !contactInfo.value.name) {
    notify.warning('Please complete the previous steps first');
    router.push(schedule.value ? { name: 'booking-accommodation', query: route.query } : { name: 'search' });
  }
});
</script>

<style scoped>
.word-break {
  word-break: break-all;
}
</style>
