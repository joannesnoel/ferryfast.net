<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="page-header">
      <div class="col">
        <h1 class="text-h4 q-my-none">Fee Configuration</h1>
        <p class="text-grey-7 q-mb-none">Manage platform commission settings</p>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="row justify-center q-py-xl">
      <q-spinner-dots size="50px" color="primary" />
    </div>

    <template v-else>
      <!-- Default Fee Configuration -->
      <q-card class="q-mb-lg">
        <q-card-section>
          <div class="row items-center q-col-gutter-sm">
            <div class="col text-h6">Default Fee Configuration</div>
            <div class="col-auto">
              <q-badge color="primary" label="Applied to new operators" />
            </div>
          </div>
          <p class="text-caption text-grey-7 q-mt-xs q-mb-none">
            Used for operators that do not have their own fee configuration.
          </p>
        </q-card-section>

        <q-separator />

        <q-card-section>
          <q-form ref="defaultFormRef" @submit="saveDefaultConfig">
            <div class="row q-col-gutter-md">
              <div class="col-12 col-md-4">
                <q-select
                  v-model="defaultConfig.fee_type"
                  :options="feeTypeOptions"
                  label="Fee Type"
                  outlined
                  emit-value
                  map-options
                  :rules="[(val) => !!val || 'Fee type is required']"
                />
              </div>

              <div v-if="defaultConfig.fee_type !== 'fixed'" class="col-12 col-md-4">
                <q-input
                  v-model.number="defaultConfig.percentage_rate"
                  label="Fee Percentage"
                  type="number"
                  step="0.01"
                  min="0"
                  max="100"
                  outlined
                  suffix="%"
                  :rules="[(val) => val >= 0 || 'Must be 0 or greater', (val) => val <= 100 || 'Cannot exceed 100%']"
                />
              </div>

              <div v-if="defaultConfig.fee_type !== 'percentage'" class="col-12 col-md-4">
                <q-input
                  v-model.number="defaultConfig.fixed_fee"
                  label="Fixed Fee per Booking"
                  type="number"
                  step="0.01"
                  min="0"
                  outlined
                  prefix="₱"
                  :rules="[(val) => val >= 0 || 'Must be 0 or greater']"
                />
              </div>
            </div>

            <div class="text-caption text-grey-7 q-mt-sm">
              Example: a ₱1,000 fare would carry a {{ formatCurrency(exampleFee(defaultConfig)) }} platform fee.
            </div>

            <div class="row justify-end q-mt-lg">
              <q-btn type="submit" unelevated label="Save Default Configuration" color="primary" :loading="savingDefault" />
            </div>
          </q-form>
        </q-card-section>
      </q-card>

      <!-- Operator-specific Overrides -->
      <q-card>
        <q-card-section>
          <div class="text-h6">Operator Fee Overrides</div>
          <p class="text-caption text-grey-7 q-mb-none">Configure custom fee settings for a specific operator</p>
        </q-card-section>

        <q-separator />

        <q-card-section>
          <div class="row q-col-gutter-md items-end">
            <div class="col-12 col-md-5">
              <q-select
                v-model="selectedOperator"
                :options="operatorOptions"
                label="Select Operator"
                outlined
                emit-value
                map-options
                use-input
                input-debounce="0"
                :loading="loadingOperator"
                @filter="filterOperators"
                @update:model-value="loadOperatorConfig"
              />
            </div>
          </div>
        </q-card-section>

        <!-- Operator Config Form -->
        <q-card-section v-if="selectedOperator && operatorConfig">
          <q-banner class="bg-blue-1 text-blue-10 q-mb-md" rounded>
            <template #avatar>
              <q-icon name="mdi-information-outline" color="info" />
            </template>
            <span v-if="operatorConfig.has_custom">
              <strong>{{ getSelectedOperatorName() }}</strong> has a custom fee configuration
              <span v-if="operatorConfig.effective_from">(since {{ formatDate(operatorConfig.effective_from) }})</span>.
            </span>
            <span v-else>
              <strong>{{ getSelectedOperatorName() }}</strong> currently uses the platform default fee.
            </span>
          </q-banner>

          <q-form ref="operatorFormRef" @submit="saveOperatorConfig">
            <div class="row q-col-gutter-md">
              <div class="col-12 col-md-4">
                <q-select v-model="operatorConfig.fee_type" :options="feeTypeOptions" label="Fee Type" outlined emit-value map-options />
              </div>

              <div v-if="operatorConfig.fee_type !== 'fixed'" class="col-12 col-md-4">
                <q-input
                  v-model.number="operatorConfig.percentage_rate"
                  label="Fee Percentage"
                  type="number"
                  step="0.01"
                  min="0"
                  max="100"
                  outlined
                  suffix="%"
                  :rules="[(val) => val >= 0 || 'Must be 0 or greater', (val) => val <= 100 || 'Cannot exceed 100%']"
                />
              </div>

              <div v-if="operatorConfig.fee_type !== 'percentage'" class="col-12 col-md-4">
                <q-input
                  v-model.number="operatorConfig.fixed_fee"
                  label="Fixed Fee per Booking"
                  type="number"
                  step="0.01"
                  min="0"
                  outlined
                  prefix="₱"
                  :rules="[(val) => val >= 0 || 'Must be 0 or greater']"
                />
              </div>
            </div>

            <div class="text-caption text-grey-7 q-mt-sm">
              Example: a ₱1,000 fare would carry a {{ formatCurrency(exampleFee(operatorConfig)) }} platform fee.
            </div>

            <div class="row justify-end q-mt-lg q-gutter-sm">
              <q-btn flat label="Copy platform default" color="grey-7" @click="resetOperatorConfig" />
              <q-btn type="submit" unelevated label="Save Operator Configuration" color="primary" :loading="savingOperator" />
            </div>
          </q-form>
        </q-card-section>
      </q-card>
    </template>
  </q-page>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { type QForm } from 'quasar';
import { adminService } from '@/services/admin.service';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters, toAmount } from '@/composables/useFormatters';
import type { Operator, FeeType } from '@/types';

const route = useRoute();
const notify = useNotificationStore();
const { formatCurrency, formatDate } = useFormatters();

// Refs
const defaultFormRef = ref<QForm | null>(null);
const operatorFormRef = ref<QForm | null>(null);
const loading = ref(true);
const loadingOperator = ref(false);
const savingDefault = ref(false);
const savingOperator = ref(false);

// State
const operators = ref<Operator[]>([]);
const selectedOperator = ref<number | null>(null);

// Options
const feeTypeOptions = [
  { label: 'Percentage of fare', value: 'percentage' },
  { label: 'Fixed amount per booking', value: 'fixed' },
  { label: 'Percentage + fixed amount', value: 'hybrid' },
];

const allOperatorOptions = ref<{ label: string; value: number }[]>([]);
const operatorOptions = ref<{ label: string; value: number }[]>([]);

interface FeeForm {
  fee_type: FeeType;
  percentage_rate: number;
  fixed_fee: number;
}

// Default configuration
const defaultConfig = reactive<FeeForm>({
  fee_type: 'percentage',
  percentage_rate: 2.5,
  fixed_fee: 0,
});

// Operator-specific configuration
const operatorConfig = ref<(FeeForm & { has_custom: boolean; effective_from: string | null }) | null>(null);

// Methods
function exampleFee(config: FeeForm): number {
  const pct = config.fee_type === 'fixed' ? 0 : (1000 * toAmount(config.percentage_rate)) / 100;
  const fixed = config.fee_type === 'percentage' ? 0 : toAmount(config.fixed_fee);
  return pct + fixed;
}

function filterOperators(val: string, update: (fn: () => void) => void) {
  update(() => {
    const needle = val.toLowerCase();
    operatorOptions.value = needle
      ? allOperatorOptions.value.filter((o) => o.label.toLowerCase().includes(needle))
      : allOperatorOptions.value;
  });
}

async function fetchData() {
  loading.value = true;
  try {
    const [operatorsResponse, defaultFeeConfig] = await Promise.all([
      adminService.getOperators({ per_page: 100 }),
      adminService.getDefaultFeeConfig().catch(() => null),
    ]);

    operators.value = operatorsResponse.data;
    allOperatorOptions.value = operatorsResponse.data.map((t) => ({ label: t.name, value: t.id }));
    operatorOptions.value = allOperatorOptions.value;

    if (defaultFeeConfig) {
      defaultConfig.fee_type = defaultFeeConfig.fee_type || 'percentage';
      defaultConfig.percentage_rate = toAmount(defaultFeeConfig.percentage_rate);
      defaultConfig.fixed_fee = toAmount(defaultFeeConfig.fixed_fee);
    }

    // Deep link from the operator form: ?operator=ID
    const preselect = Number(route.query.operator);
    if (preselect && operators.value.some((o) => o.id === preselect)) {
      selectedOperator.value = preselect;
      await loadOperatorConfig(preselect);
    }
  } catch (error) {
    notify.apiError(error, 'Failed to load fee configuration');
  } finally {
    loading.value = false;
  }
}

async function loadOperatorConfig(operatorId: number | null) {
  if (!operatorId) {
    operatorConfig.value = null;
    return;
  }

  loadingOperator.value = true;
  try {
    // The operator detail payload carries its fee config, if one exists
    const operator = await adminService.getOperator(operatorId);
    const config = operator.fee_config;
    operatorConfig.value = config
      ? {
          has_custom: true,
          fee_type: config.fee_type,
          percentage_rate: toAmount(config.percentage_rate),
          fixed_fee: toAmount(config.fixed_fee),
          effective_from: config.effective_from,
        }
      : {
          has_custom: false,
          fee_type: defaultConfig.fee_type,
          percentage_rate: defaultConfig.percentage_rate,
          fixed_fee: defaultConfig.fixed_fee,
          effective_from: null,
        };
  } catch (error) {
    notify.apiError(error, 'Failed to load the operator fee configuration');
    operatorConfig.value = null;
  } finally {
    loadingOperator.value = false;
  }
}

async function saveDefaultConfig() {
  const valid = await defaultFormRef.value?.validate();
  if (!valid) return;

  savingDefault.value = true;
  try {
    await adminService.updateDefaultFeeConfig({
      fee_type: defaultConfig.fee_type,
      percentage_rate: defaultConfig.fee_type === 'fixed' ? 0 : defaultConfig.percentage_rate,
      fixed_fee: defaultConfig.fee_type === 'percentage' ? 0 : defaultConfig.fixed_fee,
    });
    notify.success('Default fee configuration saved');
  } catch (error) {
    notify.apiError(error, 'Failed to save default configuration');
  } finally {
    savingDefault.value = false;
  }
}

async function saveOperatorConfig() {
  if (!selectedOperator.value || !operatorConfig.value) return;

  const valid = await operatorFormRef.value?.validate();
  if (!valid) return;

  savingOperator.value = true;
  try {
    await adminService.updateOperatorFeeConfig(selectedOperator.value, {
      fee_type: operatorConfig.value.fee_type,
      percentage_rate: operatorConfig.value.fee_type === 'fixed' ? 0 : operatorConfig.value.percentage_rate,
      fixed_fee: operatorConfig.value.fee_type === 'percentage' ? 0 : operatorConfig.value.fixed_fee,
    });
    operatorConfig.value.has_custom = true;
    notify.success('Operator fee configuration saved');
  } catch (error) {
    notify.apiError(error, 'Failed to save operator configuration');
  } finally {
    savingOperator.value = false;
  }
}

function resetOperatorConfig() {
  if (operatorConfig.value) {
    operatorConfig.value.fee_type = defaultConfig.fee_type;
    operatorConfig.value.percentage_rate = defaultConfig.percentage_rate;
    operatorConfig.value.fixed_fee = defaultConfig.fixed_fee;
  }
}

function getSelectedOperatorName(): string {
  const operator = operators.value.find((t) => t.id === selectedOperator.value);
  return operator?.name || '';
}

onMounted(() => {
  fetchData();
});
</script>
