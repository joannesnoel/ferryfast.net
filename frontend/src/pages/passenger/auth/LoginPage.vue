<template>
  <q-card class="auth-card">
    <q-card-section class="text-center q-pt-lg">
      <q-avatar size="64px" color="primary" text-color="white" class="q-mb-sm">
        <q-icon name="mdi-ferry" size="36px" />
      </q-avatar>
      <div class="text-h5 text-weight-bold">Welcome back</div>
      <div class="text-body2 text-grey-7">Sign in to manage your bookings</div>
    </q-card-section>

    <q-card-section>
      <q-form @submit.prevent="handleLogin" class="q-gutter-y-md">
        <q-input
          v-model="form.email"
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

        <q-input
          v-model="form.password"
          label="Password"
          :type="showPassword ? 'text' : 'password'"
          outlined
          autocomplete="current-password"
          :rules="[(val) => !!val || 'Password is required']"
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

        <div class="row justify-between items-center">
          <q-checkbox v-model="form.remember" label="Remember me" dense />
          <router-link to="/forgot-password" class="text-primary">Forgot password?</router-link>
        </div>

        <q-btn type="submit" color="primary" unelevated class="full-width" size="lg" :loading="loading" label="Sign in" />
      </q-form>
    </q-card-section>

    <q-separator />

    <q-card-section class="text-center">
      <span class="text-grey-7">Don't have an account?</span>
      <router-link :to="{ name: 'register', query: route.query }" class="text-primary q-ml-xs">Sign up</router-link>
    </q-card-section>

    <!-- Demo credentials (development aid) -->
    <q-card-section v-if="showDemo" class="bg-grey-2">
      <div class="text-caption text-grey-7 q-mb-sm">Demo accounts (password: <code>password</code>)</div>
      <div class="row q-gutter-sm">
        <q-btn flat dense size="sm" color="primary" label="Passenger" @click="fillDemo('passenger@example.com')" />
        <q-btn flat dense size="sm" color="secondary" label="Operator" @click="fillDemo('owner@oceanferries.com')" />
        <q-btn flat dense size="sm" color="accent" label="Admin" @click="fillDemo('admin@ferryfast.net')" />
      </div>
    </q-card-section>
  </q-card>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useNotificationStore } from '@/stores/notification';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const notify = useNotificationStore();

const loading = ref(false);
const showPassword = ref(false);
const showDemo = import.meta.env.DEV;

const form = reactive({
  email: '',
  password: '',
  remember: false,
});

const fillDemo = (email: string) => {
  form.email = email;
  form.password = 'password';
};

const handleLogin = async () => {
  loading.value = true;

  try {
    await authStore.login({ email: form.email, password: form.password });

    notify.success(`Welcome back, ${authStore.user?.name?.split(' ')[0] || 'there'}!`);

    // Go back to where the user was heading, otherwise to their home
    const redirect = route.query.redirect as string | undefined;
    if (redirect && redirect.startsWith('/')) {
      router.push(redirect);
    } else {
      router.push(authStore.homeRoute());
    }
  } catch (error) {
    notify.apiError(error, 'Sign in failed. Please check your email and password.');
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
