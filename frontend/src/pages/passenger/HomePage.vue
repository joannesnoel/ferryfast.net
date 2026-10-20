<template>
  <q-page>
    <!-- Hero + search -->
    <section class="hero text-white">
      <div class="page-narrow q-px-md q-pt-xl q-pb-lg">
        <div class="text-center q-mb-lg">
          <h1 class="text-h3 text-weight-bold q-mb-sm">Book your ferry trip</h1>
          <p class="text-subtitle1 hero-subtitle q-mb-none">
            Compare sailings, pick your seats and get e-tickets in minutes.
          </p>
        </div>

        <q-card class="search-card shadow-6">
          <q-card-section>
            <q-form @submit.prevent="handleSearch">
              <div class="row q-col-gutter-md">
                <!-- Origin -->
                <div class="col-12 col-sm-6 col-md-3">
                  <q-select
                    v-model="searchForm.origin_port_id"
                    :options="portOptions"
                    label="From"
                    emit-value
                    map-options
                    outlined
                    :loading="loadingPorts"
                    :rules="[(val) => !!val || 'Choose a port']"
                    hide-bottom-space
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

                <!-- Destination -->
                <div class="col-12 col-sm-6 col-md-3">
                  <q-select
                    v-model="searchForm.destination_port_id"
                    :options="destinationOptions"
                    label="To"
                    emit-value
                    map-options
                    outlined
                    :loading="loadingPorts"
                    :rules="[(val) => !!val || 'Choose a port']"
                    hide-bottom-space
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

                <!-- Date -->
                <div class="col-12 col-sm-6 col-md-3">
                  <q-input :model-value="formatDate(searchForm.date, 'EEE, MMM d, yyyy')" label="Date" outlined readonly class="cursor-pointer">
                    <template #prepend>
                      <q-icon name="mdi-calendar-outline" color="primary" />
                    </template>
                    <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                      <q-date v-model="searchForm.date" mask="YYYY-MM-DD" :options="dateOptions" today-btn>
                        <div class="row items-center justify-end">
                          <q-btn v-close-popup label="Done" color="primary" flat />
                        </div>
                      </q-date>
                    </q-popup-proxy>
                  </q-input>
                </div>

                <!-- Passengers -->
                <div class="col-12 col-sm-6 col-md-3">
                  <PassengerCountPicker v-model="passengerCounts" />
                </div>
              </div>

              <div class="row justify-center q-mt-md">
                <q-btn
                  type="submit"
                  color="primary"
                  unelevated
                  size="lg"
                  label="Search ferries"
                  icon="mdi-magnify"
                  class="q-px-xl full-width-xs"
                />
              </div>
            </q-form>
          </q-card-section>
        </q-card>
      </div>
    </section>

    <!-- Features -->
    <section class="page-narrow q-pa-md q-py-xl">
      <div class="row q-col-gutter-lg">
        <div v-for="feature in features" :key="feature.title" class="col-12 col-sm-4">
          <q-card flat class="text-center q-pa-md feature-card full-height">
            <q-avatar size="64px" color="blue-1" text-color="primary" class="q-mb-md">
              <q-icon :name="feature.icon" size="32px" />
            </q-avatar>
            <h3 class="text-h6 q-my-sm">{{ feature.title }}</h3>
            <p class="text-body2 text-grey-7 q-mb-none">{{ feature.text }}</p>
          </q-card>
        </div>
      </div>

      <!-- Manage booking shortcut -->
      <q-card flat bordered class="q-mt-xl">
        <q-card-section class="row items-center q-col-gutter-md">
          <div class="col-12 col-md">
            <div class="text-subtitle1 text-weight-bold">Already booked?</div>
            <div class="text-body2 text-grey-7">Look up your booking with the reference from your confirmation email.</div>
          </div>
          <div class="col-12 col-md-5">
            <q-input
              v-model="lookupReference"
              outlined
              dense
              placeholder="e.g. FT-ABC12345"
              @keyup.enter="lookupBooking"
            >
              <template #prepend>
                <q-icon name="mdi-ticket-confirmation-outline" />
              </template>
              <template #append>
                <q-btn flat dense color="primary" label="Find" :disable="!lookupReference" @click="lookupBooking" />
              </template>
            </q-input>
          </div>
        </q-card-section>
      </q-card>
    </section>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { format, addDays } from 'date-fns';
import { passengerService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import PassengerCountPicker, { type PassengerCounts } from '@/components/PassengerCountPicker.vue';
import type { Port } from '@/types';

const router = useRouter();
const notify = useNotificationStore();
const { formatDate } = useFormatters();

const loadingPorts = ref(false);
const ports = ref<Port[]>([]);
const lookupReference = ref('');

const searchForm = ref({
  origin_port_id: null as number | null,
  destination_port_id: null as number | null,
  date: format(addDays(new Date(), 1), 'yyyy-MM-dd'),
});

const passengerCounts = ref<PassengerCounts>({ adults: 1, children: 0, infants: 0 });

const features = [
  { icon: 'mdi-clock-fast', title: 'Fast booking', text: 'Pick a sailing, choose seats and pay in a few taps.' },
  { icon: 'mdi-shield-check-outline', title: 'Secure payment', text: 'Cards, GCash, Maya and more through PayMongo.' },
  { icon: 'mdi-qrcode', title: 'Digital tickets', text: 'QR e-tickets by email. No printing required.' },
];

const portOptions = computed(() => ports.value.map((p) => ({ label: p.name, value: p.id, city: p.city })));

const destinationOptions = computed(() =>
  ports.value
    .filter((p) => p.id !== searchForm.value.origin_port_id)
    .map((p) => ({ label: p.name, value: p.id, city: p.city }))
);

function dateOptions(date: string) {
  return date >= format(new Date(), 'yyyy/MM/dd');
}

function handleSearch() {
  if (!searchForm.value.origin_port_id || !searchForm.value.destination_port_id) {
    notify.warning('Please choose where you are sailing from and to');
    return;
  }

  router.push({
    name: 'schedules',
    query: {
      origin: String(searchForm.value.origin_port_id),
      destination: String(searchForm.value.destination_port_id),
      date: searchForm.value.date,
      adults: String(passengerCounts.value.adults),
      children: String(passengerCounts.value.children),
      infants: String(passengerCounts.value.infants),
    },
  });
}

function lookupBooking() {
  const reference = lookupReference.value.trim().toUpperCase();
  if (!reference) return;
  router.push({ name: 'booking-details', params: { reference } });
}

onMounted(async () => {
  loadingPorts.value = true;
  try {
    ports.value = await passengerService.getPorts();
  } catch (error) {
    notify.apiError(error, 'We could not load the list of ports');
  } finally {
    loadingPorts.value = false;
  }
});
</script>

<style lang="scss" scoped>
.hero {
  background: linear-gradient(135deg, #0b63b3 0%, #0e9f8e 100%);
}

.hero-subtitle {
  opacity: 0.9;
}

.search-card {
  border-radius: 16px;
}

.feature-card {
  background: transparent;
}

@media (max-width: 599px) {
  .full-width-xs {
    width: 100%;
  }
}
</style>
