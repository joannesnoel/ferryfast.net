<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="page-header">
      <q-btn flat round dense icon="mdi-arrow-left" aria-label="Back" @click="goBack" />
      <div class="col">
        <h1 class="text-h4 q-my-none">{{ isEditMode ? 'Edit Operator' : 'Create Operator' }}</h1>
        <p class="text-grey-7 q-mb-none">
          {{ isEditMode ? 'Update operator information' : 'Add a new ferry operator to the platform' }}
        </p>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="row justify-center q-py-xl">
      <q-spinner-dots size="50px" color="primary" />
    </div>

    <!-- Form -->
    <q-form v-else ref="formRef" @submit="onSubmit" class="q-gutter-y-md">
      <div class="row q-col-gutter-md">
        <!-- Left Column: Basic Information -->
        <div class="col-12 col-md-8">
          <q-card>
            <q-card-section>
              <div class="text-h6 q-mb-md">Basic Information</div>

              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.name"
                    label="Company Name *"
                    outlined
                    :rules="[(val) => !!val || 'Company name is required']"
                    @update:model-value="generateSlug"
                  />
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.slug"
                    label="URL Slug *"
                    outlined
                    :hint="`Booking site: ${form.slug || 'slug'}.${platformDomain}`"
                    :rules="[
                      (val) => !!val || 'Slug is required',
                      (val) => /^[a-z0-9-]+$/.test(val) || 'Use lowercase letters, numbers and hyphens only',
                    ]"
                  />
                </div>
                <div class="col-12">
                  <q-input
                    v-model="form.domain"
                    label="Custom Domain"
                    outlined
                    hint="Optional. Point this hostname at the platform to use it instead of the subdomain."
                    placeholder="booking.example.com"
                  />
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Contact Information -->
          <q-card class="q-mt-md">
            <q-card-section>
              <div class="text-h6 q-mb-md">Contact Information</div>

              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.email"
                    label="Email Address *"
                    type="email"
                    outlined
                    :rules="[(val) => !!val || 'Email is required', (val) => /.+@.+\..+/.test(val) || 'Invalid email format']"
                  >
                    <template #prepend>
                      <q-icon name="mdi-email-outline" />
                    </template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-6">
                  <q-input v-model="form.phone" label="Phone Number" outlined>
                    <template #prepend>
                      <q-icon name="mdi-phone-outline" />
                    </template>
                  </q-input>
                </div>
                <div class="col-12">
                  <q-input v-model="form.address" label="Business Address" type="textarea" outlined rows="2" />
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Owner Account (only for create mode) -->
          <q-card v-if="!isEditMode" class="q-mt-md">
            <q-card-section>
              <div class="text-h6 q-mb-md">Owner Account</div>
              <p class="text-caption text-grey-7 q-mb-md">
                This account will have full access to manage the operator's operations.
              </p>

              <div class="row q-col-gutter-md">
                <div class="col-12 col-sm-6">
                  <q-input v-model="form.owner_name" label="Owner Name *" outlined :rules="[(val) => !!val || 'Owner name is required']" />
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.owner_email"
                    label="Owner Email *"
                    type="email"
                    outlined
                    :rules="[(val) => !!val || 'Owner email is required', (val) => /.+@.+\..+/.test(val) || 'Invalid email format']"
                  />
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.owner_password"
                    label="Password *"
                    :type="showPassword ? 'text' : 'password'"
                    outlined
                    :rules="[(val) => !!val || 'Password is required', (val) => val.length >= 8 || 'Password must be at least 8 characters']"
                  >
                    <template #append>
                      <q-icon
                        :name="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
                        class="cursor-pointer"
                        @click="showPassword = !showPassword"
                      />
                    </template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.owner_password_confirmation"
                    label="Confirm Password *"
                    :type="showPassword ? 'text' : 'password'"
                    outlined
                    :rules="[(val) => !!val || 'Please confirm password', (val) => val === form.owner_password || 'Passwords do not match']"
                  />
                </div>
              </div>
            </q-card-section>
          </q-card>
        </div>

        <!-- Right Column: Status & Fee Configuration -->
        <div class="col-12 col-md-4">
          <q-card>
            <q-card-section>
              <div class="text-h6 q-mb-md">Status</div>

              <q-select v-model="form.status" :options="statusOptions" label="Account Status" outlined emit-value map-options />

              <q-banner v-if="form.status === 'suspended'" class="bg-amber-1 text-amber-10 q-mt-md" rounded>
                <template #avatar>
                  <q-icon name="mdi-alert-outline" color="amber-9" />
                </template>
                Suspended operators cannot process new bookings.
              </q-banner>

              <q-banner v-if="form.status === 'inactive'" class="bg-red-1 text-red-9 q-mt-md" rounded>
                <template #avatar>
                  <q-icon name="mdi-alert-circle-outline" color="negative" />
                </template>
                Inactive operators are hidden from the public.
              </q-banner>
            </q-card-section>
          </q-card>

          <!-- Fee Configuration -->
          <q-card class="q-mt-md">
            <q-card-section>
              <div class="text-h6 q-mb-md">Fee Configuration</div>
              <p class="text-caption text-grey-7 q-mb-md">
                Platform fee charged on this operator's bookings.
                <span v-if="isEditMode">Manage it from the Fee Configuration page.</span>
              </p>

              <template v-if="!isEditMode">
                <q-select v-model="form.fee_type" :options="feeTypeOptions" label="Fee Type" outlined emit-value map-options class="q-mb-md" />

                <q-input
                  v-if="form.fee_type === 'percentage' || form.fee_type === 'hybrid'"
                  v-model.number="form.percentage_rate"
                  label="Fee Percentage"
                  type="number"
                  step="0.01"
                  min="0"
                  max="100"
                  outlined
                  suffix="%"
                  class="q-mb-md"
                  :rules="[(val) => val >= 0 || 'Must be 0 or greater', (val) => val <= 100 || 'Cannot exceed 100%']"
                />

                <q-input
                  v-if="form.fee_type === 'fixed' || form.fee_type === 'hybrid'"
                  v-model.number="form.fixed_fee"
                  label="Fixed Fee per Booking"
                  type="number"
                  step="0.01"
                  min="0"
                  outlined
                  prefix="₱"
                  :rules="[(val) => val >= 0 || 'Must be 0 or greater']"
                />
              </template>

              <q-list v-else dense>
                <q-item class="q-px-none">
                  <q-item-section>
                    <q-item-label caption>Fee Type</q-item-label>
                    <q-item-label class="text-capitalize">{{ operator?.fee_config?.fee_type || 'Platform default' }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item v-if="operator?.fee_config" class="q-px-none">
                  <q-item-section>
                    <q-item-label caption>Rate</q-item-label>
                    <q-item-label>
                      {{ feeSummary(operator.fee_config) }}
                    </q-item-label>
                  </q-item-section>
                </q-item>
              </q-list>
              <q-btn v-if="isEditMode" flat dense color="primary" label="Edit fees" :to="{ name: 'admin-fee-config', query: { operator: operatorId } }" class="q-mt-sm" />
            </q-card-section>
          </q-card>
        </div>
      </div>

      <!-- Form Actions -->
      <div class="row justify-end q-gutter-sm q-mt-lg">
        <q-btn flat label="Cancel" color="grey-7" @click="goBack" />
        <q-btn type="submit" unelevated :label="isEditMode ? 'Update Operator' : 'Create Operator'" color="primary" :loading="submitting" />
      </div>
    </q-form>
  </q-page>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { type QForm } from 'quasar';
import { adminService } from '@/services/admin.service';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import type { Operator, CreateOperatorForm } from '@/types';

const route = useRoute();
const router = useRouter();
const notify = useNotificationStore();
const { formatCurrency } = useFormatters();

// Refs
const formRef = ref<QForm | null>(null);
const loading = ref(false);
const submitting = ref(false);
const showPassword = ref(false);
const operator = ref<Operator | null>(null);

const platformDomain = window.location.hostname.split('.').slice(-2).join('.') || 'ferryfast.net';

// Computed
const isEditMode = computed(() => !!route.params.id);
const operatorId = computed(() => (route.params.id ? Number(route.params.id) : null));

const form = reactive({
  name: '',
  slug: '',
  domain: '',
  email: '',
  phone: '',
  address: '',
  status: 'active' as 'active' | 'suspended' | 'inactive',
  // Owner account (create only)
  owner_name: '',
  owner_email: '',
  owner_password: '',
  owner_password_confirmation: '',
  // Fee configuration (create only)
  fee_type: 'percentage' as 'percentage' | 'fixed' | 'hybrid',
  percentage_rate: 2.5,
  fixed_fee: 0,
});

// Options
const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Suspended', value: 'suspended' },
  { label: 'Inactive', value: 'inactive' },
];

const feeTypeOptions = [
  { label: 'Percentage of fare', value: 'percentage' },
  { label: 'Fixed amount per booking', value: 'fixed' },
  { label: 'Percentage + fixed amount', value: 'hybrid' },
];

// Methods
function generateSlug() {
  if (!isEditMode.value) {
    form.slug = form.name
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '');
  }
}

function feeSummary(config: NonNullable<Operator['fee_config']>): string {
  const parts = [];
  if (config.fee_type !== 'fixed') parts.push(`${Number(config.percentage_rate || 0)}%`);
  if (config.fee_type !== 'percentage') parts.push(formatCurrency(config.fixed_fee));
  return parts.join(' + ') || '—';
}

async function fetchOperator() {
  if (!operatorId.value) return;

  loading.value = true;
  try {
    const data = await adminService.getOperator(operatorId.value);
    operator.value = data;

    form.name = data.name;
    form.slug = data.slug;
    form.domain = data.domain || '';
    form.email = data.email || '';
    form.phone = data.phone || '';
    form.address = data.address || '';
    form.status = data.status;
  } catch (error) {
    notify.apiError(error, 'Failed to load operator details');
    router.push({ name: 'admin-operators' });
  } finally {
    loading.value = false;
  }
}

async function onSubmit() {
  const valid = await formRef.value?.validate();
  if (!valid) return;

  submitting.value = true;
  try {
    const payload: CreateOperatorForm = {
      name: form.name,
      slug: form.slug,
      domain: form.domain || null,
      email: form.email,
      phone: form.phone || null,
      address: form.address || null,
    };

    if (isEditMode.value && operatorId.value) {
      await adminService.updateOperator(operatorId.value, payload);
      // Status has its own endpoint
      if (operator.value && operator.value.status !== form.status) {
        await adminService.updateOperatorStatus(operatorId.value, form.status);
      }
      notify.success('Operator updated');
    } else {
      payload.status = form.status;
      payload.owner_name = form.owner_name;
      payload.owner_email = form.owner_email;
      payload.owner_password = form.owner_password;
      payload.fee_type = form.fee_type;
      payload.percentage_rate = form.fee_type === 'fixed' ? 0 : form.percentage_rate;
      payload.fixed_fee = form.fee_type === 'percentage' ? 0 : form.fixed_fee;

      await adminService.createOperator(payload);
      notify.success('Operator created');
    }

    router.push({ name: 'admin-operators' });
  } catch (error) {
    notify.apiError(error, 'Failed to save operator');
  } finally {
    submitting.value = false;
  }
}

function goBack() {
  router.push({ name: 'admin-operators' });
}

onMounted(() => {
  if (isEditMode.value) {
    fetchOperator();
  }
});
</script>
