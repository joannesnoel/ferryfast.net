<template>
  <q-card class="auth-card">
    <q-card-section class="text-center q-pt-lg">
      <q-avatar size="64px" color="primary" text-color="white" class="q-mb-sm">
        <q-icon name="mdi-account-plus-outline" size="36px" />
      </q-avatar>
      <div class="text-h5 text-weight-bold">Create your account</div>
      <div class="text-body2 text-grey-7">Book faster and keep all your tickets in one place</div>
    </q-card-section>

    <q-card-section>
      <q-form @submit.prevent="handleRegister" class="q-gutter-y-md">
        <div class="row q-col-gutter-sm">
          <div class="col-12 col-sm-6">
            <q-input
              v-model="form.first_name"
              label="First name"
              outlined
              autocomplete="given-name"
              :rules="[(val) => !!val || 'First name is required']"
            />
          </div>
          <div class="col-12 col-sm-6">
            <q-input
              v-model="form.last_name"
              label="Last name"
              outlined
              autocomplete="family-name"
              :rules="[(val) => !!val || 'Last name is required']"
            />
          </div>
        </div>

        <q-input
          v-model="form.email"
          label="Email"
          type="email"
          outlined
          autocomplete="email"
          :rules="[(val) => !!val || 'Email is required', (val) => /.+@.+\..+/.test(val) || 'Enter a valid email']"
        >
          <template #prepend>
            <q-icon name="mdi-email-outline" />
          </template>
        </q-input>

        <q-input
          v-model="form.phone"
          label="Mobile number"
          outlined
          type="tel"
          inputmode="numeric"
          autocomplete="tel"
          mask="#### ### ####"
          unmasked-value
          hint="e.g. 0917 123 4567"
          :rules="[(val) => !!val || 'Mobile number is required', phone()]"
        >
          <template #prepend>
            <q-icon name="mdi-phone-outline" />
          </template>
        </q-input>

        <q-input
          v-model="form.password"
          label="Password"
          :type="showPassword ? 'text' : 'password'"
          outlined
          autocomplete="new-password"
          hint="At least 8 characters"
          :rules="[(val) => !!val || 'Password is required', (val) => val.length >= 8 || 'Use at least 8 characters']"
        >
          <template #prepend>
            <q-icon name="mdi-lock-outline" />
          </template>
          <template #append>
            <q-icon
              :name="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
              class="cursor-pointer"
              aria-label="Toggle password visibility"
              @click="showPassword = !showPassword"
            />
          </template>
        </q-input>

        <q-input
          v-model="form.password_confirmation"
          label="Confirm password"
          :type="showPassword ? 'text' : 'password'"
          outlined
          autocomplete="new-password"
          :rules="[(val) => !!val || 'Please confirm your password', (val) => val === form.password || 'Passwords do not match']"
        >
          <template #prepend>
            <q-icon name="mdi-lock-check-outline" />
          </template>
        </q-input>

        <q-field
          v-model="form.agree_terms"
          borderless
          dense
          :rules="[(val) => val === true || 'Please accept the terms to continue']"
        >
          <template #control>
            <q-checkbox v-model="form.agree_terms" dense label="I agree to the Terms of Service and Privacy Policy" />
          </template>
        </q-field>

        <q-btn type="submit" color="primary" unelevated class="full-width" size="lg" :loading="loading" label="Create account" />
      </q-form>
    </q-card-section>

    <q-separator />

    <q-card-section class="text-center">
      <span class="text-grey-7">Already have an account?</span>
      <router-link :to="{ name: 'login', query: route.query }" class="text-primary q-ml-xs">Sign in</router-link>
    </q-card-section>
  </q-card>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notification';
import { useValidation } from '@/composables/useValidation';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const notify = useNotificationStore();
const { phone } = useValidation();

const loading = ref(false);
const showPassword = ref(false);

const form = reactive({
  first_name: '',
  last_name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  agree_terms: false,
});

const handleRegister = async () => {
  loading.value = true;

  try {
    // The API stores a single display name
    await authStore.register({
      name: `${form.first_name.trim()} ${form.last_name.trim()}`.trim(),
      email: form.email,
      phone: form.phone || undefined,
      password: form.password,
      password_confirmation: form.password_confirmation,
    });

    notify.success('Account created. Welcome aboard!');

    const redirect = route.query.redirect as string | undefined;
    router.push(redirect && redirect.startsWith('/') ? redirect : { name: 'home' });
  } catch (error) {
    notify.apiError(error, 'Registration failed. Please check the form and try again.');
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.auth-card {
  width: 100%;
  max-width: 480px;
  border-radius: 16px;
}
</style>
