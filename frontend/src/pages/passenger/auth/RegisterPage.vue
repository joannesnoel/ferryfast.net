<template>
  <q-card class="register-card" style="min-width: 350px; max-width: 450px">
    <q-card-section class="text-center">
      <q-icon name="directions_boat" size="48px" color="primary" />
      <div class="text-h5 q-mt-sm">Create Account</div>
      <div class="text-caption text-grey">Sign up for a new account</div>
    </q-card-section>

    <q-card-section>
      <q-form @submit.prevent="handleRegister" class="q-gutter-md">
        <div class="row q-col-gutter-sm">
          <div class="col-6">
            <q-input
              v-model="form.first_name"
              label="First Name"
              outlined
              :rules="[val => !!val || 'Required']"
            />
          </div>
          <div class="col-6">
            <q-input
              v-model="form.last_name"
              label="Last Name"
              outlined
              :rules="[val => !!val || 'Required']"
            />
          </div>
        </div>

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
          v-model="form.phone"
          label="Phone Number"
          outlined
          :rules="[val => !!val || 'Phone is required']"
        >
          <template v-slot:prepend>
            <q-icon name="phone" />
          </template>
        </q-input>

        <q-input
          v-model="form.password"
          label="Password"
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

        <q-checkbox
          v-model="form.agree_terms"
          label="I agree to the Terms of Service and Privacy Policy"
        />

        <q-btn
          type="submit"
          color="primary"
          class="full-width"
          size="lg"
          :loading="loading"
          label="Create Account"
        />
      </q-form>
    </q-card-section>

    <q-separator />

    <q-card-section class="text-center">
      <span class="text-grey-7">Already have an account?</span>
      <router-link to="/login" class="text-primary q-ml-xs">
        Sign in
      </router-link>
    </q-card-section>
  </q-card>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useQuasar } from 'quasar';

const router = useRouter();
const authStore = useAuthStore();
const $q = useQuasar();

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
    await authStore.register(form);
    
    $q.notify({
      type: 'positive',
      message: 'Account created successfully!',
    });

    router.push('/');
  } catch (error: any) {
    $q.notify({
      type: 'negative',
      message: error.response?.data?.message || 'Registration failed',
    });
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.register-card {
  border-radius: 12px;
}
</style>
