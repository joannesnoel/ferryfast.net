<template>
  <q-page class="q-pa-md">
    <div class="row justify-center">
      <div class="col-12 col-md-10 col-lg-8">
        <!-- Page Header -->
        <div class="q-mb-lg">
          <h1 class="text-h4 q-mb-sm">Search Ferries</h1>
          <p class="text-grey-7">Find available ferry schedules for your trip</p>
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
                    :rules="[required('Please select origin port')]"
                  >
                    <template #prepend>
                      <q-icon name="mdi-map-marker" color="primary" />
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
                    :rules="[required('Please select destination port')]"
                  >
                    <template #prepend>
                      <q-icon name="mdi-map-marker-check" color="secondary" />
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
                  <q-input v-model="form.date" label="Departure Date" outlined readonly>
                    <template #prepend>
                      <q-icon name="mdi-calendar" color="primary" />
                    </template>
                    <template #append>
                      <q-icon name="mdi-calendar" class="cursor-pointer">
                        <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                          <q-date v-model="form.date" mask="YYYY-MM-DD" :options="dateOptions" today-btn>
                            <div class="row items-center justify-end">
                              <q-btn v-close-popup label="Close" color="primary" flat />
                            </div>
                          </q-date>
                        </q-popup-proxy>
                      </q-icon>
                    </template>
                  </q-input>
                </div>

                <!-- Passengers -->
                <div class="col-12 col-sm-6">
                  <q-input :model-value="passengerLabel" label="Passengers" outlined readonly class="cursor-pointer">
                    <template #prepend>
                      <q-icon name="mdi-account-group" color="primary" />
                    </template>
                    <q-popup-proxy cover>
                      <q-card class="q-pa-md" style="min-width: 280px">
                        <div class="text-subtitle1 q-mb-md">Select Passengers</div>

                        <!-- Adults -->
                        <div class="row items-center q-mb-md">
                          <div class="col">
                            <div class="text-body1">Adults</div>
                            <div class="text-caption text-grey">12 years and above</div>
                          </div>
                          <div class="col-auto">
                            <q-btn flat round dense icon="mdi-minus" @click="updatePassengers('adults', -1)" :disable="form.adults <= 1" />
                            <span class="q-mx-md text-body1">{{ form.adults }}</span>
                            <q-btn flat round dense icon="mdi-plus" @click="updatePassengers('adults', 1)" :disable="totalPassengers >= 10" />
                          </div>
                        </div>

                        <!-- Children -->
                        <div class="row items-center q-mb-md">
                          <div class="col">
                            <div class="text-body1">Children</div>
                            <div class="text-caption text-grey">2 - 11 years old</div>
                          </div>
                          <div class="col-auto">
                            <q-btn flat round dense icon="mdi-minus" @click="updatePassengers('children', -1)" :disable="form.children <= 0" />
                            <span class="q-mx-md text-body1">{{ form.children }}</span>
                            <q-btn flat round dense icon="mdi-plus" @click="updatePassengers('children', 1)" :disable="totalPassengers >= 10" />
                          </div>
                        </div>

                        <!-- Infants -->
                        <div class="row items-center">
                          <div class="col">
                            <div class="text-body1">Infants</div>
                            <div class="text-caption text-grey">Under 2 years old</div>
                          </div>
                          <div class="col-auto">
                            <q-btn flat round dense icon="mdi-minus" @click="updatePassengers('infants', -1)" :disable="form.infants <= 0" />
                            <span class="q-mx-md text-body1">{{ form.infants }}</span>
                            <q-btn flat round dense icon="mdi-plus" @click="updatePassengers('infants', 1)" :disable="form.infants >= form.adults" />
                          </div>
                        </div>

                        <q-separator class="q-my-md" />
                        <div class="text-caption text-grey">
                          <q-icon name="mdi-information" class="q-mr-xs" />
                          Maximum 10 passengers per booking.
                        </div>
                      </q-card>
                    </q-popup-proxy>
                  </q-input>
                </div>
              </div>

              <!-- Search Button -->
              <div class="row justify-center q-mt-lg">
                <q-btn type="submit" color="primary" size="lg" label="Search Ferries" icon="mdi-magnify" :loading="searching" class="q-px-xl" />
              </div>
            </q-form>
          </q-card-section>
        </q-card>
      </div>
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
  import type { Port } from '@/types';

  const router = useRouter();
  const route = useRoute();
  const notify = useNotificationStore();
  const { formatPassengerCount } = useFormatters();
  const { required } = useValidation();

  const loadingPorts = ref(false);
  const searching = ref(false);
  const ports = ref<Port[]>([]);

  const form = ref({
    origin_port_id: null as number | null,
    destination_port_id: null as number | null,
    date: format(addDays(new Date(), 1), 'yyyy-MM-dd'),
    adults: 1,
    children: 0,
    infants: 0,
  });

  const portOptions = computed(() =>
    ports.value.map((p) => ({ label: p.name, value: p.id, city: p.city }))
  );

  const destinationOptions = computed(() =>
    ports.value
      .filter((p) => p.id !== form.value.origin_port_id)
      .map((p) => ({ label: p.name, value: p.id, city: p.city }))
  );

  const totalPassengers = computed(() => form.value.adults + form.value.children + form.value.infants);
  const passengerLabel = computed(() => formatPassengerCount(form.value.adults, form.value.children, form.value.infants));

  function dateOptions(date: string) {
    return date >= format(new Date(), 'yyyy/MM/dd');
  }

  function updatePassengers(type: 'adults' | 'children' | 'infants', delta: number) {
    const newValue = form.value[type] + delta;
    if (type === 'adults' && newValue < 1) return;
    if (newValue < 0) return;
    if (totalPassengers.value + delta > 10) return;
    if (type === 'infants' && newValue > form.value.adults) return;
    form.value[type] = newValue;
  }

  async function handleSearch() {
    if (!form.value.origin_port_id || !form.value.destination_port_id) {
      notify.warning('Please select origin and destination ports');
      return;
    }
    router.push({
      name: 'schedules',
      query: {
        origin: form.value.origin_port_id.toString(),
        destination: form.value.destination_port_id.toString(),
        date: form.value.date,
        adults: form.value.adults.toString(),
        children: form.value.children.toString(),
        infants: form.value.infants.toString(),
      },
    });
  }

  function initFromQuery() {
    const q = route.query;
    if (q.origin) form.value.origin_port_id = parseInt(q.origin as string);
    if (q.destination) form.value.destination_port_id = parseInt(q.destination as string);
    if (q.date) form.value.date = q.date as string;
    if (q.adults) form.value.adults = parseInt(q.adults as string);
    if (q.children) form.value.children = parseInt(q.children as string);
    if (q.infants) form.value.infants = parseInt(q.infants as string);
  }

  onMounted(async () => {
    loadingPorts.value = true;
    try {
      ports.value = await passengerService.getPorts();
    } catch (error) {
      notify.apiError(error);
    } finally {
      loadingPorts.value = false;
    }
    initFromQuery();
  });
</script>
