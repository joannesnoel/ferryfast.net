<template>
  <q-card class="reset-card" style="min-width: 350px; max-width: 400px">
    <q-card-section class="text-center">
      <q-icon name="lock_reset" size="48px" color="primary" />
      <div class="text-h5 q-mt-sm">Reset Password</div>
      <div class="text-caption text-grey">Enter your new password</div>
    </q-card-section>

    <q-card-section>
      <q-form @submit.prevent="handleSubmit" class="q-gutter-md">
        <q-input
          v-model="form.email"
          label="Email"
          type="email"
          outlined
          :rules="[val => !!val || 'Email is required']"
        >
          <template v-slot:prepend>
            <q-icon name="email" />
          </template>
        </q-input>

        <q-input
          v-model="form.password"
          label="New Password"
          :type="showPassword ? 'text' : 'password'"
          outlined
          :rules="[val => !!val || 'Password is required', val => val.length >= 8 || 'Min 8 characters']"
        >
          <template v-slot:prepend>
            <q-icon name="lock" />
          </template>
          <template v-slot:append>
            <q-icon
              :name="showPassword ? 'visibility_off' : 'visibility'"
              class="cursor-pointer"
              @click="showPassword = !showPassword"
            />
          </template>
        </q-input>

        <q-input
          v-model="form.password_confirmation"
          label="Confirm Password"
          :type="showPassword ? 'text' : 'password'"
          outlined
          :rules="[val => !!val || 'Required', val => val === form.password || 'Passwords do not match']"
        >
          <template v-slot:prepend>
            <q-icon name="lock" />
          </template>
        </q-input>

        <q-btn
          type="submit"
          color="primary"
          class="full-width"
          size="lg"
          :loading="loading"
          label="Reset Password"
        />
      </q-form>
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
import { ref, reactive, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useQuasar } from 'quasar';
import { authService } from '@/services';

const router = useRouter();
const route = useRoute();
const $q = useQuasar();

const loading = ref(false);
const showPassword = ref(false);

const form = reactive({
  email: '',
  password: '',
  password_confirmation: '',
  token: '',
});

onMounted(() => {
  form.token = route.query.token as string || '';
  form.email = route.query.email as string || '';
});

const handleSubmit = async () => {
  loading.value = true;
  
  try {
    await authService.resetPassword(form);
    
    $q.notify({
      type: 'positive',
      message: 'Password reset successfully!',
    });

    router.push('/login');
  } catch (error: any) {
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Failed to reset password',
    });
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.reset-card {
  border-radius: 12px;
}
</style>
