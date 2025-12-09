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
          <q-step :name="4" title="Review" icon="mdi-clipboard-check" :done="false" />
          <q-step :name="5" title="Payment" icon="mdi-credit-card" :done="false" />
        </q-stepper>

        <div class="text-h5 q-mb-lg">Review Your Booking</div>

        <!-- Trip Details -->
        <q-card class="q-mb-md">
          <q-card-section>
            <div class="row items-center q-mb-md">
              <q-icon name="mdi-ferry" size="md" color="primary" class="q-mr-sm" />
              <div class="text-h6">Trip Details</div>
              <q-space />
              <q-btn
                flat
                dense
                color="primary"
                label="Edit"
                icon="mdi-pencil"
                @click="editSchedule"
              />
            </div>

            <div class="row q-col-gutter-md">
              <!-- Route -->
              <div class="col-12 col-sm-6">
                <div class="text-caption text-grey">Route</div>
                <div class="text-body1">
                  {{ schedule?.route?.origin_port?.name }}
                  <q-icon name="mdi-arrow-right" class="q-mx-xs text-grey" />
                  {{ schedule?.route?.destination_port?.name }}
                </div>
              </div>

              <!-- Date -->
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Date</div>
                <div class="text-body1">
                  {{ formatDate(schedule?.departure_date || '', 'EEE, MMM d, yyyy') }}
                </div>
              </div>

              <!-- Time -->
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Departure</div>
                <div class="text-body1">
                  {{ formatTime(schedule?.departure_time || '') }}
                </div>
              </div>

              <!-- Vessel -->
              <div class="col-12 col-sm-6">
                <div class="text-caption text-grey">Vessel</div>
                <div class="text-body1">
                  {{ schedule?.vessel?.name }}
                  <span class="text-grey-6">
                    ({{ schedule?.vessel?.type || 'Ferry' }})
                  </span>
                </div>
              </div>

              <!-- Arrival -->
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Arrival</div>
                <div class="text-body1">
                  {{ formatTime(schedule?.arrival_time || '') }}
                </div>
              </div>

              <!-- Duration -->
              <div class="col-6 col-sm-3">
                <div class="text-caption text-grey">Duration</div>
                <div class="text-body1">{{ getDuration() }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Contact Information -->
        <q-card class="q-mb-md">
          <q-card-section>
            <div class="row items-center q-mb-md">
              <q-icon name="mdi-account-circle" size="md" color="primary" class="q-mr-sm" />
              <div class="text-h6">Contact Information</div>
              <q-space />
              <q-btn
                flat
                dense
                color="primary"
                label="Edit"
                icon="mdi-pencil"
                @click="editPassengers"
              />
            </div>

            <div class="row q-col-gutter-md">
              <div class="col-12 col-sm-4">
                <div class="text-caption text-grey">Name</div>
                <div class="text-body1">{{ contactInfo.name }}</div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="text-caption text-grey">Email</div>
                <div class="text-body1">{{ contactInfo.email }}</div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="text-caption text-grey">Phone</div>
                <div class="text-body1">{{ formatPhone(contactInfo.phone) }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Passengers -->
        <q-card class="q-mb-md">
          <q-card-section>
            <div class="row items-center q-mb-md">
              <q-icon name="mdi-account-group" size="md" color="primary" class="q-mr-sm" />
              <div class="text-h6">Passengers ({{ passengers.length }})</div>
              <q-space />
              <q-btn
                flat
                dense
                color="primary"
                label="Edit"
                icon="mdi-pencil"
                @click="editPassengers"
              />
            </div>

            <q-list separator>
              <q-item v-for="(passenger, index) in passengers" :key="index">
                <q-item-section avatar>
                  <q-avatar
                    :color="getPassengerTypeColor(passenger.type)"
                    text-color="white"
                    size="40px"
                  >
                    {{ index + 1 }}
                  </q-avatar>
                </q-item-section>
                <q-item-section>
                  <q-item-label>
                    {{ passenger.first_name }} {{ passenger.last_name }}
                  </q-item-label>
                  <q-item-label caption>
                    <q-badge
                      :color="getPassengerTypeColor(passenger.type)"
                      class="q-mr-xs text-capitalize"
                    >
                      {{ passenger.type }}
                    </q-badge>
                    <span v-if="passenger.id_type" class="text-grey-7">
                      {{ getIdTypeLabel(passenger.id_type) }}: {{ passenger.id_number }}
                    </span>
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-item-label class="text-weight-medium">
                    {{ getAccommodationName(passenger.accommodation_class_id) }}
                  </q-item-label>
                  <q-item-label caption>
                    {{ formatCurrency(getPassengerFare(passenger)) }}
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
              <q-icon name="mdi-receipt" size="md" color="primary" class="q-mr-sm" />
              <div class="text-h6">Fare Summary</div>
            </div>

            <q-list>
              <!-- Accommodation breakdown -->
              <q-item v-for="[accId, selection] in bookingStore.selectedAccommodations" :key="accId">
                <q-item-section>
                  <q-item-label>
                    {{ selection.accommodation.vessel_accommodation?.accommodation_class?.name }}
                  </q-item-label>
                  <q-item-label caption>
                    {{ formatCurrency(selection.accommodation.price) }} x {{ selection.quantity }} passenger{{ selection.quantity > 1 ? 's' : '' }}
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-item-label class="text-weight-medium">
                    {{ formatCurrency(selection.accommodation.price * selection.quantity) }}
                  </q-item-label>
                </q-item-section>
              </q-item>

              <q-separator />

              <!-- Subtotal -->
              <q-item>
                <q-item-section>
                  <q-item-label>Subtotal</q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-item-label class="text-weight-medium">
                    {{ formatCurrency(subtotal) }}
                  </q-item-label>
                </q-item-section>
              </q-item>

              <!-- Platform Fee (if applicable) -->
              <q-item v-if="platformFee > 0">
                <q-item-section>
                  <q-item-label>Service Fee</q-item-label>
                  <q-item-label caption>Processing & booking fee</q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-item-label class="text-weight-medium">
                    {{ formatCurrency(platformFee) }}
                  </q-item-label>
                </q-item-section>
              </q-item>

              <q-separator />

              <!-- Total -->
              <q-item class="bg-grey-1">
                <q-item-section>
                  <q-item-label class="text-h6">Total Amount</q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-item-label class="text-h5 text-primary text-weight-bold">
                    {{ formatCurrency(totalAmount) }}
                  </q-item-label>
                </q-item-section>
              </q-item>
            </q-list>
          </q-card-section>
        </q-card>

        <!-- Terms & Conditions -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <q-checkbox v-model="acceptTerms">
              <span class="text-body2">
                I agree to the
                <a href="#" class="text-primary" @click.prevent="showTerms = true">Terms & Conditions</a>
                and
                <a href="#" class="text-primary" @click.prevent="showPrivacy = true">Privacy Policy</a>
              </span>
            </q-checkbox>

            <q-checkbox v-model="acceptCancellation" class="q-mt-sm">
              <span class="text-body2">
                I understand the
                <a href="#" class="text-primary" @click.prevent="showCancellation = true">Cancellation Policy</a>
                and booking conditions
              </span>
            </q-checkbox>
          </q-card-section>
        </q-card>

        <!-- Booking Expiry Notice -->
        <q-banner class="bg-warning-1 text-warning-9 q-mb-lg" rounded>
          <template #avatar>
            <q-icon name="mdi-clock-alert" />
          </template>
          <div class="text-body2">
            <strong>Complete your booking soon!</strong>
            Your selected seats will be held for 15 minutes after proceeding to payment.
          </div>
        </q-banner>

        <!-- Navigation Buttons -->
        <div class="row q-mt-xl q-gutter-md justify-between">
          <q-btn
            outline
            color="primary"
            label="Back to Passengers"
            icon="mdi-arrow-left"
            @click="goBack"
          />
          <q-btn
            color="primary"
            size="lg"
            label="Proceed to Payment"
            icon-right="mdi-arrow-right"
            :disable="!canProceed"
            :loading="loading"
            @click="proceedToPayment"
          />
        </div>
      </div>
    </div>

    <!-- Terms Dialog -->
    <q-dialog v-model="showTerms">
      <q-card style="max-width: 600px">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Terms & Conditions</div>
          <q-space />
          <q-btn icon="mdi-close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section class="scroll" style="max-height: 60vh">
          <p class="text-body2">
            By completing this booking, you agree to the following terms and conditions:
          </p>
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
      <q-card style="max-width: 600px">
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
      <q-card style="max-width: 600px">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Cancellation Policy</div>
          <q-space />
          <q-btn icon="mdi-close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section class="scroll" style="max-height: 60vh">
          <p class="text-body2">Our cancellation policy is as follows:</p>
          <ul class="text-body2">
            <li class="q-mb-sm">
              <strong>More than 24 hours before departure:</strong> Full refund minus processing fee
            </li>
            <li class="q-mb-sm">
              <strong>12-24 hours before departure:</strong> 50% refund
            </li>
            <li class="q-mb-sm">
              <strong>Less than 12 hours before departure:</strong> No refund
            </li>
            <li class="q-mb-sm">
              <strong>Weather-related cancellations:</strong> Full refund or rebooking at no extra cost
            </li>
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
import type { PassengerForm } from '@/types';

const router = useRouter();
const route = useRoute();
const bookingStore = useBookingStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, getPassengerTypeColor, formatDuration } = useFormatters();

// State
const step = ref(4);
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

const subtotal = computed(() => {
  let total = 0;
  bookingStore.selectedAccommodations.forEach(selection => {
    total += selection.accommodation.price * selection.quantity;
  });
  return total;
});

// Platform fee (example: 2.5% of subtotal, minimum 20 PHP)
const platformFee = computed(() => {
  const fee = Math.max(subtotal.value * 0.025, 20);
  return Math.round(fee * 100) / 100;
});

const totalAmount = computed(() => subtotal.value + platformFee.value);

const canProceed = computed(() => acceptTerms.value && acceptCancellation.value);

// Methods
function getDuration(): string {
  if (!schedule.value) return '-';
  const [depH, depM] = schedule.value.departure_time.split(':').map(Number);
  const [arrH, arrM] = schedule.value.arrival_time.split(':').map(Number);
  let minutes = (arrH * 60 + arrM) - (depH * 60 + depM);
  if (minutes < 0) minutes += 24 * 60;
  return formatDuration(minutes);
}

function formatPhone(phone: string): string {
  if (!phone) return '-';
  // Format as +63 XXX XXX XXXX
  const cleaned = phone.replace(/\D/g, '');
  if (cleaned.length === 10) {
    return `+63 ${cleaned.slice(0, 3)} ${cleaned.slice(3, 6)} ${cleaned.slice(6)}`;
  }
  return phone;
}

function getIdTypeLabel(idType: string): string {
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
  return labels[idType] || idType;
}

function getAccommodationName(accommodationClassId: number): string {
  for (const [, selection] of bookingStore.selectedAccommodations) {
    if (selection.accommodation.vessel_accommodation?.accommodation_class_id === accommodationClassId) {
      return selection.accommodation.vessel_accommodation?.accommodation_class?.name || 'Standard';
    }
  }
  return 'Standard';
}

function getPassengerFare(passenger: PassengerForm): number {
  for (const [, selection] of bookingStore.selectedAccommodations) {
    if (selection.accommodation.vessel_accommodation?.accommodation_class_id === passenger.accommodation_class_id) {
      return selection.accommodation.price;
    }
  }
  return 0;
}

function editSchedule() {
  router.push({
    name: 'schedules',
    query: route.query,
  });
}

function editPassengers() {
  router.push({
    name: 'booking-passengers',
    query: route.query,
  });
}

function goBack() {
  router.push({
    name: 'booking-passengers',
    query: route.query,
  });
}

async function proceedToPayment() {
  if (!canProceed.value) {
    notify.error('Please accept the terms and conditions');
    return;
  }

  loading.value = true;
  bookingStore.setCurrentStep(5);

  router.push({
    name: 'booking-payment',
    query: route.query,
  });
}

onMounted(() => {
  bookingStore.initialize();

  // Check if we have required data
  if (!schedule.value || passengers.value.length === 0 || !contactInfo.value.name) {
    notify.error('Please complete the previous steps first');
    router.push({ name: 'search' });
  }
});
</script>
