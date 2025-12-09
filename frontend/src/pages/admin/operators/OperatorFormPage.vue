<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="row items-center q-mb-lg">
      <q-btn
        flat
        round
        dense
        icon="mdi-arrow-left"
        class="q-mr-sm"
        @click="goBack"
      />
      <div class="col">
        <h1 class="text-h4 q-my-none">
          {{ isEditMode ? 'Edit Operator' : 'Create Operator' }}
        </h1>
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
    <q-form v-else @submit="onSubmit" class="q-gutter-md" ref="formRef">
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
                    :rules="[val => !!val || 'Company name is required']"
                    @update:model-value="generateSlug"
                  />
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.slug"
                    label="URL Slug *"
                    outlined
                    hint="Used in URLs (e.g., ferry.com/operator-name)"
                    :rules="[
                      val => !!val || 'Slug is required',
                      val => /^[a-z0-9-]+$/.test(val) || 'Slug can only contain lowercase letters, numbers, and hyphens'
                    ]"
                  />
                </div>
                <div class="col-12">
                  <q-input
                    v-model="form.domain"
                    label="Custom Domain"
                    outlined
                    hint="Optional custom domain (e.g., booking.oceanferries.com)"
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
                    label="Email Address"
                    type="email"
                    outlined
                    :rules="[
                      val => !val || /.+@.+\..+/.test(val) || 'Invalid email format'
                    ]"
                  >
                    <template #prepend>
                      <q-icon name="mdi-email" />
                    </template>
                  </q-input>
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.phone"
                    label="Phone Number"
                    outlined
                  >
                    <template #prepend>
                      <q-icon name="mdi-phone" />
                    </template>
                  </q-input>
                </div>
                <div class="col-12">
                  <q-input
                    v-model="form.address"
                    label="Business Address"
                    type="textarea"
                    outlined
                    rows="2"
                  />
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
                  <q-input
                    v-model="form.owner_name"
                    label="Owner Name *"
                    outlined
                    :rules="[val => !!val || 'Owner name is required']"
                  />
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.owner_email"
                    label="Owner Email *"
                    type="email"
                    outlined
                    :rules="[
                      val => !!val || 'Owner email is required',
                      val => /.+@.+\..+/.test(val) || 'Invalid email format'
                    ]"
                  />
                </div>
                <div class="col-12 col-sm-6">
                  <q-input
                    v-model="form.owner_password"
                    label="Password *"
                    :type="showPassword ? 'text' : 'password'"
                    outlined
                    :rules="[
                      val => !!val || 'Password is required',
                      val => val.length >= 8 || 'Password must be at least 8 characters'
                    ]"
                  >
                    <template #append>
                      <q-icon
                        :name="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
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
                    :rules="[
                      val => !!val || 'Please confirm password',
                      val => val === form.owner_password || 'Passwords do not match'
                    ]"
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
              
              <q-select
                v-model="form.status"
                :options="statusOptions"
                label="Account Status"
                outlined
                emit-value
                map-options
              />
              
              <q-banner v-if="form.status === 'suspended'" class="bg-warning-1 text-warning q-mt-md" rounded>
                <template #avatar>
                  <q-icon name="mdi-alert" />
                </template>
                Suspended operators cannot process new bookings.
              </q-banner>
              
              <q-banner v-if="form.status === 'inactive'" class="bg-negative-1 text-negative q-mt-md" rounded>
                <template #avatar>
                  <q-icon name="mdi-alert-circle" />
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
                Platform fee settings for this operator.
              </p>
              
              <q-select
                v-model="form.fee_type"
                :options="feeTypeOptions"
                label="Fee Type"
                outlined
                emit-value
                map-options
                class="q-mb-md"
              />
              
              <q-input
                v-if="form.fee_type === 'percentage'"
                v-model.number="form.fee_percentage"
                label="Fee Percentage"
                type="number"
                step="0.01"
                min="0"
                max="100"
                outlined
                suffix="%"
                :rules="[
                  val => val >= 0 || 'Must be 0 or greater',
                  val => val <= 100 || 'Cannot exceed 100%'
                ]"
              />
              
              <q-input
                v-if="form.fee_type === 'fixed'"
                v-model.number="form.fee_fixed"
                label="Fixed Fee"
                type="number"
                step="0.01"
                min="0"
                outlined
                prefix="PHP"
                :rules="[val => val >= 0 || 'Must be 0 or greater']"
              />
              
              <div v-if="form.fee_type === 'tiered'" class="q-mt-md">
                <div class="text-subtitle2 q-mb-sm">Fee Tiers</div>
                <div v-for="(tier, index) in form.fee_tiers" :key="index" class="row q-col-gutter-xs q-mb-sm items-center">
                  <div class="col">
                    <q-input
                      v-model.number="tier.min"
                      label="Min"
                      type="number"
                      dense
                      outlined
                    />
                  </div>
                  <div class="col">
                    <q-input
                      v-model.number="tier.max"
                      label="Max"
                      type="number"
                      dense
                      outlined
                    />
                  </div>
                  <div class="col">
                    <q-input
                      v-model.number="tier.fee"
                      label="Fee %"
                      type="number"
                      step="0.01"
                      dense
                      outlined
                    />
                  </div>
                  <div class="col-auto">
                    <q-btn
                      flat
                      dense
                      round
                      icon="mdi-delete"
                      color="negative"
                      @click="removeTier(index)"
                      :disable="form.fee_tiers.length <= 1"
                    />
                  </div>
                </div>
                <q-btn
                  flat
                  dense
                  color="primary"
                  icon="mdi-plus"
                  label="Add Tier"
                  @click="addTier"
                />
              </div>
            </q-card-section>
          </q-card>

          <!-- Logo Upload -->
          <q-card class="q-mt-md">
            <q-card-section>
              <div class="text-h6 q-mb-md">Logo</div>
              
              <div class="text-center q-pa-md bg-grey-2 rounded-borders">
                <q-avatar v-if="form.logo_preview || form.logo_path" size="80px">
                  <img :src="form.logo_preview || form.logo_path" alt="Logo preview" />
                </q-avatar>
                <q-avatar v-else color="grey-4" text-color="grey-7" size="80px">
                  <q-icon name="mdi-image" size="40px" />
                </q-avatar>
              </div>
              
              <q-file
                v-model="form.logo_file"
                label="Upload Logo"
                outlined
                accept="image/*"
                class="q-mt-md"
                @update:model-value="handleLogoChange"
              >
                <template #prepend>
                  <q-icon name="mdi-upload" />
                </template>
              </q-file>
              <div class="text-caption text-grey-6 q-mt-xs">
                Recommended: 200x200px, PNG or JPG
              </div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <!-- Form Actions -->
      <div class="row justify-end q-gutter-sm q-mt-lg">
        <q-btn
          flat
          label="Cancel"
          color="grey-7"
          @click="goBack"
        />
        <q-btn
          type="submit"
          :label="isEditMode ? 'Update Operator' : 'Create Operator'"
          color="primary"
          :loading="submitting"
        />
      </div>
    </q-form>
  </q-page>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useQuasar, type QForm } from 'quasar';
import { adminService } from '@/services/admin.service';
import type { Operator } from '@/types';

const route = useRoute();
const router = useRouter();
const $q = useQuasar();

// Refs
const formRef = ref<QForm | null>(null);
const loading = ref(false);
const submitting = ref(false);
const showPassword = ref(false);
const operator = ref<Operator | null>(null);

// Computed
const isEditMode = computed(() => !!route.params.id);
const operatorId = computed(() => route.params.id ? Number(route.params.id) : null);

// Form
interface FeeTier {
  min: number;
  max: number | null;
  fee: number;
}

const form = reactive({
  name: '',
  slug: '',
  domain: '',
  email: '',
  phone: '',
  address: '',
  status: 'active',
  // Owner account (create only)
  owner_name: '',
  owner_email: '',
  owner_password: '',
  owner_password_confirmation: '',
  // Fee configuration
  fee_type: 'percentage',
  fee_percentage: 5,
  fee_fixed: 50,
  fee_tiers: [{ min: 0, max: 10000, fee: 5 }] as FeeTier[],
  // Logo
  logo_path: '',
  logo_file: null as File | null,
  logo_preview: '',
});

// Options
const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Suspended', value: 'suspended' },
  { label: 'Inactive', value: 'inactive' },
];

const feeTypeOptions = [
  { label: 'Percentage', value: 'percentage' },
  { label: 'Fixed Amount', value: 'fixed' },
  { label: 'Tiered', value: 'tiered' },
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

function handleLogoChange(file: File | null) {
  if (file) {
    const reader = new FileReader();
    reader.onload = (e) => {
      form.logo_preview = e.target?.result as string;
    };
    reader.readAsDataURL(file);
  } else {
    form.logo_preview = '';
  }
}

function addTier() {
  const lastTier = form.fee_tiers[form.fee_tiers.length - 1];
  form.fee_tiers.push({
    min: (lastTier.max || 0) + 1,
    max: null,
    fee: lastTier.fee,
  });
}

function removeTier(index: number) {
  if (form.fee_tiers.length > 1) {
    form.fee_tiers.splice(index, 1);
  }
}

async function fetchOperator() {
  if (!operatorId.value) return;
  
  loading.value = true;
  try {
    const data = await adminService.getOperator(operatorId.value);
    operator.value = data;
    
    // Populate form
    form.name = data.name;
    form.slug = data.slug;
    form.domain = data.domain || '';
    form.email = data.email || '';
    form.phone = data.phone || '';
    form.status = data.status;
    form.logo_path = data.logo_path || '';
    
    // Note: Fee config would need to be loaded separately if available
  } catch (error) {
    console.error('Failed to fetch operator:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load operator details',
    });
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
    const payload: Record<string, unknown> = {
      name: form.name,
      slug: form.slug,
      domain: form.domain || null,
      email: form.email || null,
      phone: form.phone || null,
      address: form.address || null,
      status: form.status,
    };
    
    if (!isEditMode.value) {
      // Add owner account info for create
      payload.owner_name = form.owner_name;
      payload.owner_email = form.owner_email;
      payload.owner_password = form.owner_password;
      payload.owner_password_confirmation = form.owner_password_confirmation;
      
      // Add fee configuration
      payload.fee_type = form.fee_type;
      if (form.fee_type === 'percentage') {
        payload.fee_percentage = form.fee_percentage;
      } else if (form.fee_type === 'fixed') {
        payload.fee_fixed = form.fee_fixed;
      } else if (form.fee_type === 'tiered') {
        payload.fee_tiers = form.fee_tiers;
      }
    }
    
    // TODO: Handle logo upload via separate API if needed
    
    if (isEditMode.value && operatorId.value) {
      await adminService.updateOperator(operatorId.value, payload);
      $q.notify({
        type: 'positive',
        message: 'Operator updated successfully',
      });
    } else {
      await adminService.createOperator(payload as never);
      $q.notify({
        type: 'positive',
        message: 'Operator created successfully',
      });
    }
    
    router.push({ name: 'admin-operators' });
  } catch (error: unknown) {
    console.error('Failed to save operator:', error);
    const err = error as { response?: { data?: { message?: string } } };
    $q.notify({
      type: 'negative',
      message: err.response?.data?.message || 'Failed to save operator',
    });
  } finally {
    submitting.value = false;
  }
}

function goBack() {
  router.back();
}

onMounted(() => {
  if (isEditMode.value) {
    fetchOperator();
  }
});
</script>

<style scoped>
.bg-warning-1 {
  background-color: rgba(255, 193, 7, 0.1);
}
.bg-negative-1 {
  background-color: rgba(244, 67, 54, 0.1);
}
</style>
