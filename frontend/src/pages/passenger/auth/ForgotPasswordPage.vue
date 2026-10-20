<template>
  <q-card class="auth-card">
    <q-card-section class="text-center q-pt-lg">
      <q-avatar size="64px" color="primary" text-color="white" class="q-mb-sm">
        <q-icon name="mdi-lock-reset" size="36px" />
      </q-avatar>
      <div class="text-h5 text-weight-bold">Forgot your password?</div>
      <div class="text-body2 text-grey-7">Enter your email and we'll send you a reset link</div>
    </q-card-section>

    <q-card-section v-if="!emailSent">
      <q-form @submit.prevent="handleSubmit" class="q-gutter-y-md">
        <q-input
          v-model="email"
          label="Email"
          type="email"
          outlined
          autocomplete="email"
          autofocus
          :rules="[(val) => !!val || 'Email is required', (val) => /.+@.+\..+/.test(val) || 'Enter a valid email']"
        >
          <template #prepend>
            <q-icon name="mdi-email-outline" />
          </template>
        </q-input>

        <q-btn type="submit" color="primary" unelevated class="full-width" size="lg" :loading="loading" label="Send reset link" />
      </q-form>
    </q-card-section>

    <q-card-section v-else class="text-center">
      <q-icon name="mdi-email-check-outline" size="64px" color="positive" class="q-mb-md" />
      <div class="text-body1">
        We've sent a password reset link to <strong>{{ email }}</strong>
      </div>
      <div class="text-caption text-grey q-mt-sm">Check your inbox (and spam folder) and follow the instructions.</div>
    </q-card-section>

    <q-separator />

    <q-card-section class="text-center">
      <router-link to="/login" class="text-primary">Back to sign in</router-link>
    </q-card-section>
  </q-card>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { authService } from '@/services';
import { useNotificationStore } from '@/stores/notification';

const notify = useNotificationStore();

const loading = ref(false);
const emailSent = ref(false);
const email = ref('');

const handleSubmit = async () => {
  loading.value = true;

  try {
    await authService.forgotPassword(email.value);
    emailSent.value = true;
  } catch (error) {
    notify.apiError(error, 'We could not send the reset email. Please try again.');
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.auth-card {
  width: 100%;
  max-width: 420px;
  border-radius: 16px;
}
</style>
