<template>
  <q-page class="q-pa-md">
    <div class="page-header">
      <div class="col">
        <h1 class="text-h4 q-mb-none">Staff Management</h1>
        <p class="text-grey-7 q-mb-none">Manage staff accounts and permissions</p>
      </div>
      <div class="col-12 col-sm-auto">
        <q-btn color="primary" unelevated class="full-width" icon="mdi-plus" label="Add Staff" @click="openAddDialog" />
      </div>
    </div>

    <!-- Filters -->
    <q-card class="q-mb-md">
      <q-card-section class="q-py-sm">
        <div class="row q-col-gutter-md items-center">
          <div class="col-12 col-sm-4">
            <q-input
              v-model="filters.search"
              label="Search"
              placeholder="Name or email..."
              dense
              outlined
              clearable
              debounce="300"
              @update:model-value="loadStaff"
            >
              <template #prepend>
                <q-icon name="mdi-magnify" />
              </template>
            </q-input>
          </div>
          <div class="col-12 col-sm-3">
            <q-select
              v-model="filters.role"
              :options="roleFilterOptions"
              label="Role"
              dense
              outlined
              emit-value
              map-options
              clearable
              @update:model-value="loadStaff"
            />
          </div>
          <div class="col-12 col-sm-3">
            <q-select
              v-model="filters.status"
              :options="statusOptions"
              label="Status"
              dense
              outlined
              emit-value
              map-options
              clearable
              @update:model-value="loadStaff"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Staff Table -->
    <q-card>
      <q-table
        :rows="staff"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        :pagination="pagination"
        @request="onRequest"
      >
        <template #body-cell-name="props">
          <q-td :props="props">
            <div class="row items-center no-wrap">
              <q-avatar size="32px" color="primary" text-color="white" class="q-mr-sm">
                {{ props.row.name.charAt(0).toUpperCase() }}
              </q-avatar>
              <div>
                <div class="text-weight-medium">{{ props.row.name }}</div>
                <div class="text-caption text-grey">{{ props.row.email }}</div>
              </div>
            </div>
          </q-td>
        </template>
        <template #body-cell-role="props">
          <q-td :props="props">
            <q-badge :color="getRoleColor(props.row.role)">
              {{ props.row.role_label }}
            </q-badge>
          </q-td>
        </template>
        <template #body-cell-status="props">
          <q-td :props="props">
            <q-badge :color="props.value === 'active' ? 'positive' : 'grey-6'" :label="props.value === 'active' ? 'Active' : 'Inactive'" />
          </q-td>
        </template>
        <template #body-cell-last_login_at="props">
          <q-td :props="props">
            {{ props.value ? formatDate(props.value) : 'Never' }}
          </q-td>
        </template>
        <template #body-cell-actions="props">
          <q-td :props="props">
            <q-btn flat round size="sm" icon="mdi-pencil" color="info" @click="editStaff(props.row)">
              <q-tooltip>Edit</q-tooltip>
            </q-btn>
            <q-btn flat round size="sm" icon="mdi-lock-reset" color="warning" @click="openPasswordDialog(props.row)">
              <q-tooltip>Change Password</q-tooltip>
            </q-btn>
            <q-btn
              v-if="props.row.role !== 'owner'"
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
            <q-icon name="mdi-account-group" size="2em" class="q-mr-sm" />
            <span>No staff members found</span>
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Add/Edit Dialog -->
    <q-dialog v-model="dialog" persistent>
      <q-card style="width: 600px; max-width: 100%">
        <q-card-section>
          <div class="text-h6">{{ editingStaff ? 'Edit Staff Member' : 'Add Staff Member' }}</div>
        </q-card-section>
        <q-card-section class="q-gutter-y-md">
          <q-input v-model="form.name" label="Full Name *" outlined :rules="[val => !!val || 'Name is required']" />
          <q-input v-model="form.email" label="Email *" outlined type="email" :rules="[val => !!val || 'Email is required']" />
          <q-input
            v-if="!editingStaff"
            v-model="form.password"
            label="Password *"
            outlined
            type="password"
            :rules="[val => !!val || 'Password is required', val => val.length >= 8 || 'Minimum 8 characters']"
            hint="Minimum 8 characters with mixed case and numbers"
          />
          <q-input v-model="form.phone" label="Phone" outlined />
          <q-select
            v-model="form.role"
            :options="availableRoles"
            label="Role *"
            outlined
            emit-value
            map-options
            :rules="[val => !!val || 'Role is required']"
          >
            <template #option="{ itemProps, opt }">
              <q-item v-bind="itemProps">
                <q-item-section>
                  <q-item-label>{{ opt.label }}</q-item-label>
                  <q-item-label caption>{{ opt.description }}</q-item-label>
                </q-item-section>
              </q-item>
            </template>
          </q-select>
          
          <!-- Permissions -->
          <div v-if="form.role && form.role !== 'owner' && form.role !== 'manager'">
            <div class="text-subtitle2 q-mb-sm">Permissions</div>
            <div v-for="group in permissionGroups" :key="group.group" class="q-mb-md">
              <div class="text-caption text-grey-7 q-mb-xs">{{ group.group }}</div>
              <div class="row q-gutter-sm">
                <q-checkbox
                  v-for="perm in group.items"
                  :key="perm.value"
                  v-model="form.permissions"
                  :val="perm.value"
                  :label="perm.label"
                  dense
                />
              </div>
            </div>
          </div>

          <q-select
            v-if="editingStaff"
            v-model="form.status"
            :options="statusOptions"
            label="Status"
            outlined
            emit-value
            map-options
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn color="primary" :label="editingStaff ? 'Update' : 'Create'" @click="saveStaff" :loading="saving" />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Password Change Dialog -->
    <q-dialog v-model="passwordDialog" persistent>
      <q-card style="width: 400px; max-width: 100%">
        <q-card-section>
          <div class="text-h6">Change Password</div>
          <div class="text-body2 text-grey-7">{{ passwordForm.staffName }}</div>
        </q-card-section>
        <q-card-section class="q-gutter-y-md">
          <q-input
            v-model="passwordForm.password"
            label="New Password *"
            outlined
            type="password"
            :rules="[val => !!val || 'Required', val => val.length >= 8 || 'Minimum 8 characters']"
          />
          <q-input
            v-model="passwordForm.password_confirmation"
            label="Confirm Password *"
            outlined
            type="password"
            :rules="[val => !!val || 'Required', val => val === passwordForm.password || 'Passwords must match']"
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn color="primary" label="Update Password" @click="updatePassword" :loading="savingPassword" />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Delete Confirmation Dialog -->
    <q-dialog v-model="deleteDialog">
      <q-card style="width: 350px; max-width: 100%">
        <q-card-section>
          <div class="text-h6">Confirm Delete</div>
        </q-card-section>
        <q-card-section>
          Are you sure you want to remove <strong>{{ staffToDelete?.name }}</strong> from your team?
          <div class="text-caption text-grey-7 q-mt-sm">This action cannot be undone.</div>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn flat label="Delete" color="negative" @click="deleteStaff" :loading="deleting" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import { useNotificationStore } from '@/stores/notification';
import { operatorService } from '@/services';
import { useFormatters } from '@/composables/useFormatters';
import type { StaffMember, RolesPermissionsResponse } from '@/services/operator.service';

const notify = useNotificationStore();
const { formatDateTime } = useFormatters();

// State
const loading = ref(false);
const saving = ref(false);
const savingPassword = ref(false);
const deleting = ref(false);
const staff = ref<StaffMember[]>([]);
const dialog = ref(false);
const passwordDialog = ref(false);
const deleteDialog = ref(false);
const editingStaff = ref<StaffMember | null>(null);
const staffToDelete = ref<StaffMember | null>(null);

// Roles and permissions from API
const availableRoles = ref<{ value: string; label: string; description: string }[]>([]);
const permissionGroups = ref<{ group: string; items: { value: string; label: string }[] }[]>([]);

// Filters
const filters = reactive({
  search: '',
  role: null as string | null,
  status: null as string | null,
});

// Pagination
const pagination = ref({
  page: 1,
  rowsPerPage: 10,
  rowsNumber: 0,
});

// Forms
const form = ref({
  name: '',
  email: '',
  password: '',
  phone: '',
  role: 'agent',
  permissions: [] as string[],
  status: 'active',
});

const passwordForm = ref({
  staffId: 0,
  staffName: '',
  password: '',
  password_confirmation: '',
});

// Table columns
const columns = [
  { name: 'name', label: 'Name', field: 'name', align: 'left' as const, sortable: true },
  { name: 'role', label: 'Role', field: 'role', align: 'center' as const },
  { name: 'status', label: 'Status', field: 'status', align: 'center' as const },
  { name: 'last_login_at', label: 'Last Login', field: 'last_login_at', align: 'left' as const },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' as const },
];

// Options
const roleFilterOptions = [
  { label: 'Owner', value: 'owner' },
  { label: 'Manager', value: 'manager' },
  { label: 'Agent', value: 'agent' },
  { label: 'Accountant', value: 'accountant' },
];

const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
];

// Helpers
function getRoleColor(role: string): string {
  const colors: Record<string, string> = {
    owner: 'purple',
    manager: 'primary',
    agent: 'info',
    accountant: 'orange',
  };
  return colors[role] || 'grey';
}

function formatDate(dateStr: string): string {
  return formatDateTime(dateStr);
}

// API calls
async function loadRolesAndPermissions() {
  try {
    const data: RolesPermissionsResponse = await operatorService.getRolesAndPermissions();
    availableRoles.value = data.roles;
    permissionGroups.value = data.permissions;
  } catch (error) {
    notify.apiError(error);
  }
}

async function loadStaff() {
  loading.value = true;
  try {
    const response = await operatorService.getStaff({
      search: filters.search || undefined,
      role: filters.role || undefined,
      status: filters.status || undefined,
      page: pagination.value.page,
      per_page: pagination.value.rowsPerPage,
    });
    staff.value = response.data;
    pagination.value.rowsNumber = response.meta?.total || response.data.length;
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

type TableRequest = { pagination: { page: number; rowsPerPage: number; sortBy?: string | null; descending?: boolean } };
function onRequest(props: TableRequest) {
  pagination.value.page = props.pagination.page;
  pagination.value.rowsPerPage = props.pagination.rowsPerPage;
  loadStaff();
}

// Dialog handlers
function openAddDialog() {
  editingStaff.value = null;
  form.value = {
    name: '',
    email: '',
    password: '',
    phone: '',
    role: 'agent',
    permissions: [],
    status: 'active',
  };
  dialog.value = true;
}

function editStaff(member: StaffMember) {
  editingStaff.value = member;
  form.value = {
    name: member.name,
    email: member.email,
    password: '',
    phone: member.phone || '',
    role: member.role,
    permissions: member.permissions || [],
    status: member.status,
  };
  dialog.value = true;
}

function openPasswordDialog(member: StaffMember) {
  passwordForm.value = {
    staffId: member.id,
    staffName: member.name,
    password: '',
    password_confirmation: '',
  };
  passwordDialog.value = true;
}

function confirmDelete(member: StaffMember) {
  staffToDelete.value = member;
  deleteDialog.value = true;
}

// Save handlers
async function saveStaff() {
  if (!form.value.name || !form.value.email || !form.value.role) {
    notify.error('Please fill in all required fields');
    return;
  }

  if (!editingStaff.value && !form.value.password) {
    notify.error('Password is required');
    return;
  }

  saving.value = true;
  try {
    if (editingStaff.value) {
      await operatorService.updateStaffMember(editingStaff.value.id, {
        name: form.value.name,
        email: form.value.email,
        phone: form.value.phone || undefined,
        role: form.value.role,
        permissions: form.value.permissions,
        status: form.value.status,
      });
      notify.success('Staff member updated successfully');
    } else {
      await operatorService.createStaffMember({
        name: form.value.name,
        email: form.value.email,
        password: form.value.password,
        phone: form.value.phone || undefined,
        role: form.value.role,
        permissions: form.value.permissions,
      });
      notify.success('Staff member added successfully');
    }
    dialog.value = false;
    await loadStaff();
  } catch (error) {
    notify.apiError(error);
  } finally {
    saving.value = false;
  }
}

async function updatePassword() {
  if (!passwordForm.value.password || passwordForm.value.password !== passwordForm.value.password_confirmation) {
    notify.error('Passwords must match');
    return;
  }

  savingPassword.value = true;
  try {
    await operatorService.updateStaffPassword(
      passwordForm.value.staffId,
      passwordForm.value.password,
      passwordForm.value.password_confirmation
    );
    notify.success('Password updated successfully');
    passwordDialog.value = false;
  } catch (error) {
    notify.apiError(error);
  } finally {
    savingPassword.value = false;
  }
}

async function deleteStaff() {
  if (!staffToDelete.value) return;

  deleting.value = true;
  try {
    await operatorService.deleteStaffMember(staffToDelete.value.id);
    notify.success('Staff member removed');
    deleteDialog.value = false;
    await loadStaff();
  } catch (error) {
    notify.apiError(error);
  } finally {
    deleting.value = false;
  }
}

// Initialize
onMounted(async () => {
  await loadRolesAndPermissions();
  await loadStaff();
});
</script>
