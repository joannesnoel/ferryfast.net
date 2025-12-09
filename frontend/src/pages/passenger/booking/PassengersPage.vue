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
                </div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <q-form ref="formRef" @submit.prevent="continueToReview">
          <!-- Contact Information -->
          <q-card class="q-mb-lg">
            <q-card-section>
              <div class="text-h6 q-mb-md">
                <q-icon name="mdi-account-circle" class="q-mr-sm" />
                Contact Information
              </div>
              <p class="text-body2 text-grey-7 q-mb-md">
                We'll send the booking confirmation and tickets to these details.
              </p>

              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="contactInfo.name"
                    label="Full Name *"
                    outlined
                    :rules="[required('Name is required')]"
                  >
                    <template #prepend>
                      <q-icon name="mdi-account" />
                    </template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="contactInfo.phone"
                    label="Phone Number *"
                    outlined
                    mask="#### ### ####"
                    unmasked-value
                    :rules="[required('Phone is required'), phone()]"
                  >
                    <template #prepend>
                      <q-icon name="mdi-phone" />
                    </template>
                  </q-input>
                </div>
                <div class="col-12">
                  <q-input
                    v-model="contactInfo.email"
                    label="Email Address *"
                    type="email"
                    outlined
                    :rules="[required('Email is required'), email()]"
                  >
                    <template #prepend>
                      <q-icon name="mdi-email" />
                    </template>
                  </q-input>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Passenger Forms -->
          <div class="text-h5 q-mb-md">Passenger Details</div>
          <p class="text-body2 text-grey-7 q-mb-lg">
            Please provide details for all {{ passengers.length }} passengers.
            <span class="text-caption">ID verification will be done at check-in.</span>
          </p>

          <q-card
            v-for="(passenger, index) in passengers"
            :key="index"
            class="q-mb-md passenger-card"
          >
            <q-card-section>
              <div class="row items-center q-mb-md">
                <q-badge
                  :color="getPassengerTypeColor(passenger.type)"
                  class="q-mr-sm text-capitalize"
                >
                  {{ passenger.type }}
                </q-badge>
                <span class="text-h6">Passenger {{ index + 1 }}</span>
                <q-space />
                <q-chip dense color="grey-3" text-color="grey-8">
                  {{ getAccommodationName(passenger.accommodation_class_id) }}
                </q-chip>
              </div>

              <div class="row q-col-gutter-md">
                <!-- First Name -->
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="passenger.first_name"
                    label="First Name *"
                    outlined
                    :rules="[required('First name is required')]"
                  />
                </div>

                <!-- Last Name -->
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="passenger.last_name"
                    label="Last Name *"
                    outlined
                    :rules="[required('Last name is required')]"
                  />
                </div>

                <!-- Gender -->
                <div class="col-12 col-sm-4">
                  <q-select
                    v-model="passenger.gender"
                    label="Gender"
                    outlined
                    :options="genderOptions"
                    emit-value
                    map-options
                  />
                </div>

                <!-- Birthdate -->
                <div class="col-12 col-sm-4">
                  <q-input
                    v-model="passenger.birthdate"
                    label="Date of Birth"
                    outlined
                    mask="####-##-##"
                    :rules="passenger.type !== 'adult' ? [validateChildAge(passenger.type)] : []"
                  >
                    <template #append>
                      <q-icon name="mdi-calendar" class="cursor-pointer">
                        <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                          <q-date
                            v-model="passenger.birthdate"
                            mask="YYYY-MM-DD"
                            :options="getBirthdateOptions(passenger.type)"
                          >
                            <div class="row items-center justify-end">
                              <q-btn v-close-popup label="Close" color="primary" flat />
                            </div>
                          </q-date>
                        </q-popup-proxy>
                      </q-icon>
                    </template>
                  </q-input>
                </div>

                <!-- Nationality -->
                <div class="col-12 col-sm-4">
                  <q-select
                    v-model="passenger.nationality"
                    label="Nationality"
                    outlined
                    :options="nationalityOptions"
                    emit-value
                    map-options
                    use-input
                    input-debounce="0"
                    @filter="filterNationalities"
                  />
                </div>

                <!-- Special Requests -->
                <div class="col-12">
                  <q-expansion-item
                    dense
                    label="Special Requests (optional)"
                    header-class="text-grey-7"
                    expand-icon-class="text-grey-7"
                  >
                    <div class="q-pa-sm">
                      <q-input
                        v-model="passenger.special_requests"
                        type="textarea"
                        label="Special requests or notes"
                        outlined
                        rows="2"
                        hint="e.g., wheelchair assistance, dietary requirements"
                      />
                      <q-checkbox
                        v-model="passenger.requires_assistance"
                        label="This passenger requires special assistance"
                        class="q-mt-sm"
                      />
                    </div>
                  </q-expansion-item>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Summary -->
          <q-card class="bg-grey-1 q-mb-lg">
            <q-card-section>
              <div class="row items-center">
                <div class="col">
                  <div class="text-subtitle1">Total Fare</div>
                  <div class="text-caption text-grey-7">
                    {{ passengers.length }} passenger{{ passengers.length > 1 ? 's' : '' }}
                  </div>
                </div>
                <div class="col-auto">
                  <div class="text-h5 text-primary">{{ formatCurrency(bookingStore.subtotal) }}</div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Navigation Buttons -->
          <div class="row q-mt-xl q-gutter-md justify-between">
            <q-btn
              outline
              color="primary"
              label="Back to Accommodation"
              icon="mdi-arrow-left"
              @click="goBack"
            />
            <q-btn
              color="primary"
              label="Continue to Review"
              icon-right="mdi-arrow-right"
              type="submit"
              :loading="loading"
            />
          </div>
        </q-form>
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
import { useValidation } from '@/composables/useValidation';
import type { QForm } from 'quasar';
import type { PassengerForm } from '@/types';

const router = useRouter();
const route = useRoute();
const bookingStore = useBookingStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, getPassengerTypeColor } = useFormatters();
const { required, email, phone } = useValidation();

// Refs
const formRef = ref<QForm | null>(null);
const step = ref(3);
const loading = ref(false);

// State
const contactInfo = ref({
  name: '',
  email: '',
  phone: '',
});

// Options
const genderOptions = [
  { label: 'Male', value: 'male' },
  { label: 'Female', value: 'female' },
];

const allNationalities = [
  { label: 'Filipino', value: 'PH' },
  { label: 'American', value: 'US' },
  { label: 'British', value: 'GB' },
  { label: 'Australian', value: 'AU' },
  { label: 'Canadian', value: 'CA' },
  { label: 'Chinese', value: 'CN' },
  { label: 'Japanese', value: 'JP' },
  { label: 'Korean', value: 'KR' },
  { label: 'Singaporean', value: 'SG' },
  { label: 'Malaysian', value: 'MY' },
  { label: 'Indonesian', value: 'ID' },
  { label: 'Thai', value: 'TH' },
  { label: 'Vietnamese', value: 'VN' },
  { label: 'Indian', value: 'IN' },
  { label: 'German', value: 'DE' },
  { label: 'French', value: 'FR' },
  { label: 'Spanish', value: 'ES' },
  { label: 'Italian', value: 'IT' },
  { label: 'Other', value: 'OTHER' },
];

const nationalityOptions = ref(allNationalities);

// Computed
const schedule = computed(() => bookingStore.schedule);
const passengers = computed(() => bookingStore.passengers);

// Methods
function filterNationalities(val: string, update: (fn: () => void) => void) {
  update(() => {
    if (val === '') {
      nationalityOptions.value = allNationalities;
    } else {
      const needle = val.toLowerCase();
      nationalityOptions.value = allNationalities.filter(
        v => v.label.toLowerCase().includes(needle)
      );
    }
  });
}

function getAccommodationName(accommodationClassId: number): string {
  for (const [, selection] of bookingStore.selectedAccommodations) {
    if (selection.accommodation.vessel_accommodation?.accommodation_class_id === accommodationClassId) {
      return selection.accommodation.vessel_accommodation?.accommodation_class?.name || 'Standard';
    }
  }
  return 'Standard';
}

function getBirthdateOptions(type: 'adult' | 'child' | 'infant') {
  const today = new Date();
  const formatDate = (d: Date) => d.toISOString().split('T')[0].replace(/-/g, '/');
  
  return (date: string) => {
    const selectedDate = new Date(date.replace(/\//g, '-'));
    const age = Math.floor((today.getTime() - selectedDate.getTime()) / (365.25 * 24 * 60 * 60 * 1000));
    
    if (type === 'adult') {
      return age >= 12; // Adults are 12+
    } else if (type === 'child') {
      return age >= 2 && age < 12; // Children are 2-11
    } else {
      return age < 2; // Infants are under 2
    }
  };
}

function validateChildAge(type: 'adult' | 'child' | 'infant') {
  return (val: string) => {
    if (!val) return true;
    
    const today = new Date();
    const birthDate = new Date(val);
    const age = Math.floor((today.getTime() - birthDate.getTime()) / (365.25 * 24 * 60 * 60 * 1000));
    
    if (type === 'child' && (age < 2 || age >= 12)) {
      return 'Child must be between 2 and 11 years old';
    }
    if (type === 'infant' && age >= 2) {
      return 'Infant must be under 2 years old';
    }
    return true;
  };
}

function goBack() {
  router.push({
    name: 'booking-accommodation',
    query: route.query,
  });
}

async function continueToReview() {
  const valid = await formRef.value?.validate();
  if (!valid) {
    notify.error('Please fill in all required fields');
    return;
  }

  loading.value = true;

  try {
    // Save contact info and passengers to store
    bookingStore.setContactInfo(contactInfo.value);
    bookingStore.setPassengers([...passengers.value]);
    bookingStore.setCurrentStep(4);

    // Navigate to review page
    router.push({
      name: 'booking-review',
      query: route.query,
    });
  } finally {
    loading.value = false;
  }
}

// Initialize
onMounted(() => {
  bookingStore.initialize();

  // Check if we have required data
  if (!schedule.value || passengers.value.length === 0) {
    notify.error('Please complete the previous steps first');
    router.push({ name: 'search' });
    return;
  }

  // Initialize contact info from store or auth
  if (bookingStore.contactInfo.name) {
    contactInfo.value = { ...bookingStore.contactInfo };
  }
});
</script>

<style lang="scss" scoped>
.passenger-card {
  transition: all 0.2s ease;
  border-left: 4px solid var(--q-primary);
}
</style>
