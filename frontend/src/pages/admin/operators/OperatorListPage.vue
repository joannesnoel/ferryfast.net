<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="row items-center q-mb-lg">
      <div class="col">
        <h1 class="text-h4 q-my-none">Operator Management</h1>
        <p class="text-grey-7 q-mb-none">Manage ferry operators on the platform</p>
      </div>
      <div class="col-auto">
        <q-btn
          color="primary"
          icon="mdi-plus"
          label="Add Operator"
          :to="{ name: 'admin-operator-create' }"
        />
      </div>
    </div>

    <!-- Filters -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md items-center">
          <div class="col-12 col-sm-6 col-md-4">
            <q-input
              v-model="filters.search"
              outlined
              dense
              placeholder="Search operators..."
              clearable
              @update:model-value="debouncedSearch"
            >
              <template #prepend>
                <q-icon name="mdi-magnify" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <q-select
              v-model="filters.status"
              :options="statusOptions"
              outlined
              dense
              emit-value
              map-options
              clearable
              label="Status"
              @update:model-value="fetchOperators"
            />
          </div>
          <div class="col-auto">
            <q-btn
              flat
              color="primary"
              icon="mdi-refresh"
              label="Refresh"
              @click="fetchOperators"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Data Table -->
    <q-card>
      <q-table
        :rows="operators"
        :columns="columns"
        row-key="id"
        :loading="loading"
        :pagination="pagination"
        :rows-per-page-options="[10, 20, 50]"
        @request="onRequest"
        flat
      >
        <!-- Logo Column -->
        <template #body-cell-logo="props">
          <q-td :props="props">
            <q-avatar v-if="props.row.logo_path" size="40px">
              <img :src="props.row.logo_path" :alt="props.row.name" />
            </q-avatar>
            <q-avatar v-else color="deep-purple" text-color="white" size="40px">
              {{ props.row.name.charAt(0).toUpperCase() }}
            </q-avatar>
          </q-td>
        </template>

        <!-- Name Column -->
        <template #body-cell-name="props">
          <q-td :props="props">
            <div class="text-weight-medium">{{ props.row.name }}</div>
            <div class="text-caption text-grey-7">{{ props.row.slug }}</div>
          </q-td>
        </template>

        <!-- Contact Column -->
        <template #body-cell-contact="props">
          <q-td :props="props">
            <div v-if="props.row.email" class="text-caption">
              <q-icon name="mdi-email" size="xs" class="q-mr-xs" />
              {{ props.row.email }}
            </div>
            <div v-if="props.row.phone" class="text-caption">
              <q-icon name="mdi-phone" size="xs" class="q-mr-xs" />
              {{ props.row.phone }}
            </div>
            <div v-if="!props.row.email && !props.row.phone" class="text-grey-5">
              No contact info
            </div>
          </q-td>
        </template>

        <!-- Status Column -->
        <template #body-cell-status="props">
          <q-td :props="props">
            <q-badge
              :color="getStatusColor(props.row.status)"
              :label="props.row.status"
              class="text-capitalize"
            />
          </q-td>
        </template>

        <!-- Created Column -->
        <template #body-cell-created_at="props">
          <q-td :props="props">
            <div>{{ formatDate(props.row.created_at) }}</div>
            <div class="text-caption text-grey-7">{{ formatTimeAgo(props.row.created_at) }}</div>
          </q-td>
        </template>

        <!-- Actions Column -->
        <template #body-cell-actions="props">
          <q-td :props="props" class="q-gutter-xs">
            <q-btn
              flat
              dense
              round
              color="primary"
              icon="mdi-eye"
              @click="viewOperator(props.row)"
            >
              <q-tooltip>View Details</q-tooltip>
            </q-btn>
            <q-btn
              flat
              dense
              round
              color="secondary"
              icon="mdi-pencil"
              @click="editOperator(props.row)"
            >
              <q-tooltip>Edit</q-tooltip>
            </q-btn>
            <q-btn-dropdown
              flat
              dense
              round
              color="grey-7"
              icon="mdi-dots-vertical"
            >
              <q-list>
                <q-item
                  v-if="props.row.status !== 'active'"
                  clickable
                  v-close-popup
                  @click="updateStatus(props.row, 'active')"
                >
                  <q-item-section avatar>
                    <q-icon name="mdi-check-circle" color="positive" />
                  </q-item-section>
                  <q-item-section>Activate</q-item-section>
                </q-item>
                <q-item
                  v-if="props.row.status !== 'suspended'"
                  clickable
                  v-close-popup
                  @click="updateStatus(props.row, 'suspended')"
                >
                  <q-item-section avatar>
                    <q-icon name="mdi-pause-circle" color="warning" />
                  </q-item-section>
                  <q-item-section>Suspend</q-item-section>
                </q-item>
                <q-item
                  v-if="props.row.status !== 'inactive'"
                  clickable
                  v-close-popup
                  @click="updateStatus(props.row, 'inactive')"
                >
                  <q-item-section avatar>
                    <q-icon name="mdi-close-circle" color="negative" />
                  </q-item-section>
                  <q-item-section>Deactivate</q-item-section>
                </q-item>
                <q-separator />
                <q-item
                  clickable
                  v-close-popup
                  @click="confirmDelete(props.row)"
                >
                  <q-item-section avatar>
                    <q-icon name="mdi-delete" color="negative" />
                  </q-item-section>
                  <q-item-section class="text-negative">Delete</q-item-section>
                </q-item>
              </q-list>
            </q-btn-dropdown>
          </q-td>
        </template>

        <!-- Empty State -->
        <template #no-data>
          <div class="full-width column items-center q-py-xl">
            <q-icon name="mdi-domain" size="64px" color="grey-4" />
            <div class="text-h6 text-grey-6 q-mt-md">No operators found</div>
            <div class="text-caption text-grey-5">
              {{ filters.search ? 'Try adjusting your search criteria' : 'Add your first operator to get started' }}
            </div>
            <q-btn
              v-if="!filters.search"
              color="primary"
              class="q-mt-md"
              label="Add Operator"
              :to="{ name: 'admin-operator-create' }"
            />
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Delete Confirmation Dialog -->
    <q-dialog v-model="showDeleteDialog" persistent>
      <q-card style="min-width: 350px">
        <q-card-section class="row items-center">
          <q-avatar icon="mdi-alert" color="negative" text-color="white" />
          <span class="q-ml-sm text-h6">Delete Operator</span>
        </q-card-section>

        <q-card-section>
          Are you sure you want to delete <strong>{{ operatorToDelete?.name }}</strong>?
          This action cannot be undone and will remove all associated data.
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancel" color="grey-7" v-close-popup />
          <q-btn
            flat
            label="Delete"
            color="negative"
            :loading="deleting"
            @click="deleteOperator"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useQuasar, type QTableColumn, type QTableRequestProps } from 'quasar';
import { adminService } from '@/services/admin.service';
import type { Operator } from '@/types';

const router = useRouter();
const $q = useQuasar();

// State
const loading = ref(false);
const deleting = ref(false);
const operators = ref<Operator[]>([]);
const showDeleteDialog = ref(false);
const operatorToDelete = ref<Operator | null>(null);

const filters = reactive({
  search: '',
  status: null as string | null,
});

const pagination = ref({
  sortBy: 'created_at',
  descending: true,
  page: 1,
  rowsPerPage: 10,
  rowsNumber: 0,
});

// Options
const statusOptions = [
  { label: 'All Status', value: null },
  { label: 'Active', value: 'active' },
  { label: 'Suspended', value: 'suspended' },
  { label: 'Inactive', value: 'inactive' },
];

// Table columns
const columns: QTableColumn[] = [
  {
    name: 'logo',
    label: '',
    field: 'logo_path',
    align: 'center',
    style: 'width: 60px',
  },
  {
    name: 'name',
    label: 'Operator',
    field: 'name',
    align: 'left',
    sortable: true,
  },
  {
    name: 'contact',
    label: 'Contact',
    field: 'email',
    align: 'left',
  },
  {
    name: 'domain',
    label: 'Domain',
    field: 'domain',
    align: 'left',
    format: (val: string | null) => val || '-',
  },
  {
    name: 'status',
    label: 'Status',
    field: 'status',
    align: 'center',
    sortable: true,
  },
  {
    name: 'created_at',
    label: 'Created',
    field: 'created_at',
    align: 'left',
    sortable: true,
  },
  {
    name: 'actions',
    label: 'Actions',
    field: 'actions',
    align: 'center',
    style: 'width: 150px',
  },
];

// Debounce search
let searchTimeout: ReturnType<typeof setTimeout> | null = null;
function debouncedSearch() {
  if (searchTimeout) clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    pagination.value.page = 1;
    fetchOperators();
  }, 300);
}

// Fetch operators
async function fetchOperators() {
  loading.value = true;
  try {
    const response = await adminService.getOperators({
      search: filters.search || undefined,
      status: filters.status || undefined,
      sort_by: pagination.value.sortBy,
      sort_dir: pagination.value.descending ? 'desc' : 'asc',
      page: pagination.value.page,
      per_page: pagination.value.rowsPerPage,
    });
    operators.value = response.data;
    pagination.value.rowsNumber = response.meta.total;
  } catch (error) {
    console.error('Failed to fetch operators:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load operators',
    });
  } finally {
    loading.value = false;
  }
}

// Handle table request (pagination, sorting)
function onRequest(props: QTableRequestProps) {
  const { page, rowsPerPage, sortBy, descending } = props.pagination;
  pagination.value.page = page;
  pagination.value.rowsPerPage = rowsPerPage;
  pagination.value.sortBy = sortBy || 'created_at';
  pagination.value.descending = descending;
  fetchOperators();
}

// Actions
function viewOperator(operator: Operator) {
  router.push({ name: 'admin-operator-details', params: { id: operator.id } });
}

function editOperator(operator: Operator) {
  router.push({ name: 'admin-operator-edit', params: { id: operator.id } });
}

async function updateStatus(operator: Operator, status: string) {
  try {
    await adminService.updateOperatorStatus(operator.id, status);
    $q.notify({
      type: 'positive',
      message: `Operator ${status === 'active' ? 'activated' : status === 'suspended' ? 'suspended' : 'deactivated'} successfully`,
    });
    fetchOperators();
  } catch (error) {
    console.error('Failed to update operator status:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to update operator status',
    });
  }
}

function confirmDelete(operator: Operator) {
  operatorToDelete.value = operator;
  showDeleteDialog.value = true;
}

async function deleteOperator() {
  if (!operatorToDelete.value) return;
  
  deleting.value = true;
  try {
    await adminService.deleteOperator(operatorToDelete.value.id);
    $q.notify({
      type: 'positive',
      message: 'Operator deleted successfully',
    });
    showDeleteDialog.value = false;
    operatorToDelete.value = null;
    fetchOperators();
  } catch (error) {
    console.error('Failed to delete operator:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to delete operator',
    });
  } finally {
    deleting.value = false;
  }
}

// Helpers
function getStatusColor(status: string): string {
  const colors: Record<string, string> = {
    active: 'positive',
    suspended: 'warning',
    inactive: 'negative',
  };
  return colors[status] || 'grey';
}

function formatDate(dateString: string): string {
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
}

function formatTimeAgo(dateString: string): string {
  const date = new Date(dateString);
  const now = new Date();
  const diffInSeconds = Math.floor((now.getTime() - date.getTime()) / 1000);
  
  if (diffInSeconds < 60) return 'just now';
  if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)}m ago`;
  if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)}h ago`;
  if (diffInSeconds < 2592000) return `${Math.floor(diffInSeconds / 86400)}d ago`;
  return `${Math.floor(diffInSeconds / 2592000)}mo ago`;
}

onMounted(() => {
  fetchOperators();
});
</script>
