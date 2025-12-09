<template>
  <q-page class="q-pa-md">
    <!-- Hero Section -->
    <div class="row justify-center q-mb-xl">
      <div class="col-12 col-md-8 text-center q-py-xl">
        <h1 class="text-h3 text-weight-bold q-mb-md">Book Your Ferry Trip</h1>
        <p class="text-subtitle1 text-grey-7">
          Fast, easy, and secure ferry ticket booking. Find the best schedules and prices.
        </p>
      </div>
    </div>

    <!-- Search Form -->
    <div class="row justify-center q-mb-xl">
      <div class="col-12 col-md-10 col-lg-8">
        <q-card class="shadow-2">
          <q-card-section>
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
                  dense
                >
                  <template #prepend>
                    <q-icon name="mdi-map-marker" />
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
                  dense
                >
                  <template #prepend>
                    <q-icon name="mdi-map-marker-check" />
                  </template>
                </q-select>
              </div>

              <!-- Date -->
              <div class="col-12 col-sm-6 col-md-3">
                <q-input v-model="searchForm.date" label="Date" outlined dense>
                  <template #prepend>
                    <q-icon name="mdi-calendar" />
                  </template>
                  <template #append>
                    <q-icon name="mdi-calendar" class="cursor-pointer">
                      <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                        <q-date v-model="searchForm.date" mask="YYYY-MM-DD" :options="dateOptions">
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
              <div class="col-12 col-sm-6 col-md-3">
                <q-input :model-value="passengerLabel" label="Passengers" outlined dense readonly>
                  <template #prepend>
                    <q-icon name="mdi-account-group" />
                  </template>
                  <q-popup-proxy cover>
                    <q-card class="q-pa-md" style="min-width: 250px">
                      <div class="row items-center q-mb-sm">
                        <div class="col">Adults (12+)</div>
                        <div class="col-auto">
                          <q-btn flat round dense icon="mdi-minus" @click="decrement('adults')" :disable="searchForm.adults <= 1" />
                          <span class="q-mx-sm">{{ searchForm.adults }}</span>
                          <q-btn flat round dense icon="mdi-plus" @click="increment('adults')" />
                        </div>
                      </div>
                      <div class="row items-center q-mb-sm">
                        <div class="col">Children (2-11)</div>
                        <div class="col-auto">
                          <q-btn flat round dense icon="mdi-minus" @click="decrement('children')" :disable="searchForm.children <= 0" />
                          <span class="q-mx-sm">{{ searchForm.children }}</span>
                          <q-btn flat round dense icon="mdi-plus" @click="increment('children')" />
                        </div>
                      </div>
                      <div class="row items-center">
                        <div class="col">Infants (0-1)</div>
                        <div class="col-auto">
                          <q-btn flat round dense icon="mdi-minus" @click="decrement('infants')" :disable="searchForm.infants <= 0" />
                          <span class="q-mx-sm">{{ searchForm.infants }}</span>
                          <q-btn flat round dense icon="mdi-plus" @click="increment('infants')" />
                        </div>
                      </div>
                    </q-card>
                  </q-popup-proxy>
                </q-input>
              </div>
            </div>
          </q-card-section>

          <q-card-actions align="center" class="q-pb-md">
            <q-btn
              color="primary"
              size="lg"
              label="Search Ferries"
              icon="mdi-magnify"
              :loading="loading"
              @click="handleSearch"
            />
          </q-card-actions>
        </q-card>
      </div>
    </div>

    <!-- Features -->
    <div class="row q-col-gutter-lg q-mb-xl">
      <div class="col-12 col-sm-4">
        <q-card flat class="text-center q-pa-md">
          <q-icon name="mdi-clock-fast" size="48px" color="primary" />
          <h3 class="text-h6 q-mt-md q-mb-sm">Fast Booking</h3>
          <p class="text-body2 text-grey-7">
            Book your tickets in minutes with our streamlined process
          </p>
        </q-card>
      </div>
      <div class="col-12 col-sm-4">
        <q-card flat class="text-center q-pa-md">
          <q-icon name="mdi-shield-check" size="48px" color="primary" />
          <h3 class="text-h6 q-mt-md q-mb-sm">Secure Payment</h3>
          <p class="text-body2 text-grey-7">Your payment information is always protected</p>
        </q-card>
      </div>
      <div class="col-12 col-sm-4">
        <q-card flat class="text-center q-pa-md">
          <q-icon name="mdi-qrcode" size="48px" color="primary" />
          <h3 class="text-h6 q-mt-md q-mb-sm">Digital Tickets</h3>
          <p class="text-body2 text-grey-7">Get your QR tickets instantly via email</p>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
  import { ref, computed, onMounted } from 'vue';
  import { useRouter } from 'vue-router';
  import { format, addDays } from 'date-fns';
  import { passengerService } from '@/services';
  import { useNotificationStore } from '@/stores/notification';
  import type { Port } from '@/types';

  const router = useRouter();
  const notify = useNotificationStore();

  const loading = ref(false);
  const ports = ref<Port[]>([]);

  const searchForm = ref({
    origin_port_id: null as number | null,
    destination_port_id: null as number | null,
    date: format(addDays(new Date(), 1), 'yyyy-MM-dd'),
    adults: 1,
    children: 0,
    infants: 0,
  });

  const portOptions = computed(() =>
    ports.value.map((p) => ({
      label: p.name,
      value: p.id,
    }))
  );

  const destinationOptions = computed(() =>
    ports.value
      .filter((p) => p.id !== searchForm.value.origin_port_id)
      .map((p) => ({
        label: p.name,
        value: p.id,
      }))
  );

  const passengerLabel = computed(() => {
    const parts = [];
    if (searchForm.value.adults) parts.push(`${searchForm.value.adults} Adult${searchForm.value.adults > 1 ? 's' : ''}`);
    if (searchForm.value.children) parts.push(`${searchForm.value.children} Child${searchForm.value.children > 1 ? 'ren' : ''}`);
    if (searchForm.value.infants) parts.push(`${searchForm.value.infants} Infant${searchForm.value.infants > 1 ? 's' : ''}`);
    return parts.join(', ') || '1 Adult';
  });

  function dateOptions(date: string) {
    return date >= format(new Date(), 'yyyy/MM/dd');
  }

  function increment(type: 'adults' | 'children' | 'infants') {
    if (searchForm.value[type] < 10) {
      searchForm.value[type]++;
    }
  }

  function decrement(type: 'adults' | 'children' | 'infants') {
    if (searchForm.value[type] > (type === 'adults' ? 1 : 0)) {
      searchForm.value[type]--;
    }
  }

  async function handleSearch() {
    if (!searchForm.value.origin_port_id || !searchForm.value.destination_port_id) {
      notify.warning('Please select origin and destination');
      return;
    }

    router.push({
      name: 'schedules',
      query: {
        origin: searchForm.value.origin_port_id,
        destination: searchForm.value.destination_port_id,
        date: searchForm.value.date,
        adults: searchForm.value.adults,
        children: searchForm.value.children,
        infants: searchForm.value.infants,
      },
    });
  }

  onMounted(async () => {
    try {
      ports.value = await passengerService.getPorts();
    } catch (error) {
      notify.apiError(error);
    }
  });
</script>
