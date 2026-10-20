<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <q-btn flat icon="mdi-arrow-left" label="Back" :to="{ name: 'operator-schedules' }" class="q-mb-sm" />
        <h1 class="text-h4 q-mb-none">{{ isEditMode ? 'Edit Schedule' : 'Add Schedule' }}</h1>
      </div>
    </div>

    <q-form @submit="onSubmit" class="q-gutter-y-md">
      <q-card>
        <q-card-section>
          <div class="text-h6 q-mb-md">Schedule Information</div>
          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
              <q-select
                v-model="form.route_id"
                :options="routes"
                label="Route *"
                outlined
                emit-value
                map-options
                option-value="id"
                :option-label="(r) => r.origin_port?.name + ' → ' + r.destination_port?.name"
                :rules="[(val) => !!val || 'Route is required']"
              >
                <template #option="scope">
                  <q-item v-bind="scope.itemProps">
                    <q-item-section>
                      <q-item-label>{{ scope.opt.origin_port?.name }} → {{ scope.opt.destination_port?.name }}</q-item-label>
                      <q-item-label caption>{{ scope.opt.code }} - {{ formatDuration(scope.opt.base_duration_minutes) }}</q-item-label>
                    </q-item-section>
                  </q-item>
                </template>
              </q-select>
            </div>
            <div class="col-12 col-sm-6">
              <q-select
                v-model="form.vessel_id"
                :options="vessels"
                label="Vessel *"
                outlined
                emit-value
                map-options
                option-value="id"
                option-label="name"
                :rules="[(val) => !!val || 'Vessel is required']"
              >
                <template #option="scope">
                  <q-item v-bind="scope.itemProps">
                    <q-item-section>
                      <q-item-label>{{ scope.opt.name }}</q-item-label>
                      <q-item-label caption>{{ scope.opt.code }} - Capacity: {{ scope.opt.total_capacity }}</q-item-label>
                    </q-item-section>
                  </q-item>
                </template>
              </q-select>
            </div>
            <div class="col-12 col-sm-4">
              <q-input
                v-model="form.departure_date"
                label="Departure Date *"
                outlined
                type="date"
                :rules="[(val) => !!val || 'Date is required']"
              />
            </div>
            <div class="col-12 col-sm-4">
              <q-input
                v-model="form.departure_time"
                label="Departure Time *"
                outlined
                type="time"
                :rules="[(val) => !!val || 'Departure time is required']"
              />
            </div>
            <div class="col-12 col-sm-4">
              <q-input
                v-model="form.arrival_time"
                label="Arrival Time *"
                outlined
                type="time"
                :rules="[(val) => !!val || 'Arrival time is required']"
                hint="Arrival earlier than departure means next-day arrival"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-select
                v-model="form.status"
                :options="statusOptions"
                label="Status *"
                outlined
                emit-value
                map-options
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.booking_open_until"
                label="Booking Open Until"
                outlined
                type="datetime-local"
                hint="Leave empty to allow booking until 1 hour before departure"
                clearable
              />
            </div>
            <div class="col-12">
              <q-input
                v-model="form.notes"
                label="Notes"
                outlined
                type="textarea"
                rows="2"
              />
            </div>
          </div>
        </q-card-section>
      </q-card>

      <!-- Pricing Section (Edit mode only) -->
      <q-card v-if="isEditMode && accommodations.length > 0">
        <q-card-section>
          <div class="text-h6 q-mb-xs">Accommodation Pricing</div>
          <p class="text-caption text-grey-7 q-mb-md">Fares per passenger type. Child fares default to half the adult fare and infants ride free.</p>
          <q-table
            :rows="accommodations"
            :columns="pricingColumns"
            row-key="id"
            flat
            hide-pagination
            :pagination="{ rowsPerPage: 0 }"
          >
            <template #body-cell-adult_price="props">
              <q-td :props="props">
                <q-input v-model.number="props.row.adult_price" dense outlined type="number" min="0" step="0.01" prefix="₱" style="width: 130px" />
              </q-td>
            </template>
            <template #body-cell-child_price="props">
              <q-td :props="props">
                <q-input v-model.number="props.row.child_price" dense outlined type="number" min="0" step="0.01" prefix="₱" style="width: 130px" />
              </q-td>
            </template>
            <template #body-cell-infant_price="props">
              <q-td :props="props">
                <q-input v-model.number="props.row.infant_price" dense outlined type="number" min="0" step="0.01" prefix="₱" style="width: 130px" />
              </q-td>
            </template>
          </q-table>
        </q-card-section>
      </q-card>

      <div class="row justify-end q-gutter-sm">
        <q-btn flat label="Cancel" :to="{ name: 'operator-schedules' }" />
        <q-btn type="submit" color="primary" :label="isEditMode ? 'Update Schedule' : 'Create Schedule'" :loading="saving" />
      </div>
    </q-form>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import { toAmount } from '@/composables/useFormatters';
import type { Route, Vessel, ScheduleAccommodation } from '@/types';

const route = useRoute();
const router = useRouter();
const notify = useNotificationStore();

const saving = ref(false);
const loading = ref(false);
const routes = ref<Route[]>([]);
const vessels = ref<Vessel[]>([]);
const accommodations = ref<ScheduleAccommodation[]>([]);

const form = ref({
  route_id: null as number | null,
  vessel_id: null as number | null,
  departure_date: '',
  departure_time: '',
  arrival_time: '',
  status: 'scheduled',
  booking_open_until: '',
  notes: '',
});

const statusOptions = [
  { label: 'Scheduled', value: 'scheduled' },
  { label: 'Boarding', value: 'boarding' },
  { label: 'Departed', value: 'departed' },
  { label: 'Arrived', value: 'arrived' },
  { label: 'Cancelled', value: 'cancelled' },
  { label: 'Delayed', value: 'delayed' },
];

const pricingColumns = [
  { name: 'class', label: 'Class', field: (row: ScheduleAccommodation) => row.vessel_accommodation?.accommodation_class?.name || row.accommodation_class?.name, align: 'left' as const },
  { name: 'capacity', label: 'Capacity', field: (row: ScheduleAccommodation) => row.total_slots || row.total_capacity, align: 'center' as const },
  { name: 'available', label: 'Available', field: 'available_slots', align: 'center' as const },
  { name: 'adult_price', label: 'Adult', field: 'adult_price', align: 'right' as const },
  { name: 'child_price', label: 'Child', field: 'child_price', align: 'right' as const },
  { name: 'infant_price', label: 'Infant', field: 'infant_price', align: 'right' as const },
];

const isEditMode = computed(() => !!route.params.id);
const scheduleId = computed(() => Number(route.params.id));

function formatDuration(minutes: number | null): string {
  if (!minutes) return 'N/A';
  const hours = Math.floor(minutes / 60);
  const mins = minutes % 60;
  if (hours > 0 && mins > 0) return `${hours}h ${mins}m`;
  if (hours > 0) return `${hours}h`;
  return `${mins}m`;
}

async function loadRoutes() {
  try {
    routes.value = await operatorService.getRoutes();
  } catch (error) {
    notify.apiError(error);
  }
}

async function loadVessels() {
  try {
    vessels.value = await operatorService.getVessels();
  } catch (error) {
    notify.apiError(error);
  }
}

async function loadSchedule() {
  if (!isEditMode.value) return;

  loading.value = true;
  try {
    const schedule = await operatorService.getSchedule(scheduleId.value);
    form.value = {
      route_id: schedule.route_id,
      vessel_id: schedule.vessel_id,
      departure_date: schedule.departure_date,
      departure_time: schedule.departure_time,
      arrival_time: schedule.arrival_time,
      status: schedule.status,
      booking_open_until: schedule.booking_open_until || '',
      notes: schedule.notes || '',
    };
    // Prices arrive as decimal strings; the inputs need numbers
    accommodations.value = (schedule.accommodations || []).map((a) => ({
      ...a,
      adult_price: toAmount(a.adult_price ?? a.price),
      child_price: toAmount(a.child_price),
      infant_price: toAmount(a.infant_price),
    }));
  } catch (error) {
    notify.apiError(error);
    router.push({ name: 'operator-schedules' });
  } finally {
    loading.value = false;
  }
}

async function onSubmit() {
  saving.value = true;
  try {
    if (isEditMode.value) {
      await operatorService.updateSchedule(scheduleId.value, form.value);
      
      // Update pricing if accommodations exist
      if (accommodations.value.length > 0) {
        await operatorService.updateSchedulePricing(
          scheduleId.value,
          accommodations.value.map((a) => ({
            id: a.id,
            adult_price: toAmount(a.adult_price),
            child_price: toAmount(a.child_price),
            infant_price: toAmount(a.infant_price),
          }))
        );
      }
      
      notify.success('Schedule updated successfully');
    } else {
      await operatorService.createSchedule(form.value);
      notify.success('Schedule created. Fares were copied from the vessel defaults; edit the schedule to adjust them.');
    }
    router.push({ name: 'operator-schedules' });
  } catch (error) {
    notify.apiError(error);
  } finally {
    saving.value = false;
  }
}

onMounted(async () => {
  await Promise.all([loadRoutes(), loadVessels()]);
  await loadSchedule();
});
</script>
