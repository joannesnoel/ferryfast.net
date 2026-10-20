<template>
  <q-page class="q-pa-md">
    <div class="row justify-center">
      <div class="col-12 col-md-8 col-lg-6">
        <!-- Header -->
        <div class="q-mb-lg">
          <q-btn flat icon="mdi-arrow-left" label="Dashboard" :to="{ name: 'passenger-dashboard' }" class="q-mb-md" />
          <h1 class="text-h4 q-mb-xs">My Profile</h1>
          <p class="text-grey-7">Manage your personal information</p>
        </div>

        <!-- Profile Card -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <div class="row items-center q-mb-lg">
              <q-avatar size="80px" color="primary" text-color="white" class="q-mr-md">
                <span class="text-h4">{{ initials }}</span>
              </q-avatar>
              <div>
                <div class="text-h6">{{ authStore.user?.name }}</div>
                <div class="text-caption text-grey-7">{{ authStore.user?.email }}</div>
                <q-badge v-if="authStore.user?.email_verified" color="positive" class="q-mt-xs">
                  <q-icon name="mdi-check-circle" size="xs" class="q-mr-xs" />
                  Email Verified
                </q-badge>
                <q-badge v-else color="warning" class="q-mt-xs">
                  <q-icon name="mdi-alert" size="xs" class="q-mr-xs" />
                  Email Not Verified
                </q-badge>
              </div>
            </div>
          </q-card-section>
        </q-card>

        <!-- Edit Profile Form -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <div class="text-h6 q-mb-md">
              <q-icon name="mdi-account-edit" class="q-mr-sm" />
              Personal Information
            </div>
            <q-form @submit="saveProfile" class="q-gutter-y-md">
              <q-input
                v-model="profile.name"
                label="Full Name"
                outlined
                :rules="[val => !!val || 'Name is required']"
              >
                <template v-slot:prepend>
                  <q-icon name="mdi-account-outline" />
                </template>
              </q-input>

              <q-input
                v-model="profile.email"
                label="Email Address"
                outlined
                type="email"
                readonly
                hint="Your email is used to sign in and cannot be changed here"
              >
                <template v-slot:prepend>
                  <q-icon name="mdi-email-outline" />
                </template>
                <template v-slot:append>
                  <q-icon name="mdi-lock-outline" color="grey-6" />
                </template>
              </q-input>

              <q-input
                v-model="profile.phone"
                label="Mobile Number"
                outlined
                type="tel"
                inputmode="numeric"
                mask="#### ### ####"
                unmasked-value
                hint="e.g. 0917 123 4567"
              >
                <template v-slot:prepend>
                  <q-icon name="mdi-phone-outline" />
                </template>
              </q-input>

              <div class="row justify-end">
                <q-btn type="submit" color="primary" label="Save Changes" :loading="savingProfile" />
              </div>
            </q-form>
          </q-card-section>
        </q-card>

        <!-- Change Password -->
        <q-card class="q-mb-lg">
          <q-card-section>
            <div class="text-h6 q-mb-md">
              <q-icon name="mdi-lock" class="q-mr-sm" />
              Change Password
            </div>
            <q-form @submit="changePassword" class="q-gutter-y-md">
              <q-input
                v-model="passwordForm.current_password"
                label="Current Password"
                outlined
                :type="showCurrentPassword ? 'text' : 'password'"
                :rules="[val => !!val || 'Current password is required']"
              >
                <template v-slot:prepend>
                  <q-icon name="mdi-lock-outline" />
                </template>
                <template v-slot:append>
                  <q-icon
                    :name="showCurrentPassword ? 'mdi-eye-off' : 'mdi-eye'"
                    class="cursor-pointer"
                    @click="showCurrentPassword = !showCurrentPassword"
                  />
                </template>
              </q-input>

              <q-input
                v-model="passwordForm.password"
                label="New Password"
                outlined
                :type="showNewPassword ? 'text' : 'password'"
                :rules="[
                  val => !!val || 'New password is required',
                  val => val.length >= 8 || 'Minimum 8 characters'
                ]"
                hint="Minimum 8 characters"
              >
                <template v-slot:prepend>
                  <q-icon name="mdi-lock" />
                </template>
                <template v-slot:append>
                  <q-icon
                    :name="showNewPassword ? 'mdi-eye-off' : 'mdi-eye'"
                    class="cursor-pointer"
                    @click="showNewPassword = !showNewPassword"
                  />
                </template>
              </q-input>

              <q-input
                v-model="passwordForm.password_confirmation"
                label="Confirm New Password"
                outlined
                :type="showConfirmPassword ? 'text' : 'password'"
                :rules="[
                  val => !!val || 'Please confirm your password',
                  val => val === passwordForm.password || 'Passwords do not match'
                ]"
              >
                <template v-slot:prepend>
                  <q-icon name="mdi-lock-check" />
                </template>
                <template v-slot:append>
                  <q-icon
                    :name="showConfirmPassword ? 'mdi-eye-off' : 'mdi-eye'"
                    class="cursor-pointer"
                    @click="showConfirmPassword = !showConfirmPassword"
                  />
                </template>
              </q-input>

              <div class="row justify-end">
                <q-btn type="submit" color="primary" label="Update Password" :loading="changingPassword" />
              </div>
            </q-form>
          </q-card-section>
        </q-card>

        <!-- Account Info -->
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">
              <q-icon name="mdi-information" class="q-mr-sm" />
              Account Information
            </div>
            <q-list>
              <q-item>
                <q-item-section>
                  <q-item-label caption>Account Type</q-item-label>
                  <q-item-label>{{ authStore.user?.role_label || 'Passenger' }}</q-item-label>
                </q-item-section>
              </q-item>
              <q-item>
                <q-item-section>
                  <q-item-label caption>Last Login</q-item-label>
                  <q-item-label>{{ formatDate(authStore.user?.last_login_at) }}</q-item-label>
                </q-item-section>
              </q-item>
            </q-list>
          </q-card-section>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { authService } from '@/services';

const authStore = useAuthStore();
const notify = useNotificationStore();
const { formatDateTime } = useFormatters();

// State
const savingProfile = ref(false);
const changingPassword = ref(false);
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

// Forms
const profile = ref({
  name: '',
  email: '',
  phone: '',
});

const passwordForm = ref({
  current_password: '',
  password: '',
  password_confirmation: '',
});

// Computed
const initials = computed(() => {
  const name = authStore.user?.name || '';
  return name
    .split(' ')
    .map(n => n.charAt(0))
    .join('')
    .toUpperCase()
    .slice(0, 2);
});

// Helpers
function formatDate(dateStr: string | null | undefined): string {
  if (!dateStr) return 'Never';
  return formatDateTime(dateStr);
}

// Actions
async function saveProfile() {
  savingProfile.value = true;
  try {
    const updatedUser = await authService.updateProfile({
      name: profile.value.name,
      phone: profile.value.phone || null,
    });
    authStore.setUser(updatedUser);
    notify.success('Profile updated');
  } catch (error) {
    notify.apiError(error);
  } finally {
    savingProfile.value = false;
  }
}

async function changePassword() {
  if (passwordForm.value.password !== passwordForm.value.password_confirmation) {
    notify.error('Passwords do not match');
    return;
  }

  changingPassword.value = true;
  try {
    await authService.updatePassword({
      current_password: passwordForm.value.current_password,
      password: passwordForm.value.password,
      password_confirmation: passwordForm.value.password_confirmation,
    });
    notify.success('Password updated');
    // Reset form
    passwordForm.value = {
      current_password: '',
      password: '',
      password_confirmation: '',
    };
  } catch (error) {
    notify.apiError(error);
  } finally {
    changingPassword.value = false;
  }
}

// Initialize
onMounted(() => {
  if (authStore.user) {
    profile.value = {
      name: authStore.user.name,
      email: authStore.user.email,
      phone: (authStore.user.phone || '').replace(/\D/g, ''),
    };
  }
});
</script>
