<template>
  <q-card class="login-card" style="min-width: 350px; max-width: 400px">
    <q-card-section class="text-center">
      <q-icon name="directions_boat" size="48px" color="primary" />
      <div class="text-h5 q-mt-sm">Welcome Back</div>
      <div class="text-caption text-grey">Sign in to your account</div>
    </q-card-section>

    <q-card-section>
      <q-form @submit.prevent="handleLogin" class="q-gutter-md">
        <q-input
          v-model="form.email"
          label="Email"
          type="email"
          outlined
          :rules="[val => !!val || 'Email is required', val => /.+@.+\..+/.test(val) || 'Invalid email']"
        >
          <template v-slot:prepend>
            <q-icon name="email" />
          </template>
        </q-input>

        <q-input
          v-model="form.password"
          label="Password"
          :type="showPassword ? 'text' : 'password'"
          outlined
          :rules="[val => !!val || 'Password is required']"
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

        <div class="row justify-between items-center">
          <q-checkbox v-model="form.remember" label="Remember me" dense />
          <router-link to="/forgot-password" class="text-primary">
            Forgot password?
          </router-link>
        </div>

        <q-btn
          type="submit"
          color="primary"
          class="full-width"
          size="lg"
          :loading="loading"
          label="Sign In"
        />
      </q-form>
    </q-card-section>

    <q-separator />

    <q-card-section class="text-center">
      <span class="text-grey-7">Don't have an account?</span>
      <router-link to="/register" class="text-primary q-ml-xs">
        Sign up
      </router-link>
    </q-card-section>

    <!-- Demo credentials -->
    <q-card-section class="bg-grey-2">
      <div class="text-caption text-grey-7 q-mb-sm">Demo Credentials:</div>
      <div class="row q-gutter-sm">
        <q-btn
          flat
          dense
          size="sm"
          color="primary"
          label="Passenger"
          @click="fillDemo('passenger@example.com')"
        />
        <q-btn
          flat
          dense
          size="sm"
          color="secondary"
          label="Operator"
          @click="fillDemo('owner@oceanferries.com')"
        />
        <q-btn
          flat
          dense
          size="sm"
          color="accent"
          label="Admin"
          @click="fillDemo('admin@ferryfast.net')"
        />
      </div>
    </q-card-section>
  </q-card>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useQuasar } from 'quasar';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const $q = useQuasar();

const loading = ref(false);
const showPassword = ref(false);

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
    
    $q.notify({
      type: 'positive',
      message: 'Login successful!',
    });

    // Redirect based on user role
    const redirect = route.query.redirect as string;
    if (redirect) {
      router.push(redirect);
    } else if (authStore.isSuperAdmin) {
      router.push('/admin');
    } else if (authStore.isOperator) {
      router.push('/manage');
    } else {
      router.push('/');
    }
  } catch (error: any) {
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Login failed. Please check your credentials.',
    });
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.login-card {
  border-radius: 12px;
}
</style>
