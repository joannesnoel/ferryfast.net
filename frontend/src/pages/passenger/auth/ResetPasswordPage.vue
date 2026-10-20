<template>
  <q-card class="auth-card">
    <q-card-section class="text-center q-pt-lg">
      <q-avatar size="64px" color="primary" text-color="white" class="q-mb-sm">
        <q-icon name="mdi-lock-reset" size="36px" />
      </q-avatar>
      <div class="text-h5 text-weight-bold">Reset your password</div>
      <div class="text-body2 text-grey-7">Choose a new password for your account</div>
    </q-card-section>

    <q-card-section>
      <q-banner v-if="!form.token" class="bg-amber-1 text-amber-10 q-mb-md" rounded dense>
        <template #avatar>
          <q-icon name="mdi-alert-outline" color="amber-9" />
        </template>
        This link is missing its reset token. Please use the link from your email.
      </q-banner>

      <q-form @submit.prevent="handleSubmit" class="q-gutter-y-md">
        <q-input
          v-model="form.email"
          label="Email"
          type="email"
          outlined
          autocomplete="email"
          :rules="[(val) => !!val || 'Email is required']"
        >
          <template #prepend>
            <q-icon name="mdi-email-outline" />
          </template>
        </q-input>

        <q-input
          v-model="form.password"
          label="New password"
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
          label="Confirm new password"
          :type="showPassword ? 'text' : 'password'"
          outlined
          autocomplete="new-password"
          :rules="[(val) => !!val || 'Please confirm your password', (val) => val === form.password || 'Passwords do not match']"
        >
          <template #prepend>
            <q-icon name="mdi-lock-check-outline" />
          </template>
        </q-input>

        <q-btn
          type="submit"
          color="primary"
          unelevated
          class="full-width"
          size="lg"
          :loading="loading"
          :disable="!form.token"
          label="Reset password"
        />
      </q-form>
    </q-card-section>

    <q-separator />

    <q-card-section class="text-center">
      <router-link to="/login" class="text-primary">Back to sign in</router-link>
    </q-card-section>
  </q-card>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { authService } from '@/services';
import { useNotificationStore } from '@/stores/notification';

const router = useRouter();
const route = useRoute();
const notify = useNotificationStore();

const loading = ref(false);
const showPassword = ref(false);

const form = reactive({
  email: '',
  password: '',
  password_confirmation: '',
  token: '',
});

onMounted(() => {
  form.token = (route.query.token as string) || '';
  form.email = (route.query.email as string) || '';
});

const handleSubmit = async () => {
  loading.value = true;

  try {
    await authService.resetPassword(form);
    notify.success('Password reset. You can now sign in with your new password.');
    router.push('/login');
  } catch (error) {
    notify.apiError(error, 'We could not reset your password. The link may have expired.');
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
