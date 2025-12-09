<template>
  <q-card class="forgot-card" style="min-width: 350px; max-width: 400px">
    <q-card-section class="text-center">
      <q-icon name="lock_reset" size="48px" color="primary" />
      <div class="text-h5 q-mt-sm">Forgot Password</div>
      <div class="text-caption text-grey">Enter your email to reset your password</div>
    </q-card-section>

    <q-card-section v-if="!emailSent">
      <q-form @submit.prevent="handleSubmit" class="q-gutter-md">
        <q-input
          v-model="email"
          label="Email"
          type="email"
          outlined
          :rules="[val => !!val || 'Email is required', val => /.+@.+\..+/.test(val) || 'Invalid email']"
        >
          <template v-slot:prepend>
            <q-icon name="email" />
          </template>
        </q-input>

        <q-btn
          type="submit"
          color="primary"
          class="full-width"
          size="lg"
          :loading="loading"
          label="Send Reset Link"
        />
      </q-form>
    </q-card-section>

    <q-card-section v-else class="text-center">
      <q-icon name="mark_email_read" size="64px" color="positive" class="q-mb-md" />
      <div class="text-body1">
        We've sent a password reset link to <strong>{{ email }}</strong>
      </div>
      <div class="text-caption text-grey q-mt-sm">
        Please check your email and follow the instructions.
      </div>
    </q-card-section>

    <q-separator />

    <q-card-section class="text-center">
      <router-link to="/login" class="text-primary">
        Back to Sign In
      </router-link>
    </q-card-section>
  </q-card>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useQuasar } from 'quasar';
import { authService } from '@/services';

const $q = useQuasar();

const loading = ref(false);
const emailSent = ref(false);
const email = ref('');

const handleSubmit = async () => {
  loading.value = true;
  
  try {
    await authService.forgotPassword(email.value);
    emailSent.value = true;
  } catch (error: any) {
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Failed to send reset email',
    });
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.forgot-card {
  border-radius: 12px;
}
</style>
