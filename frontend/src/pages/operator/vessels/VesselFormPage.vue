<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <q-btn flat icon="mdi-arrow-left" label="Back" :to="{ name: 'operator-vessels' }" class="q-mb-sm" />
        <h1 class="text-h4 q-mb-none">{{ isEditMode ? 'Edit Vessel' : 'Add Vessel' }}</h1>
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
                label="Vessel Name *"
                outlined
                :rules="[(val) => !!val || 'Name is required']"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.code"
                label="Vessel Code *"
                outlined
                :rules="[(val) => !!val || 'Code is required']"
                hint="Short unique identifier (e.g., MV-001)"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-select
                v-model="form.type"
                :options="vesselTypes"
                label="Vessel Type"
                outlined
                emit-value
                map-options
                clearable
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
                v-model="form.description"
                label="Description"
                outlined
                type="textarea"
                rows="3"
              />
            </div>
          </div>
        </q-card-section>
      </q-card>

      <q-card>
        <q-card-section>
          <div class="text-h6 q-mb-md">Amenities</div>
          <q-select
            v-model="form.amenities"
            :options="amenityOptions"
            label="Select Amenities"
            outlined
            multiple
            use-chips
            emit-value
            map-options
          />
        </q-card-section>
      </q-card>

      <div class="row justify-end q-gutter-sm">
        <q-btn flat label="Cancel" :to="{ name: 'operator-vessels' }" />
        <q-btn type="submit" color="primary" :label="isEditMode ? 'Update Vessel' : 'Create Vessel'" :loading="saving" />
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
  type: '',
  description: '',
  status: 'active',
  amenities: [] as string[],
});

const vesselTypes = [
  { label: 'RORO Ferry', value: 'roro' },
  { label: 'Fast Craft', value: 'fastcraft' },
  { label: 'Cargo Ferry', value: 'cargo' },
  { label: 'Passenger Ferry', value: 'passenger' },
  { label: 'Catamaran', value: 'catamaran' },
];

const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
  { label: 'Maintenance', value: 'maintenance' },
];

const amenityOptions = [
  { label: 'Air Conditioning', value: 'aircon' },
  { label: 'WiFi', value: 'wifi' },
  { label: 'Restaurant', value: 'restaurant' },
  { label: 'Cafeteria', value: 'cafeteria' },
  { label: 'Restrooms', value: 'restrooms' },
  { label: 'TV/Entertainment', value: 'entertainment' },
  { label: 'Reclining Seats', value: 'reclining_seats' },
  { label: 'Charging Outlets', value: 'charging' },
  { label: 'Luggage Storage', value: 'luggage' },
  { label: 'Life Jackets', value: 'life_jackets' },
];

const isEditMode = computed(() => !!route.params.id);
const vesselId = computed(() => Number(route.params.id));

async function loadVessel() {
  if (!isEditMode.value) return;

  loading.value = true;
  try {
    const vessel = await operatorService.getVessel(vesselId.value);
    form.value = {
      name: vessel.name,
      code: vessel.code,
      type: vessel.type || '',
      description: vessel.description || '',
      status: vessel.status,
      amenities: vessel.amenities || [],
    };
  } catch (error) {
    notify.apiError(error);
    router.push({ name: 'operator-vessels' });
  } finally {
    loading.value = false;
  }
}

async function onSubmit() {
  saving.value = true;
  try {
    if (isEditMode.value) {
      await operatorService.updateVessel(vesselId.value, form.value);
      notify.success('Vessel updated successfully');
    } else {
      await operatorService.createVessel(form.value);
      notify.success('Vessel created successfully');
    }
    router.push({ name: 'operator-vessels' });
  } catch (error) {
    notify.apiError(error);
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  loadVessel();
});
</script>
