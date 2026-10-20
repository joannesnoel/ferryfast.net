<template>
  <q-input :model-value="label" :label="fieldLabel" outlined :dense="dense" readonly class="cursor-pointer">
    <template #prepend>
      <q-icon name="mdi-account-group-outline" color="primary" />
    </template>
    <template #append>
      <q-icon name="mdi-menu-down" />
    </template>
    <q-popup-proxy cover>
      <q-card class="q-pa-md" style="width: 300px; max-width: 90vw">
        <div class="text-subtitle1 q-mb-md">Passengers</div>

        <div v-for="row in rows" :key="row.key" class="row items-center q-mb-md no-wrap">
          <div class="col">
            <div class="text-body1">{{ row.title }}</div>
            <div class="text-caption text-grey">{{ row.hint }}</div>
          </div>
          <div class="col-auto row items-center no-wrap">
            <q-btn
              round
              unelevated
              size="sm"
              icon="mdi-minus"
              color="grey-3"
              text-color="primary"
              :disable="!canDecrement(row.key)"
              :aria-label="`Fewer ${row.title}`"
              @click="update(row.key, -1)"
            />
            <span class="q-mx-md text-body1" style="min-width: 20px; text-align: center">{{ modelValue[row.key] }}</span>
            <q-btn
              round
              unelevated
              size="sm"
              icon="mdi-plus"
              color="primary"
              :disable="!canIncrement(row.key)"
              :aria-label="`More ${row.title}`"
              @click="update(row.key, 1)"
            />
          </div>
        </div>

        <q-separator class="q-mb-sm" />
        <div class="text-caption text-grey">
          <q-icon name="mdi-information-outline" class="q-mr-xs" />
          Up to {{ max }} passengers per booking. Each infant must travel with an adult.
        </div>
        <div class="row justify-end q-mt-sm">
          <q-btn v-close-popup flat dense color="primary" label="Done" />
        </div>
      </q-card>
    </q-popup-proxy>
  </q-input>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useFormatters } from '@/composables/useFormatters';

export interface PassengerCounts {
  adults: number;
  children: number;
  infants: number;
}

type CountKey = keyof PassengerCounts;

const props = withDefaults(
  defineProps<{
    modelValue: PassengerCounts;
    max?: number;
    dense?: boolean;
    fieldLabel?: string;
  }>(),
  { max: 10, dense: false, fieldLabel: 'Passengers' }
);

const emit = defineEmits<{ (e: 'update:modelValue', value: PassengerCounts): void }>();

const { formatPassengerCount } = useFormatters();

const rows: { key: CountKey; title: string; hint: string }[] = [
  { key: 'adults', title: 'Adults', hint: '12 years and above' },
  { key: 'children', title: 'Children', hint: '2 to 11 years old' },
  { key: 'infants', title: 'Infants', hint: 'Under 2, on an adult\'s lap' },
];

const total = computed(() => props.modelValue.adults + props.modelValue.children + props.modelValue.infants);
const label = computed(() =>
  formatPassengerCount(props.modelValue.adults, props.modelValue.children, props.modelValue.infants)
);

function canDecrement(key: CountKey): boolean {
  const min = key === 'adults' ? 1 : 0;
  if (props.modelValue[key] <= min) return false;
  // Removing an adult must not leave infants without a lap
  if (key === 'adults' && props.modelValue.infants >= props.modelValue.adults) return false;
  return true;
}

function canIncrement(key: CountKey): boolean {
  if (total.value >= props.max) return false;
  if (key === 'infants' && props.modelValue.infants >= props.modelValue.adults) return false;
  return true;
}

function update(key: CountKey, delta: number) {
  if (delta > 0 ? !canIncrement(key) : !canDecrement(key)) return;
  emit('update:modelValue', { ...props.modelValue, [key]: props.modelValue[key] + delta });
}
</script>
