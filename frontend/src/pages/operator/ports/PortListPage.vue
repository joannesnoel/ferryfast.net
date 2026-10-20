<template>
  <q-page class="q-pa-md">
    <div class="page-header">
      <div class="col">
        <h1 class="text-h4 q-mb-none">Ports</h1>
        <p class="text-grey-7 q-mb-none">Manage departure and arrival ports</p>
      </div>
      <div class="col-12 col-sm-auto">
        <q-btn color="primary" unelevated class="full-width" icon="mdi-plus" label="Add Port" :to="{ name: 'operator-port-create' }" />
      </div>
    </div>

    <!-- Filters -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-sm-6 col-md-4">
            <q-input v-model="search" dense outlined placeholder="Search ports..." clearable>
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

    <!-- Ports Table -->
    <q-card>
      <q-table
        :rows="filteredPorts"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        :pagination="{ rowsPerPage: 10 }"
      >
        <template #body-cell-status="props">
          <q-td :props="props">
            <q-badge :color="props.value === 'active' ? 'positive' : 'grey-6'" :label="props.value === 'active' ? 'Active' : 'Inactive'" />
          </q-td>
        </template>
        <template #body-cell-location="props">
          <q-td :props="props">
            {{ [props.row.city, props.row.province].filter(Boolean).join(', ') || 'N/A' }}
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
              :to="{ name: 'operator-port-edit', params: { id: props.row.id } }"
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
            <q-icon name="mdi-anchor" size="2em" class="q-mr-sm" />
            <span>No ports found</span>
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
          Are you sure you want to delete <strong>{{ portToDelete?.name }}</strong>?
          This action cannot be undone.
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn flat label="Delete" color="negative" @click="deletePort" :loading="deleting" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import type { Port } from '@/types';

const notify = useNotificationStore();
const loading = ref(false);
const deleting = ref(false);
const ports = ref<Port[]>([]);
const search = ref('');
const statusFilter = ref<string | null>(null);
const deleteDialog = ref(false);
const portToDelete = ref<Port | null>(null);

const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
];

const columns = [
  { name: 'name', label: 'Name', field: 'name', align: 'left' as const, sortable: true },
  { name: 'code', label: 'Code', field: 'code', align: 'left' as const, sortable: true },
  { name: 'location', label: 'Location', field: 'city', align: 'left' as const },
  { name: 'status', label: 'Status', field: 'status', align: 'center' as const },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' as const },
];

const filteredPorts = computed(() => {
  let result = ports.value;

  if (search.value) {
    const searchLower = search.value.toLowerCase();
    result = result.filter(
      (p) =>
        p.name.toLowerCase().includes(searchLower) ||
        p.code.toLowerCase().includes(searchLower) ||
        p.city?.toLowerCase().includes(searchLower) ||
        p.province?.toLowerCase().includes(searchLower)
    );
  }

  if (statusFilter.value) {
    result = result.filter((p) => p.status === statusFilter.value);
  }

  return result;
});

function confirmDelete(port: Port) {
  portToDelete.value = port;
  deleteDialog.value = true;
}

async function deletePort() {
  if (!portToDelete.value) return;

  deleting.value = true;
  try {
    await operatorService.deletePort(portToDelete.value.id);
    ports.value = ports.value.filter((p) => p.id !== portToDelete.value?.id);
    notify.success('Port deleted successfully');
    deleteDialog.value = false;
  } catch (error) {
    notify.apiError(error);
  } finally {
    deleting.value = false;
  }
}

async function loadPorts() {
  loading.value = true;
  try {
    ports.value = await operatorService.getPorts();
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  loadPorts();
});
</script>
