<template>
  <q-page class="q-pa-md">
    <div class="page-narrow">
      <BookingStepper :current="3" />

      <!-- Trip Summary Card -->
      <q-card class="q-mb-lg bg-primary text-white">
        <q-card-section>
          <div class="text-subtitle1 text-weight-bold">
            {{ schedule?.route?.origin_port?.name }}
            <q-icon name="mdi-arrow-right" class="q-mx-xs" />
            {{ schedule?.route?.destination_port?.name }}
          </div>
          <div class="text-body2 q-mt-xs">
            {{ formatDate(schedule?.departure_date, 'EEE, MMM d, yyyy') }}
            at {{ formatTime(schedule?.departure_time) }}
          </div>
        </q-card-section>
      </q-card>

      <q-form ref="formRef" @submit.prevent="continueToReview">
        <!-- Contact Information -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <div class="text-h6 q-mb-xs">
              <q-icon name="mdi-account-circle-outline" class="q-mr-sm" />
              Contact Information
            </div>
            <p class="text-body2 text-grey-7 q-mb-md">
              We'll send the booking confirmation and e-tickets to these details.
            </p>

            <div class="row q-col-gutter-md">
              <div class="col-12 col-sm-6">
                <q-input
                  v-model="contactInfo.name"
                  label="Full Name *"
                  outlined
                  autocomplete="name"
                  :rules="[required('Name is required')]"
                >
                  <template #prepend>
                    <q-icon name="mdi-account-outline" />
                  </template>
                </q-input>
              </div>
              <div class="col-12 col-sm-6">
                <q-input
                  v-model="contactInfo.phone"
                  label="Mobile Number *"
                  outlined
                  type="tel"
                  inputmode="numeric"
                  autocomplete="tel"
                  mask="#### ### ####"
                  unmasked-value
                  hint="e.g. 0917 123 4567"
                  :rules="[required('Mobile number is required'), phone()]"
                >
                  <template #prepend>
                    <q-icon name="mdi-phone-outline" />
                  </template>
                </q-input>
              </div>
              <div class="col-12">
                <q-input
                  v-model="contactInfo.email"
                  label="Email Address *"
                  type="email"
                  outlined
                  autocomplete="email"
                  :rules="[required('Email is required'), email()]"
                >
                  <template #prepend>
                    <q-icon name="mdi-email-outline" />
                  </template>
                </q-input>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Passenger Forms -->
        <div class="text-h5 q-mb-xs">Passenger Details</div>
        <p class="text-body2 text-grey-7 q-mb-lg">
          Enter the details of all {{ passengers.length }} passenger{{ passengers.length > 1 ? 's' : '' }} as they appear on their ID.
          IDs are checked at the port during check-in.
        </p>

        <q-card
          v-for="(passenger, index) in passengers"
          :key="index"
          class="q-mb-md passenger-card"
          :style="{ borderLeftColor: `var(--q-${getPassengerTypeColor(passenger.type)})` }"
        >
          <q-card-section>
            <div class="row items-center q-mb-md no-wrap">
              <q-avatar :color="getPassengerTypeColor(passenger.type)" text-color="white" size="36px" class="q-mr-sm">
                <q-icon :name="getPassengerTypeIcon(passenger.type)" size="20px" />
              </q-avatar>
              <div class="col">
                <div class="text-subtitle1 text-weight-bold">Passenger {{ index + 1 }}</div>
                <div class="text-caption text-grey-7 text-capitalize">
                  {{ passenger.type }} · {{ getAccommodationName(passenger.accommodation_class_id) }}
                  <span v-if="passenger.type === 'infant'">· no seat</span>
                </div>
              </div>
              <q-btn
                v-if="index > 0 && !passenger.first_name && !passenger.last_name"
                flat
                dense
                size="sm"
                color="primary"
                label="Same last name"
                @click="copyLastName(index)"
              />
            </div>

            <div class="row q-col-gutter-md">
              <!-- First Name -->
              <div class="col-12 col-sm-6">
                <q-input
                  v-model="passenger.first_name"
                  label="First Name *"
                  outlined
                  autocomplete="given-name"
                  :rules="[required('First name is required')]"
                />
              </div>

              <!-- Last Name -->
              <div class="col-12 col-sm-6">
                <q-input
                  v-model="passenger.last_name"
                  label="Last Name *"
                  outlined
                  autocomplete="family-name"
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
                  clearable
                />
              </div>

              <!-- Birthdate -->
              <div class="col-12 col-sm-4">
                <q-input
                  v-model="passenger.birthdate"
                  :label="passenger.type === 'adult' ? 'Date of Birth' : 'Date of Birth *'"
                  outlined
                  mask="####-##-##"
                  placeholder="YYYY-MM-DD"
                  :rules="birthdateRules(passenger.type)"
                >
                  <template #append>
                    <q-icon name="mdi-calendar" class="cursor-pointer">
                      <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                        <q-date
                          v-model="passenger.birthdate"
                          mask="YYYY-MM-DD"
                          :options="getBirthdateOptions(passenger.type)"
                          :default-year-month="defaultYearMonth(passenger.type)"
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
                  label="Special requests (optional)"
                  header-class="text-grey-7"
                  expand-icon-class="text-grey-7"
                  :default-opened="!!passenger.special_requests || !!passenger.requires_assistance"
                >
                  <div class="q-pa-sm">
                    <q-input
                      v-model="passenger.special_requests"
                      type="textarea"
                      label="Special requests or notes"
                      outlined
                      rows="2"
                      hint="e.g. wheelchair assistance, dietary requirements"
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
        <q-card flat bordered class="q-mb-lg">
          <q-card-section>
            <div class="row items-center">
              <div class="col">
                <div class="text-subtitle1">Fare subtotal</div>
                <div class="text-caption text-grey-7">
                  {{ passengers.length }} passenger{{ passengers.length > 1 ? 's' : '' }} · service fee added at review
                </div>
              </div>
              <div class="col-auto">
                <div class="text-h5 text-primary">{{ formatCurrency(bookingStore.subtotal) }}</div>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Navigation Buttons -->
        <div class="row q-col-gutter-sm q-mt-lg justify-between">
          <div class="col-12 col-sm-auto">
            <q-btn outline color="primary" label="Back to accommodation" icon="mdi-arrow-left" class="full-width" @click="goBack" />
          </div>
          <div class="col-12 col-sm-auto">
            <q-btn
              color="primary"
              unelevated
              label="Continue to review"
              icon-right="mdi-arrow-right"
              type="submit"
              class="full-width"
              :loading="loading"
            />
          </div>
        </div>
      </q-form>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { format, subYears } from 'date-fns';
import { useBookingStore } from '@/stores/booking';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { useValidation } from '@/composables/useValidation';
import { getAccommodationClassName } from '@/utils/pricing';
import BookingStepper from '@/components/BookingStepper.vue';
import type { QForm } from 'quasar';
import type { PassengerType } from '@/types';

const router = useRouter();
const route = useRoute();
const bookingStore = useBookingStore();
const authStore = useAuthStore();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatTime, getPassengerTypeColor, getPassengerTypeIcon } = useFormatters();
const { required, email, phone } = useValidation();

// Refs
const formRef = ref<QForm | null>(null);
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
      nationalityOptions.value = allNationalities.filter((v) => v.label.toLowerCase().includes(needle));
    }
  });
}

function getAccommodationName(accommodationClassId: number): string {
  const acc = bookingStore.findAccommodationForClass(accommodationClassId);
  return acc ? getAccommodationClassName(acc) : 'Standard';
}

function copyLastName(index: number) {
  const source = passengers.value.slice(0, index).reverse().find((p) => p.last_name);
  if (source) {
    bookingStore.updatePassenger(index, { last_name: source.last_name });
  }
}

function ageOn(birthdate: string, reference: Date): number {
  const birth = new Date(birthdate);
  let age = reference.getFullYear() - birth.getFullYear();
  const m = reference.getMonth() - birth.getMonth();
  if (m < 0 || (m === 0 && reference.getDate() < birth.getDate())) age--;
  return age;
}

/** Age is checked against the travel date, which is what matters at the port. */
function travelDate(): Date {
  const d = schedule.value?.departure_date ? new Date(schedule.value.departure_date) : new Date();
  return Number.isNaN(d.getTime()) ? new Date() : d;
}

function getBirthdateOptions(type: PassengerType) {
  const reference = travelDate();
  return (date: string) => {
    const age = ageOn(date.replace(/\//g, '-'), reference);
    if (type === 'adult') return age >= 12;
    if (type === 'child') return age >= 2 && age < 12;
    return age >= 0 && age < 2;
  };
}

function defaultYearMonth(type: PassengerType): string {
  const years = type === 'adult' ? 30 : type === 'child' ? 6 : 1;
  return format(subYears(travelDate(), years), 'yyyy/MM');
}

function birthdateRules(type: PassengerType) {
  const rules: ((val: string) => true | string)[] = [
    (val: string) => !val || /^\d{4}-\d{2}-\d{2}$/.test(val) || 'Use the format YYYY-MM-DD',
    (val: string) => !val || !Number.isNaN(new Date(val).getTime()) || 'Enter a valid date',
    (val: string) => !val || new Date(val) <= new Date() || 'Date of birth cannot be in the future',
  ];
  if (type !== 'adult') {
    rules.unshift((val: string) => !!val || 'Date of birth is required for children and infants');
  }
  rules.push((val: string) => {
    if (!val) return true;
    const age = ageOn(val, travelDate());
    if (type === 'child' && (age < 2 || age >= 12)) return 'A child must be 2 to 11 years old on the travel date';
    if (type === 'infant' && age >= 2) return 'An infant must be under 2 years old on the travel date';
    if (type === 'adult' && age < 12) return 'An adult must be at least 12 years old on the travel date';
    return true;
  });
  return rules;
}

function goBack() {
  router.push({ name: 'booking-accommodation', query: route.query });
}

async function continueToReview() {
  const valid = await formRef.value?.validate();
  if (!valid) {
    notify.error('Please complete the highlighted fields');
    // Bring the first invalid field into view
    document.querySelector('.q-field--error')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return;
  }

  loading.value = true;
  try {
    bookingStore.setContactInfo(contactInfo.value);
    bookingStore.setPassengers([...passengers.value]);
    bookingStore.setCurrentStep(4);
    router.push({ name: 'booking-review', query: route.query });
  } finally {
    loading.value = false;
  }
}

// Initialize
onMounted(() => {
  bookingStore.initialize();

  if (!schedule.value || passengers.value.length === 0) {
    notify.warning('Please choose your seats first');
    router.push(schedule.value ? { name: 'booking-accommodation', query: route.query } : { name: 'search' });
    return;
  }

  // Contact details: whatever was typed before, otherwise the signed-in account
  if (bookingStore.contactInfo.name) {
    contactInfo.value = { ...bookingStore.contactInfo };
  } else if (authStore.user) {
    contactInfo.value = {
      name: authStore.user.name || '',
      email: authStore.user.email || '',
      phone: (authStore.user.phone || '').replace(/\D/g, ''),
    };
  }
});
</script>

<style lang="scss" scoped>
.passenger-card {
  border-left: 4px solid var(--q-primary);
}
</style>
