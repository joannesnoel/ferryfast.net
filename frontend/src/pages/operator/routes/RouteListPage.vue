<template>
  <q-page class="q-pa-md">
    <div class="page-header">
      <div class="col">
        <h1 class="text-h4 q-mb-none">Routes</h1>
        <p class="text-grey-7 q-mb-none">Manage ferry routes between ports</p>
      </div>
      <div class="col-12 col-sm-auto">
        <q-btn color="primary" unelevated class="full-width" icon="mdi-plus" label="Add Route" :to="{ name: 'operator-route-create' }" />
      </div>
    </div>

    <!-- Filters -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-sm-6 col-md-4">
            <q-input v-model="search" dense outlined placeholder="Search routes..." clearable>
              <template #prepend>
                <q-icon name="mdi-magnify" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <q-select
              v-model="statusFilter"
              :options="statusOptions"
              dense
              outlined
              emit-value
              map-options
              clearable
              placeholder="Filter by status"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Routes Table -->
    <q-card>
      <q-table
        :rows="filteredRoutes"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        :pagination="{ rowsPerPage: 10 }"
      >
        <template #body-cell-route="props">
          <q-td :props="props">
            <div class="row items-center q-gutter-sm">
              <span>{{ props.row.origin_port?.name }}</span>
              <q-icon name="mdi-arrow-right" size="xs" />
              <span>{{ props.row.destination_port?.name }}</span>
            </div>
          </q-td>
        </template>
        <template #body-cell-duration="props">
          <q-td :props="props">
            {{ formatDuration(props.row.base_duration_minutes) }}
          </q-td>
        </template>
        <template #body-cell-status="props">
          <q-td :props="props">
            <q-badge :color="props.value === 'active' ? 'positive' : 'grey-6'" :label="props.value === 'active' ? 'Active' : 'Inactive'" />
          </q-td>
        </template>
        <template #body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              flat
              round
              size="sm"
              icon="mdi-pencil"
              color="info"
              :to="{ name: 'operator-route-edit', params: { id: props.row.id } }"
            >
              <q-tooltip>Edit</q-tooltip>
            </q-btn>
            <q-btn
              flat
              round
              size="sm"
              icon="mdi-delete"
              color="negative"
              @click="confirmDelete(props.row)"
            >
              <q-tooltip>Delete</q-tooltip>
            </q-btn>
          </q-td>
        </template>
        <template #no-data>
          <div class="full-width row flex-center text-grey-6 q-pa-lg">
            <q-icon name="mdi-map-marker-path" size="2em" class="q-mr-sm" />
            <span>No routes found</span>
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Delete Confirmation Dialog -->
    <q-dialog v-model="deleteDialog">
      <q-card style="width: 350px; max-width: 100%">
        <q-card-section>
          <div class="text-h6">Confirm Delete</div>
        </q-card-section>
        <q-card-section>
          Are you sure you want to delete route 
          <strong>{{ routeToDelete?.origin_port?.name }} - {{ routeToDelete?.destination_port?.name }}</strong>?
          This action cannot be undone.
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn flat label="Delete" color="negative" @click="deleteRoute" :loading="deleting" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import type { Route } from '@/types';

const notify = useNotificationStore();
const loading = ref(false);
const deleting = ref(false);
const routes = ref<Route[]>([]);
const search = ref('');
const statusFilter = ref<string | null>(null);
const deleteDialog = ref(false);
const routeToDelete = ref<Route | null>(null);

const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
];

const columns = [
  { name: 'route', label: 'Route', field: 'name', align: 'left' as const },
  { name: 'code', label: 'Code', field: 'code', align: 'left' as const },
  { name: 'distance', label: 'Distance (km)', field: 'distance_km', align: 'center' as const },
  { name: 'duration', label: 'Duration', field: 'base_duration_minutes', align: 'center' as const },
  { name: 'status', label: 'Status', field: 'status', align: 'center' as const },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' as const },
];

const filteredRoutes = computed(() => {
  let result = routes.value;

  if (search.value) {
    const searchLower = search.value.toLowerCase();
    result = result.filter(
      (r) =>
        r.name?.toLowerCase().includes(searchLower) ||
        r.code?.toLowerCase().includes(searchLower) ||
        r.origin_port?.name.toLowerCase().includes(searchLower) ||
        r.destination_port?.name.toLowerCase().includes(searchLower)
    );
  }

  if (statusFilter.value) {
    result = result.filter((r) => r.status === statusFilter.value);
  }

  return result;
});

function formatDuration(minutes: number | null): string {
  if (!minutes) return 'N/A';
  const hours = Math.floor(minutes / 60);
  const mins = minutes % 60;
  if (hours > 0 && mins > 0) return `${hours}h ${mins}m`;
  if (hours > 0) return `${hours}h`;
  return `${mins}m`;
}

function confirmDelete(route: Route) {
  routeToDelete.value = route;
  deleteDialog.value = true;
}

async function deleteRoute() {
  if (!routeToDelete.value) return;

  deleting.value = true;
  try {
    await operatorService.deleteRoute(routeToDelete.value.id);
    routes.value = routes.value.filter((r) => r.id !== routeToDelete.value?.id);
    notify.success('Route deleted successfully');
    deleteDialog.value = false;
  } catch (error) {
    notify.apiError(error);
  } finally {
    deleting.value = false;
  }
}

async function loadRoutes() {
  loading.value = true;
  try {
    routes.value = await operatorService.getRoutes();
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  loadRoutes();
});
</script>
