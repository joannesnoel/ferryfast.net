<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <h1 class="text-h4 q-mb-none">Vessels</h1>
        <p class="text-grey-7 q-mb-none">Manage your fleet of vessels</p>
      </div>
      <div class="col-auto">
        <q-btn color="primary" icon="mdi-plus" label="Add Vessel" :to="{ name: 'operator-vessel-create' }" />
      </div>
    </div>

    <!-- Filters -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-sm-6 col-md-4">
            <q-input v-model="search" dense outlined placeholder="Search vessels..." clearable>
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

    <!-- Vessels Table -->
    <q-card>
      <q-table
        :rows="filteredVessels"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        :pagination="{ rowsPerPage: 10 }"
      >
        <template #body-cell-status="props">
          <q-td :props="props">
            <q-badge :color="getStatusColor(props.value)">
              {{ props.value }}
            </q-badge>
          </q-td>
        </template>
        <template #body-cell-capacity="props">
          <q-td :props="props">
            {{ props.row.total_capacity }} passengers
          </q-td>
        </template>
        <template #body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              flat
              round
              size="sm"
              icon="mdi-sofa"
              color="primary"
              :to="{ name: 'operator-vessel-accommodations', params: { id: props.row.id } }"
            >
              <q-tooltip>Manage Accommodations</q-tooltip>
            </q-btn>
            <q-btn
              flat
              round
              size="sm"
              icon="mdi-pencil"
              color="info"
              :to="{ name: 'operator-vessel-edit', params: { id: props.row.id } }"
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
            <q-icon name="mdi-ferry" size="2em" class="q-mr-sm" />
            <span>No vessels found</span>
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Delete Confirmation Dialog -->
    <q-dialog v-model="deleteDialog">
      <q-card style="min-width: 350px">
        <q-card-section>
          <div class="text-h6">Confirm Delete</div>
        </q-card-section>
        <q-card-section>
          Are you sure you want to delete <strong>{{ vesselToDelete?.name }}</strong>?
          This action cannot be undone.
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn flat label="Delete" color="negative" @click="deleteVessel" :loading="deleting" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import type { Vessel } from '@/types';

const notify = useNotificationStore();
const loading = ref(false);
const deleting = ref(false);
const vessels = ref<Vessel[]>([]);
const search = ref('');
const statusFilter = ref<string | null>(null);
const deleteDialog = ref(false);
const vesselToDelete = ref<Vessel | null>(null);

const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
  { label: 'Maintenance', value: 'maintenance' },
];

const columns = [
  { name: 'name', label: 'Name', field: 'name', align: 'left' as const, sortable: true },
  { name: 'code', label: 'Code', field: 'code', align: 'left' as const, sortable: true },
  { name: 'type', label: 'Type', field: 'type', align: 'left' as const },
  { name: 'capacity', label: 'Capacity', field: 'total_capacity', align: 'center' as const, sortable: true },
  { name: 'status', label: 'Status', field: 'status', align: 'center' as const },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' as const },
];

const filteredVessels = computed(() => {
  let result = vessels.value;

  if (search.value) {
    const searchLower = search.value.toLowerCase();
    result = result.filter(
      (v) =>
        v.name.toLowerCase().includes(searchLower) ||
        v.code.toLowerCase().includes(searchLower) ||
        v.type?.toLowerCase().includes(searchLower)
    );
  }

  if (statusFilter.value) {
    result = result.filter((v) => v.status === statusFilter.value);
  }

  return result;
});

function getStatusColor(status: string) {
  const colors: Record<string, string> = {
    active: 'positive',
    inactive: 'grey',
    maintenance: 'warning',
  };
  return colors[status] || 'grey';
}

function confirmDelete(vessel: Vessel) {
  vesselToDelete.value = vessel;
  deleteDialog.value = true;
}

async function deleteVessel() {
  if (!vesselToDelete.value) return;

  deleting.value = true;
  try {
    await operatorService.deleteVessel(vesselToDelete.value.id);
    vessels.value = vessels.value.filter((v) => v.id !== vesselToDelete.value?.id);
    notify.success('Vessel deleted successfully');
    deleteDialog.value = false;
  } catch (error) {
    notify.apiError(error);
  } finally {
    deleting.value = false;
  }
}

async function loadVessels() {
  loading.value = true;
  try {
    vessels.value = await operatorService.getVessels();
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  loadVessels();
});
</script>
