<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <q-btn flat icon="mdi-arrow-left" label="Back" :to="{ name: 'operator-ports' }" class="q-mb-sm" />
        <h1 class="text-h4 q-mb-none">{{ isEditMode ? 'Edit Port' : 'Add Port' }}</h1>
      </div>
    </div>

    <q-form @submit="onSubmit" class="q-gutter-y-md">
      <q-card>
        <q-card-section>
          <div class="text-h6 q-mb-md">Basic Information</div>
          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.name"
                label="Port Name *"
                outlined
                :rules="[(val) => !!val || 'Name is required']"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.code"
                label="Port Code *"
                outlined
                :rules="[(val) => !!val || 'Code is required']"
                hint="Short unique identifier (e.g., MNL)"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.city"
                label="City *"
                outlined
                :rules="[(val) => !!val || 'City is required']"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.province"
                label="Province/State"
                outlined
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.country"
                label="Country"
                outlined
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
            <div class="col-12">
              <q-input
                v-model="form.address"
                label="Full Address"
                outlined
                type="textarea"
                rows="2"
              />
            </div>
          </div>
        </q-card-section>
      </q-card>

      <q-card>
        <q-card-section>
          <div class="text-h6 q-mb-md">Location Coordinates (Optional)</div>
          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
              <q-input
                v-model.number="form.latitude"
                label="Latitude"
                outlined
                type="number"
                step="0.000001"
                hint="e.g., 14.5995"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model.number="form.longitude"
                label="Longitude"
                outlined
                type="number"
                step="0.000001"
                hint="e.g., 120.9842"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.timezone"
                label="Timezone"
                outlined
                hint="e.g., Asia/Manila"
              />
            </div>
          </div>
        </q-card-section>
      </q-card>

      <q-card>
        <q-card-section>
          <div class="text-h6 q-mb-md">Facilities</div>
          <q-select
            v-model="form.facilities"
            :options="facilityOptions"
            label="Available Facilities"
            outlined
            multiple
            use-chips
            emit-value
            map-options
          />
        </q-card-section>
      </q-card>

      <div class="row justify-end q-gutter-sm">
        <q-btn flat label="Cancel" :to="{ name: 'operator-ports' }" />
        <q-btn type="submit" color="primary" :label="isEditMode ? 'Update Port' : 'Create Port'" :loading="saving" />
      </div>
    </q-form>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';

const route = useRoute();
const router = useRouter();
const notify = useNotificationStore();

const saving = ref(false);
const loading = ref(false);

const form = ref({
  name: '',
  code: '',
  city: '',
  province: '',
  country: 'Philippines',
  address: '',
  latitude: null as number | null,
  longitude: null as number | null,
  timezone: 'Asia/Manila',
  facilities: [] as string[],
  status: 'active',
});

const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
];

const facilityOptions = [
  { label: 'Waiting Area', value: 'waiting_area' },
  { label: 'Restrooms', value: 'restrooms' },
  { label: 'Parking', value: 'parking' },
  { label: 'Food Court', value: 'food_court' },
  { label: 'ATM', value: 'atm' },
  { label: 'Ticketing Office', value: 'ticketing' },
  { label: 'Luggage Storage', value: 'luggage_storage' },
  { label: 'WiFi', value: 'wifi' },
  { label: 'Wheelchair Access', value: 'wheelchair' },
  { label: 'Security', value: 'security' },
];

const isEditMode = computed(() => !!route.params.id);
const portId = computed(() => Number(route.params.id));

async function loadPort() {
  if (!isEditMode.value) return;

  loading.value = true;
  try {
    const port = await operatorService.getPort(portId.value);
    form.value = {
      name: port.name,
      code: port.code,
      city: port.city || '',
      province: port.province || '',
      country: port.country || 'Philippines',
      address: port.address || '',
      latitude: port.latitude,
      longitude: port.longitude,
      timezone: port.timezone || 'Asia/Manila',
      facilities: port.facilities || [],
      status: port.status,
    };
  } catch (error) {
    notify.apiError(error);
    router.push({ name: 'operator-ports' });
  } finally {
    loading.value = false;
  }
}

async function onSubmit() {
  saving.value = true;
  try {
    if (isEditMode.value) {
      await operatorService.updatePort(portId.value, form.value);
      notify.success('Port updated successfully');
    } else {
      await operatorService.createPort(form.value);
      notify.success('Port created successfully');
    }
    router.push({ name: 'operator-ports' });
  } catch (error) {
    notify.apiError(error);
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  loadPort();
});
</script>
