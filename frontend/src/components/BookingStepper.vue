<template>
  <q-stepper
    :model-value="current"
    flat
    color="primary"
    active-color="primary"
    done-color="positive"
    class="booking-stepper bg-transparent q-mb-md"
    :contracted="$q.screen.lt.md"
    header-nav
    @update:model-value="onStepClick"
  >
    <q-step
      v-for="step in steps"
      :key="step.index"
      :name="step.index"
      :title="step.title"
      :icon="step.icon"
      :done="step.index < current"
      :header-nav="step.index < current"
    />
  </q-stepper>
</template>

<script setup lang="ts">
import { useQuasar } from 'quasar';
import { useRoute, useRouter } from 'vue-router';

/**
 * Progress header for the booking flow. Completed steps are clickable and
 * navigate back to that step, keeping the current search query intact.
 */
const props = defineProps<{ current: number }>();

const $q = useQuasar();
const router = useRouter();
const route = useRoute();

const steps = [
  { index: 1, title: 'Schedule', icon: 'mdi-calendar-clock', name: 'schedules' },
  { index: 2, title: 'Accommodation', icon: 'mdi-seat', name: 'booking-accommodation' },
  { index: 3, title: 'Passengers', icon: 'mdi-account-group', name: 'booking-passengers' },
  { index: 4, title: 'Review', icon: 'mdi-clipboard-check', name: 'booking-review' },
  { index: 5, title: 'Payment', icon: 'mdi-credit-card', name: 'booking-payment' },
];

function onStepClick(index: number | string) {
  const target = steps.find((s) => s.index === Number(index));
  if (!target || target.index >= props.current) return;
  router.push({ name: target.name, query: route.query });
}
</script>

<style lang="scss" scoped>
.booking-stepper :deep(.q-stepper__header) {
  padding: 0;
}
.booking-stepper :deep(.q-stepper__tab) {
  padding: 8px 4px;
  min-height: 56px;
}
</style>
