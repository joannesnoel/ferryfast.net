<template>
  <q-page class="q-pa-md">
    <div class="page-narrow">
      <!-- Page Header -->
      <div class="q-mb-lg">
        <h1 class="text-h4 q-mb-sm">Search Ferries</h1>
        <p class="text-grey-7 q-mb-none">Find available ferry schedules for your trip</p>
      </div>

      <!-- Search Form -->
      <q-card class="q-mb-lg">
        <q-card-section>
          <q-form @submit.prevent="handleSearch">
            <div class="row q-col-gutter-md">
              <!-- Origin Port -->
              <div class="col-12 col-sm-6">
                <q-select
                  v-model="form.origin_port_id"
                  :options="portOptions"
                  label="From"
                  emit-value
                  map-options
                  outlined
                  :loading="loadingPorts"
                  :rules="[required('Please select an origin port')]"
                >
                  <template #prepend>
                    <q-icon name="mdi-map-marker-outline" color="primary" />
                  </template>
                  <template #option="{ itemProps, opt }">
                    <q-item v-bind="itemProps">
                      <q-item-section>
                        <q-item-label>{{ opt.label }}</q-item-label>
                        <q-item-label caption>{{ opt.city }}</q-item-label>
                      </q-item-section>
                    </q-item>
                  </template>
                </q-select>
              </div>

              <!-- Destination Port -->
              <div class="col-12 col-sm-6">
                <q-select
                  v-model="form.destination_port_id"
                  :options="destinationOptions"
                  label="To"
                  emit-value
                  map-options
                  outlined
                  :loading="loadingPorts"
                  :rules="[required('Please select a destination port')]"
                >
                  <template #prepend>
                    <q-icon name="mdi-map-marker-check-outline" color="secondary" />
                  </template>
                  <template #option="{ itemProps, opt }">
                    <q-item v-bind="itemProps">
                      <q-item-section>
                        <q-item-label>{{ opt.label }}</q-item-label>
                        <q-item-label caption>{{ opt.city }}</q-item-label>
                      </q-item-section>
                    </q-item>
                  </template>
                </q-select>
              </div>

              <!-- Departure Date -->
              <div class="col-12 col-sm-6">
                <q-input :model-value="formatDate(form.date, 'EEE, MMM d, yyyy')" label="Departure Date" outlined readonly class="cursor-pointer">
                  <template #prepend>
                    <q-icon name="mdi-calendar-outline" color="primary" />
                  </template>
                  <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                    <q-date v-model="form.date" mask="YYYY-MM-DD" :options="dateOptions" today-btn>
                      <div class="row items-center justify-end">
                        <q-btn v-close-popup label="Done" color="primary" flat />
                      </div>
                    </q-date>
                  </q-popup-proxy>
                </q-input>
              </div>

              <!-- Passengers -->
              <div class="col-12 col-sm-6">
                <PassengerCountPicker v-model="passengerCounts" />
              </div>
            </div>

            <!-- Search Button -->
            <div class="row justify-center q-mt-lg">
              <q-btn type="submit" color="primary" unelevated size="lg" label="Search ferries" icon="mdi-magnify" class="q-px-xl full-width-xs" />
            </div>
          </q-form>
        </q-card-section>
      </q-card>

      <!-- Popular routes -->
      <template v-if="routes.length">
        <div class="text-subtitle1 text-weight-medium q-mb-sm">Routes we sail</div>
        <div class="row q-col-gutter-sm">
          <div v-for="r in routes" :key="r.id" class="col-12 col-sm-6 col-md-4">
            <q-card flat bordered class="route-card cursor-pointer" @click="pickRoute(r)">
              <q-card-section class="row items-center no-wrap q-py-sm">
                <q-icon name="mdi-ferry" color="primary" class="q-mr-sm" />
                <div class="col ellipsis">
                  <div class="text-body2 text-weight-medium ellipsis">
                    {{ r.origin_port?.name }} <q-icon name="mdi-arrow-right" size="xs" /> {{ r.destination_port?.name }}
                  </div>
                  <div v-if="r.duration" class="text-caption text-grey">{{ r.duration }}</div>
                </div>
                <q-icon name="mdi-chevron-right" color="grey-5" />
              </q-card-section>
            </q-card>
          </div>
        </div>
      </template>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { format, addDays } from 'date-fns';
import { passengerService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import { useValidation } from '@/composables/useValidation';
import PassengerCountPicker, { type PassengerCounts } from '@/components/PassengerCountPicker.vue';
import type { Port, Route } from '@/types';

type RouteSummary = Route & { duration?: string | null };

const router = useRouter();
const route = useRoute();
const notify = useNotificationStore();
const { formatDate } = useFormatters();
const { required } = useValidation();

const loadingPorts = ref(false);
const ports = ref<Port[]>([]);
const routes = ref<RouteSummary[]>([]);

const form = ref({
  origin_port_id: null as number | null,
  destination_port_id: null as number | null,
  date: format(addDays(new Date(), 1), 'yyyy-MM-dd'),
});

const passengerCounts = ref<PassengerCounts>({ adults: 1, children: 0, infants: 0 });

const portOptions = computed(() => ports.value.map((p) => ({ label: p.name, value: p.id, city: p.city })));

const destinationOptions = computed(() =>
  ports.value
    .filter((p) => p.id !== form.value.origin_port_id)
    .map((p) => ({ label: p.name, value: p.id, city: p.city }))
);

function dateOptions(date: string) {
  return date >= format(new Date(), 'yyyy/MM/dd');
}

function pickRoute(r: RouteSummary) {
  form.value.origin_port_id = r.origin_port?.id ?? r.origin_port_id;
  form.value.destination_port_id = r.destination_port?.id ?? r.destination_port_id;
  handleSearch();
}

function handleSearch() {
  if (!form.value.origin_port_id || !form.value.destination_port_id) {
    notify.warning('Please choose where you are sailing from and to');
    return;
  }
  router.push({
    name: 'schedules',
    query: {
      origin: form.value.origin_port_id.toString(),
      destination: form.value.destination_port_id.toString(),
      date: form.value.date,
      adults: passengerCounts.value.adults.toString(),
      children: passengerCounts.value.children.toString(),
      infants: passengerCounts.value.infants.toString(),
    },
  });
}

function initFromQuery() {
  const q = route.query;
  if (q.origin) form.value.origin_port_id = parseInt(q.origin as string) || null;
  if (q.destination) form.value.destination_port_id = parseInt(q.destination as string) || null;
  if (q.date && (q.date as string) >= format(new Date(), 'yyyy-MM-dd')) form.value.date = q.date as string;
  passengerCounts.value = {
    adults: Math.max(1, parseInt(q.adults as string) || 1),
    children: Math.max(0, parseInt(q.children as string) || 0),
    infants: Math.max(0, parseInt(q.infants as string) || 0),
  };
}

onMounted(async () => {
  initFromQuery();
  loadingPorts.value = true;
  try {
    const [portList, routeList] = await Promise.all([
      passengerService.getPorts(),
      passengerService.getRoutes().catch(() => [] as RouteSummary[]),
    ]);
    ports.value = portList;
    routes.value = routeList as RouteSummary[];
  } catch (error) {
    notify.apiError(error, 'We could not load the list of ports');
  } finally {
    loadingPorts.value = false;
  }
});
</script>

<style lang="scss" scoped>
.route-card {
  transition: border-color 0.2s ease;

  @media (hover: hover) {
    &:hover {
      border-color: var(--q-primary);
    }
  }
}

@media (max-width: 599px) {
  .full-width-xs {
    width: 100%;
  }
}
</style>
