<template>
  <q-page class="q-pa-md">
    <div class="page-header">
      <div class="col">
        <h1 class="text-h4 q-mb-none">Settings</h1>
        <p class="text-grey-7 q-mb-none">Configure your ferry operation settings</p>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="text-center q-py-xl">
      <q-spinner-dots size="50px" color="primary" />
      <div class="q-mt-md text-grey-7">Loading settings...</div>
    </div>

    <div v-else class="row q-col-gutter-md">
      <!-- Company Information -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">
              <q-icon name="mdi-office-building" class="q-mr-sm" />
              Company Information
            </div>
            <q-form @submit="saveCompanyInfo" class="q-gutter-y-md">
              <q-input v-model="companyInfo.name" label="Company Name" outlined :rules="[val => !!val || 'Required']" />
              <q-input v-model="companyInfo.email" label="Email" outlined type="email" :rules="[val => !!val || 'Required']" />
              <q-input v-model="companyInfo.phone" label="Phone" outlined />
              <q-input v-model="companyInfo.address" label="Address" outlined type="textarea" rows="2" />
              
              <!-- Logo Upload -->
              <div>
                <div class="text-caption text-grey q-mb-sm">Company Logo</div>
                <div class="row items-center q-gutter-md">
                  <q-avatar v-if="companyInfo.logo" size="80px" square>
                    <q-img :src="companyInfo.logo" />
                  </q-avatar>
                  <q-avatar v-else size="80px" square color="grey-3" text-color="grey-6">
                    <q-icon name="mdi-image" size="40px" />
                  </q-avatar>
                  <q-file
                    v-model="logoFile"
                    label="Upload Logo"
                    outlined
                    dense
                    accept="image/*"
                    max-file-size="2097152"
                    :loading="uploadingLogo"
                    @update:model-value="uploadLogo"
                    @rejected="onLogoRejected"
                    style="max-width: 240px"
                  >
                    <template v-slot:prepend>
                      <q-icon name="mdi-upload" />
                    </template>
                  </q-file>
                </div>
              </div>

              <div class="row justify-end">
                <q-btn type="submit" color="primary" label="Save Changes" :loading="savingCompany" />
              </div>
            </q-form>
          </q-card-section>
        </q-card>
      </div>

      <!-- Booking Settings -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">
              <q-icon name="mdi-calendar-clock" class="q-mr-sm" />
              Booking Settings
            </div>
            <q-form @submit="saveBookingSettings" class="q-gutter-y-md">
              <q-input
                v-model.number="bookingSettings.advance_booking_days"
                label="Advance Booking Days"
                outlined
                type="number"
                min="1"
                max="365"
                hint="How many days in advance can bookings be made"
              />
              <q-input
                v-model.number="bookingSettings.min_booking_hours"
                label="Minimum Hours Before Departure"
                outlined
                type="number"
                min="0"
                max="48"
                hint="Cut-off hours before departure"
              />
              <q-input
                v-model.number="bookingSettings.max_passengers_per_booking"
                label="Max Passengers Per Booking"
                outlined
                type="number"
                min="1"
                max="50"
              />
              <q-input
                v-model.number="bookingSettings.auto_cancel_pending_hours"
                label="Auto-Cancel Pending (hours)"
                outlined
                type="number"
                min="1"
                max="72"
                hint="Hours before pending bookings are auto-cancelled"
              />
              <q-toggle v-model="bookingSettings.allow_infant_without_seat" label="Allow Infants Without Seat" />
              <q-toggle v-model="bookingSettings.require_id_verification" label="Require ID Verification" />
              <div class="row justify-end">
                <q-btn type="submit" color="primary" label="Save Changes" :loading="savingBooking" />
              </div>
            </q-form>
          </q-card-section>
        </q-card>
      </div>

      <!-- Notification Settings -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">
              <q-icon name="mdi-bell" class="q-mr-sm" />
              Notification Settings
            </div>
            <q-form @submit="saveNotificationSettings" class="q-gutter-y-md">
              <q-toggle v-model="notificationSettings.booking_confirmation" label="Booking Confirmation Email" />
              <q-toggle v-model="notificationSettings.payment_reminder" label="Payment Reminder" />
              <q-toggle v-model="notificationSettings.trip_reminder" label="Trip Reminder" />
              <q-input
                v-if="notificationSettings.trip_reminder"
                v-model.number="notificationSettings.trip_reminder_hours"
                label="Trip Reminder Hours Before"
                outlined
                dense
                type="number"
                min="1"
                max="72"
                class="q-ml-lg"
                style="max-width: 200px"
              />
              <q-toggle v-model="notificationSettings.cancellation_notice" label="Cancellation Notice" />
              <q-toggle v-model="notificationSettings.schedule_changes" label="Schedule Change Alerts" />
              <div class="row justify-end">
                <q-btn type="submit" color="primary" label="Save Changes" :loading="savingNotifications" />
              </div>
            </q-form>
          </q-card-section>
        </q-card>
      </div>

      <!-- Terms & Policies -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">
              <q-icon name="mdi-file-document" class="q-mr-sm" />
              Terms & Policies
            </div>
            <q-form @submit="saveTerms" class="q-gutter-y-md">
              <q-input
                v-model="terms.cancellation_policy"
                label="Cancellation Policy"
                outlined
                type="textarea"
                rows="3"
              />
              <q-input
                v-model="terms.refund_policy"
                label="Refund Policy"
                outlined
                type="textarea"
                rows="3"
              />
              <q-input
                v-model="terms.terms_conditions"
                label="Terms & Conditions"
                outlined
                type="textarea"
                rows="4"
                hint="Displayed during booking checkout"
              />
              <q-input
                v-model="terms.privacy_policy"
                label="Privacy Policy"
                outlined
                type="textarea"
                rows="3"
              />
              <div class="row justify-end">
                <q-btn type="submit" color="primary" label="Save Changes" :loading="savingTerms" />
              </div>
            </q-form>
          </q-card-section>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useNotificationStore } from '@/stores/notification';
import { operatorService } from '@/services';
import type { CompanySettings, BookingSettings, NotificationSettings, TermsSettings } from '@/services/operator.service';

const notify = useNotificationStore();

const loading = ref(false);
const savingCompany = ref(false);
const savingBooking = ref(false);
const savingNotifications = ref(false);
const savingTerms = ref(false);
const logoFile = ref<File | null>(null);
const uploadingLogo = ref(false);

const companyInfo = ref<CompanySettings>({
  name: '',
  email: '',
  phone: null,
  address: null,
  logo: null,
});

const bookingSettings = ref<BookingSettings>({
  advance_booking_days: 90,
  min_booking_hours: 2,
  max_passengers_per_booking: 10,
  allow_infant_without_seat: true,
  require_id_verification: true,
  auto_cancel_pending_hours: 24,
});

const notificationSettings = ref<NotificationSettings>({
  booking_confirmation: true,
  payment_reminder: true,
  trip_reminder: true,
  trip_reminder_hours: 24,
  cancellation_notice: true,
  schedule_changes: true,
});

const terms = ref<TermsSettings>({
  cancellation_policy: '',
  refund_policy: '',
  terms_conditions: '',
  privacy_policy: '',
});

async function loadSettings() {
  loading.value = true;
  try {
    const settings = await operatorService.getSettings();
    companyInfo.value = settings.company;
    bookingSettings.value = settings.booking;
    notificationSettings.value = settings.notifications;
    terms.value = settings.terms;
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

function onLogoRejected() {
  notify.error('Please choose an image smaller than 2 MB');
}

async function uploadLogo() {
  if (!logoFile.value) return;

  uploadingLogo.value = true;
  try {
    const result = await operatorService.uploadLogo(logoFile.value);
    companyInfo.value.logo = result.logo;
    notify.success('Logo uploaded');
  } catch (error) {
    notify.apiError(error);
  } finally {
    uploadingLogo.value = false;
    logoFile.value = null;
  }
}

async function saveCompanyInfo() {
  savingCompany.value = true;
  try {
    await operatorService.updateCompanySettings({
      name: companyInfo.value.name,
      email: companyInfo.value.email,
      phone: companyInfo.value.phone,
      address: companyInfo.value.address,
      logo: companyInfo.value.logo,
    });
    notify.success('Company information saved');
  } catch (error) {
    notify.apiError(error);
  } finally {
    savingCompany.value = false;
  }
}

async function saveBookingSettings() {
  savingBooking.value = true;
  try {
    await operatorService.updateBookingSettings(bookingSettings.value);
    notify.success('Booking settings saved');
  } catch (error) {
    notify.apiError(error);
  } finally {
    savingBooking.value = false;
  }
}

async function saveNotificationSettings() {
  savingNotifications.value = true;
  try {
    await operatorService.updateNotificationSettings(notificationSettings.value);
    notify.success('Notification settings saved');
  } catch (error) {
    notify.apiError(error);
  } finally {
    savingNotifications.value = false;
  }
}

async function saveTerms() {
  savingTerms.value = true;
  try {
    await operatorService.updateTermsSettings(terms.value);
    notify.success('Terms saved');
  } catch (error) {
    notify.apiError(error);
  } finally {
    savingTerms.value = false;
  }
}

onMounted(() => {
  loadSettings();
});
</script>
