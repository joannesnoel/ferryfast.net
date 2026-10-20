<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <q-btn flat icon="mdi-arrow-left" label="Back" :to="{ name: 'operator-routes' }" class="q-mb-sm" />
        <h1 class="text-h4 q-mb-none">{{ isEditMode ? 'Edit Route' : 'Add Route' }}</h1>
      </div>
    </div>

    <q-form @submit="onSubmit" class="q-gutter-y-md">
      <q-card>
        <q-card-section>
          <div class="text-h6 q-mb-md">Route Information</div>
          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
              <q-select
                v-model="form.origin_port_id"
                :options="ports"
                label="Origin Port *"
                outlined
                emit-value
                map-options
                option-value="id"
                option-label="name"
                :rules="[(val) => !!val || 'Origin port is required']"
              >
                <template #option="scope">
                  <q-item v-bind="scope.itemProps">
                    <q-item-section>
                      <q-item-label>{{ scope.opt.name }}</q-item-label>
                      <q-item-label caption>{{ scope.opt.code }} - {{ scope.opt.city }}</q-item-label>
                    </q-item-section>
                  </q-item>
                </template>
              </q-select>
            </div>
            <div class="col-12 col-sm-6">
              <q-select
                v-model="form.destination_port_id"
                :options="availableDestinations"
                label="Destination Port *"
                outlined
                emit-value
                map-options
                option-value="id"
                option-label="name"
                :rules="[(val) => !!val || 'Destination port is required']"
              >
                <template #option="scope">
                  <q-item v-bind="scope.itemProps">
                    <q-item-section>
                      <q-item-label>{{ scope.opt.name }}</q-item-label>
                      <q-item-label caption>{{ scope.opt.code }} - {{ scope.opt.city }}</q-item-label>
                    </q-item-section>
                  </q-item>
                </template>
              </q-select>
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.name"
                label="Route Name"
                outlined
                hint="Optional. Auto-generated if left empty."
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.code"
                label="Route Code"
                outlined
                hint="e.g., MNL-CEB"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model.number="form.distance_km"
                label="Distance (km)"
                outlined
                type="number"
                min="0"
                step="0.1"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model.number="form.base_duration_minutes"
                label="Base Duration (minutes)"
                outlined
                type="number"
                min="1"
                hint="Estimated travel time"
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

      <div class="row justify-end q-gutter-sm">
        <q-btn flat label="Cancel" :to="{ name: 'operator-routes' }" />
        <q-btn type="submit" color="primary" :label="isEditMode ? 'Update Route' : 'Create Route'" :loading="saving" />
      </div>
    </q-form>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import type { Port } from '@/types';

const route = useRoute();
const router = useRouter();
const notify = useNotificationStore();

const saving = ref(false);
const loading = ref(false);
const ports = ref<Port[]>([]);

const form = ref({
  origin_port_id: null as number | null,
  destination_port_id: null as number | null,
  name: '',
  code: '',
  distance_km: null as number | null,
  base_duration_minutes: null as number | null,
  description: '',
  status: 'active',
});

const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
];

const isEditMode = computed(() => !!route.params.id);
const routeId = computed(() => Number(route.params.id));

const availableDestinations = computed(() => {
  if (!form.value.origin_port_id) return ports.value;
  return ports.value.filter((p) => p.id !== form.value.origin_port_id);
});

async function loadPorts() {
  try {
    ports.value = await operatorService.getPorts();
  } catch (error) {
    notify.apiError(error);
  }
}

async function loadRoute() {
  if (!isEditMode.value) return;

  loading.value = true;
  try {
    const routeData = await operatorService.getRoute(routeId.value);
    form.value = {
      origin_port_id: routeData.origin_port_id,
      destination_port_id: routeData.destination_port_id,
      name: routeData.name || '',
      code: routeData.code || '',
      distance_km: routeData.distance_km,
      base_duration_minutes: routeData.base_duration_minutes,
      description: '',
      status: routeData.status,
    };
  } catch (error) {
    notify.apiError(error);
    router.push({ name: 'operator-routes' });
  } finally {
    loading.value = false;
  }
}

async function onSubmit() {
  saving.value = true;
  try {
    if (isEditMode.value) {
      await operatorService.updateRoute(routeId.value, form.value);
      notify.success('Route updated successfully');
    } else {
      await operatorService.createRoute(form.value);
      notify.success('Route created successfully');
    }
    router.push({ name: 'operator-routes' });
  } catch (error) {
    notify.apiError(error);
  } finally {
    saving.value = false;
  }
}

onMounted(async () => {
  await loadPorts();
  await loadRoute();
});
</script>
