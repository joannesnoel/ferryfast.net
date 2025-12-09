<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="row items-center q-mb-lg">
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
          <div class="row items-center">
            <div class="text-h6">Default Fee Configuration</div>
            <q-space />
            <q-badge color="primary" label="Applied to new operators" />
          </div>
          <p class="text-caption text-grey-7 q-mt-xs">
            These settings will be applied to all new operators by default
          </p>
        </q-card-section>

        <q-separator />

        <q-card-section>
          <q-form @submit="saveDefaultConfig" ref="defaultFormRef">
            <div class="row q-col-gutter-md">
              <div class="col-12 col-md-6">
                <q-select
                  v-model="defaultConfig.fee_type"
                  :options="feeTypeOptions"
                  label="Fee Type"
                  outlined
                  emit-value
                  map-options
                  :rules="[val => !!val || 'Fee type is required']"
                />
              </div>

              <div class="col-12 col-md-6" v-if="defaultConfig.fee_type === 'percentage'">
                <q-input
                  v-model.number="defaultConfig.fee_percentage"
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
              </div>

              <div class="col-12 col-md-6" v-if="defaultConfig.fee_type === 'fixed'">
                <q-input
                  v-model.number="defaultConfig.fee_fixed"
                  label="Fixed Fee"
                  type="number"
                  step="0.01"
                  min="0"
                  outlined
                  prefix="PHP"
                  :rules="[val => val >= 0 || 'Must be 0 or greater']"
                />
              </div>

              <div class="col-12 col-md-6">
                <q-input
                  v-model.number="defaultConfig.min_fee"
                  label="Minimum Fee"
                  type="number"
                  step="0.01"
                  min="0"
                  outlined
                  prefix="PHP"
                  hint="Minimum fee charged per booking"
                />
              </div>

              <div class="col-12 col-md-6">
                <q-input
                  v-model.number="defaultConfig.max_fee"
                  label="Maximum Fee (Optional)"
                  type="number"
                  step="0.01"
                  min="0"
                  outlined
                  prefix="PHP"
                  hint="Leave empty for no maximum"
                  clearable
                />
              </div>
            </div>

            <!-- Fee Tiers (if tiered) -->
            <div v-if="defaultConfig.fee_type === 'tiered'" class="q-mt-md">
              <div class="text-subtitle2 q-mb-sm">Fee Tiers</div>
              <div class="text-caption text-grey-7 q-mb-md">
                Define commission rates based on booking amount ranges
              </div>

              <div v-for="(tier, index) in defaultConfig.fee_tiers" :key="index" class="row q-col-gutter-sm q-mb-sm items-center">
                <div class="col-12 col-sm-3">
                  <q-input
                    v-model.number="tier.min"
                    label="Min Amount"
                    type="number"
                    dense
                    outlined
                    prefix="PHP"
                  />
                </div>
                <div class="col-12 col-sm-3">
                  <q-input
                    v-model.number="tier.max"
                    label="Max Amount"
                    type="number"
                    dense
                    outlined
                    prefix="PHP"
                    :placeholder="index === defaultConfig.fee_tiers.length - 1 ? 'No limit' : ''"
                  />
                </div>
                <div class="col-12 col-sm-3">
                  <q-input
                    v-model.number="tier.fee"
                    label="Fee %"
                    type="number"
                    step="0.01"
                    dense
                    outlined
                    suffix="%"
                  />
                </div>
                <div class="col-auto">
                  <q-btn
                    flat
                    dense
                    round
                    icon="mdi-delete"
                    color="negative"
                    @click="removeDefaultTier(index)"
                    :disable="defaultConfig.fee_tiers.length <= 1"
                  >
                    <q-tooltip>Remove tier</q-tooltip>
                  </q-btn>
                </div>
              </div>

              <q-btn
                flat
                dense
                color="primary"
                icon="mdi-plus"
                label="Add Tier"
                @click="addDefaultTier"
              />
            </div>

            <div class="row justify-end q-mt-lg">
              <q-btn
                type="submit"
                label="Save Default Configuration"
                color="primary"
                :loading="savingDefault"
              />
            </div>
          </q-form>
        </q-card-section>
      </q-card>

      <!-- Operator-specific Overrides -->
      <q-card>
        <q-card-section>
          <div class="text-h6">Operator Fee Overrides</div>
          <p class="text-caption text-grey-7">
            Configure custom fee settings for specific operators
          </p>
        </q-card-section>

        <q-separator />

        <q-card-section>
          <div class="row q-col-gutter-md items-end">
            <div class="col-12 col-md-4">
              <q-select
                v-model="selectedOperator"
                :options="operatorOptions"
                label="Select Operator"
                outlined
                emit-value
                map-options
                @update:model-value="loadOperatorConfig"
              />
            </div>
          </div>
        </q-card-section>

        <!-- Operator Config Form -->
        <q-card-section v-if="selectedOperator && operatorConfig">
          <q-banner class="bg-blue-1 text-blue q-mb-md" rounded>
            <template #avatar>
              <q-icon name="mdi-information" />
            </template>
            Configuring fee settings for <strong>{{ getSelectedOperatorName() }}</strong>
          </q-banner>

          <q-form @submit="saveOperatorConfig" ref="operatorFormRef">
            <div class="row q-col-gutter-md">
              <div class="col-12">
                <q-toggle
                  v-model="operatorConfig.use_custom"
                  label="Use custom fee configuration"
                />
              </div>

              <template v-if="operatorConfig.use_custom">
                <div class="col-12 col-md-6">
                  <q-select
                    v-model="operatorConfig.fee_type"
                    :options="feeTypeOptions"
                    label="Fee Type"
                    outlined
                    emit-value
                    map-options
                  />
                </div>

                <div class="col-12 col-md-6" v-if="operatorConfig.fee_type === 'percentage'">
                  <q-input
                    v-model.number="operatorConfig.fee_percentage"
                    label="Fee Percentage"
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                    outlined
                    suffix="%"
                  />
                </div>

                <div class="col-12 col-md-6" v-if="operatorConfig.fee_type === 'fixed'">
                  <q-input
                    v-model.number="operatorConfig.fee_fixed"
                    label="Fixed Fee"
                    type="number"
                    step="0.01"
                    min="0"
                    outlined
                    prefix="PHP"
                  />
                </div>

                <div class="col-12 col-md-6">
                  <q-input
                    v-model.number="operatorConfig.min_fee"
                    label="Minimum Fee"
                    type="number"
                    step="0.01"
                    min="0"
                    outlined
                    prefix="PHP"
                  />
                </div>

                <div class="col-12 col-md-6">
                  <q-input
                    v-model.number="operatorConfig.max_fee"
                    label="Maximum Fee"
                    type="number"
                    step="0.01"
                    min="0"
                    outlined
                    prefix="PHP"
                    clearable
                  />
                </div>
              </template>

              <div class="col-12" v-if="!operatorConfig.use_custom">
                <q-banner class="bg-grey-2" rounded>
                  <template #avatar>
                    <q-icon name="mdi-cog" />
                  </template>
                  Using default platform fee configuration
                </q-banner>
              </div>
            </div>

            <div class="row justify-end q-mt-lg q-gutter-sm">
              <q-btn
                flat
                label="Reset to Default"
                color="grey-7"
                @click="resetOperatorConfig"
              />
              <q-btn
                type="submit"
                label="Save Operator Configuration"
                color="primary"
                :loading="savingOperator"
              />
            </div>
          </q-form>
        </q-card-section>
      </q-card>
    </template>
  </q-page>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import { useQuasar, type QForm } from 'quasar';
import { adminService } from '@/services/admin.service';
import type { Operator, OperatorFeeConfig } from '@/types';

const $q = useQuasar();

// Refs
const defaultFormRef = ref<QForm | null>(null);
const operatorFormRef = ref<QForm | null>(null);
const loading = ref(true);
const savingDefault = ref(false);
const savingOperator = ref(false);

// State
const operators = ref<Operator[]>([]);
const selectedOperator = ref<number | null>(null);

// Options
const feeTypeOptions = [
  { label: 'Percentage', value: 'percentage' },
  { label: 'Fixed Amount', value: 'fixed' },
  { label: 'Tiered', value: 'tiered' },
];

const operatorOptions = ref<{ label: string; value: number }[]>([]);

// Default configuration
interface FeeTier {
  min: number;
  max: number | null;
  fee: number;
}

const defaultConfig = reactive({
  fee_type: 'percentage',
  fee_percentage: 5,
  fee_fixed: 50,
  min_fee: 10,
  max_fee: null as number | null,
  fee_tiers: [{ min: 0, max: 10000, fee: 5 }] as FeeTier[],
});

// Operator-specific configuration
const operatorConfig = ref<{
  use_custom: boolean;
  fee_type: string;
  fee_percentage: number;
  fee_fixed: number;
  min_fee: number;
  max_fee: number | null;
} | null>(null);

// Methods
async function fetchData() {
  loading.value = true;
  try {
    const [operatorsResponse, defaultFeeConfig] = await Promise.all([
      adminService.getOperators({ per_page: 100 }),
      adminService.getDefaultFeeConfig().catch(() => null),
    ]);

    operators.value = operatorsResponse.data;
    operatorOptions.value = operatorsResponse.data.map(t => ({
      label: t.name,
      value: t.id,
    }));

    if (defaultFeeConfig) {
      defaultConfig.fee_type = defaultFeeConfig.fee_type || 'percentage';
      defaultConfig.fee_percentage = defaultFeeConfig.fee_percentage || 5;
      defaultConfig.fee_fixed = defaultFeeConfig.fee_fixed || 50;
      defaultConfig.min_fee = defaultFeeConfig.min_fee || 10;
      defaultConfig.max_fee = defaultFeeConfig.max_fee || null;
    }
  } catch (error) {
    console.error('Failed to fetch data:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load fee configuration',
    });
  } finally {
    loading.value = false;
  }
}

async function loadOperatorConfig(operatorId: number | null) {
  if (!operatorId) {
    operatorConfig.value = null;
    return;
  }

  try {
    const operator = operators.value.find(t => t.id === operatorId);
    // For now, set defaults - in a real app, you'd fetch operator-specific config
    operatorConfig.value = {
      use_custom: false,
      fee_type: defaultConfig.fee_type,
      fee_percentage: defaultConfig.fee_percentage,
      fee_fixed: defaultConfig.fee_fixed,
      min_fee: defaultConfig.min_fee,
      max_fee: defaultConfig.max_fee,
    };

    // Try to get operator-specific config
    try {
      const stats = await adminService.getOperatorStats(operatorId);
      const feeConfig = (stats as Record<string, unknown>).fee_config as OperatorFeeConfig | undefined;
      if (feeConfig) {
        operatorConfig.value = {
          use_custom: true,
          fee_type: feeConfig.fee_type || 'percentage',
          fee_percentage: feeConfig.fee_percentage || 5,
          fee_fixed: feeConfig.fee_fixed || 50,
          min_fee: feeConfig.min_fee || 10,
          max_fee: feeConfig.max_fee || null,
        };
      }
    } catch {
      // Use defaults if no operator config found
    }
  } catch (error) {
    console.error('Failed to load operator config:', error);
  }
}

async function saveDefaultConfig() {
  const valid = await defaultFormRef.value?.validate();
  if (!valid) return;

  savingDefault.value = true;
  try {
    await adminService.updateDefaultFeeConfig({
      fee_type: defaultConfig.fee_type,
      fee_percentage: defaultConfig.fee_percentage,
      fee_fixed: defaultConfig.fee_fixed,
      min_fee: defaultConfig.min_fee,
      max_fee: defaultConfig.max_fee || undefined,
    });

    $q.notify({
      type: 'positive',
      message: 'Default fee configuration saved successfully',
    });
  } catch (error) {
    console.error('Failed to save default config:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to save default configuration',
    });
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
      fee_type: operatorConfig.value.use_custom ? operatorConfig.value.fee_type : undefined,
      fee_percentage: operatorConfig.value.use_custom ? operatorConfig.value.fee_percentage : undefined,
      fee_fixed: operatorConfig.value.use_custom ? operatorConfig.value.fee_fixed : undefined,
      min_fee: operatorConfig.value.use_custom ? operatorConfig.value.min_fee : undefined,
      max_fee: operatorConfig.value.use_custom ? operatorConfig.value.max_fee || undefined : undefined,
    });

    $q.notify({
      type: 'positive',
      message: 'Operator fee configuration saved successfully',
    });
  } catch (error) {
    console.error('Failed to save operator config:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to save operator configuration',
    });
  } finally {
    savingOperator.value = false;
  }
}

function resetOperatorConfig() {
  if (operatorConfig.value) {
    operatorConfig.value.use_custom = false;
    operatorConfig.value.fee_type = defaultConfig.fee_type;
    operatorConfig.value.fee_percentage = defaultConfig.fee_percentage;
    operatorConfig.value.fee_fixed = defaultConfig.fee_fixed;
    operatorConfig.value.min_fee = defaultConfig.min_fee;
    operatorConfig.value.max_fee = defaultConfig.max_fee;
  }
}

function addDefaultTier() {
  const lastTier = defaultConfig.fee_tiers[defaultConfig.fee_tiers.length - 1];
  defaultConfig.fee_tiers.push({
    min: (lastTier.max || 0) + 1,
    max: null,
    fee: lastTier.fee,
  });
}

function removeDefaultTier(index: number) {
  if (defaultConfig.fee_tiers.length > 1) {
    defaultConfig.fee_tiers.splice(index, 1);
  }
}

function getSelectedOperatorName(): string {
  const operator = operators.value.find(t => t.id === selectedOperator.value);
  return operator?.name || '';
}

onMounted(() => {
  fetchData();
});
</script>
