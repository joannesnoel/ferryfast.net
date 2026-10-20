<template>
  <q-page class="q-pa-md">
    <div class="page-header">
      <div class="col">
        <h1 class="text-h4 q-mb-none">Accommodation Classes</h1>
        <p class="text-grey-7 q-mb-none">Manage accommodation types and pricing tiers</p>
      </div>
      <div class="col-12 col-sm-auto">
        <q-btn color="primary" unelevated class="full-width" icon="mdi-plus" label="Add Class" @click="openAddDialog" />
      </div>
    </div>

    <!-- Classes Table -->
    <q-card>
      <q-table
        :rows="classes"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        :pagination="{ rowsPerPage: 10 }"
      >
        <template #body-cell-name="props">
          <q-td :props="props">
            <div class="row items-center q-gutter-sm">
              <q-badge :style="{ backgroundColor: props.row.color_code || '#666' }">
                {{ props.row.code }}
              </q-badge>
              <span>{{ props.row.name }}</span>
            </div>
          </q-td>
        </template>
        <template #body-cell-default_price="props">
          <q-td :props="props">
            {{ props.value ? formatCurrency(props.value) : 'N/A' }}
          </q-td>
        </template>
        <template #body-cell-is_active="props">
          <q-td :props="props">
            <q-badge :color="props.value ? 'positive' : 'grey'">
              {{ props.value ? 'Active' : 'Inactive' }}
            </q-badge>
          </q-td>
        </template>
        <template #body-cell-actions="props">
          <q-td :props="props">
            <q-btn flat round size="sm" icon="mdi-pencil" color="info" @click="editClass(props.row)">
              <q-tooltip>Edit</q-tooltip>
            </q-btn>
            <q-btn flat round size="sm" icon="mdi-delete" color="negative" @click="confirmDelete(props.row)">
              <q-tooltip>Delete</q-tooltip>
            </q-btn>
          </q-td>
        </template>
        <template #no-data>
          <div class="full-width row flex-center text-grey-6 q-pa-lg">
            <q-icon name="mdi-seat-outline" size="2em" class="q-mr-sm" />
            <span>No accommodation classes found</span>
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Add/Edit Dialog -->
    <q-dialog v-model="dialog" persistent>
      <q-card style="width: 450px; max-width: 100%">
        <q-card-section>
          <div class="text-h6">{{ editingClass ? 'Edit Class' : 'Add Class' }}</div>
        </q-card-section>
        <q-card-section class="q-gutter-y-md">
          <q-input v-model="form.name" label="Name *" outlined :rules="[(val) => !!val || 'Name is required']" />
          <q-input v-model="form.code" label="Code *" outlined :rules="[(val) => !!val || 'Code is required']" hint="Short identifier (e.g., ECO, BUS, PRE)" />
          <q-input v-model="form.description" label="Description" outlined type="textarea" rows="2" />
          <q-input v-model.number="form.default_price" label="Default Price" outlined type="number" min="0" prefix="PHP" />
          <div class="row q-col-gutter-md">
            <div class="col-6">
              <q-input v-model="form.color_code" label="Color" outlined hint="Used on seat badges">
                <template #append>
                  <q-icon name="mdi-palette-outline" class="cursor-pointer" :style="{ color: form.color_code }">
                    <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                      <q-color v-model="form.color_code" no-header-tabs default-view="palette" format-model="hex" />
                    </q-popup-proxy>
                  </q-icon>
                </template>
              </q-input>
            </div>
            <div class="col-6">
              <q-input v-model.number="form.sort_order" label="Sort Order" outlined type="number" min="0" />
            </div>
          </div>
          <q-select
            v-model="form.amenities"
            :options="amenityOptions"
            label="Amenities"
            outlined
            multiple
            use-chips
            emit-value
            map-options
          />
          <q-toggle v-model="form.is_active" label="Active" />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn color="primary" :label="editingClass ? 'Update' : 'Create'" @click="saveClass" :loading="saving" />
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
          Are you sure you want to delete <strong>{{ classToDelete?.name }}</strong>?
          This action cannot be undone.
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn flat label="Delete" color="negative" @click="deleteClass" :loading="deleting" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import type { AccommodationClass } from '@/types';

const notify = useNotificationStore();
const loading = ref(false);
const saving = ref(false);
const deleting = ref(false);
const classes = ref<AccommodationClass[]>([]);
const dialog = ref(false);
const deleteDialog = ref(false);
const editingClass = ref<AccommodationClass | null>(null);
const classToDelete = ref<AccommodationClass | null>(null);

const form = ref({
  name: '',
  code: '',
  description: '',
  default_price: null as number | null,
  color_code: '#3498db',
  sort_order: 0,
  amenities: [] as string[],
  is_active: true,
});

const columns = [
  { name: 'name', label: 'Name', field: 'name', align: 'left' as const, sortable: true },
  { name: 'description', label: 'Description', field: 'description', align: 'left' as const },
  { name: 'default_price', label: 'Default Price', field: 'default_price', align: 'right' as const, sortable: true },
  { name: 'sort_order', label: 'Order', field: 'sort_order', align: 'center' as const, sortable: true },
  { name: 'is_active', label: 'Status', field: 'is_active', align: 'center' as const },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' as const },
];

const amenityOptions = [
  { label: 'Air Conditioning', value: 'aircon' },
  { label: 'Reclining Seat', value: 'reclining' },
  { label: 'Pillow & Blanket', value: 'bedding' },
  { label: 'Personal TV', value: 'tv' },
  { label: 'Power Outlet', value: 'power' },
  { label: 'WiFi', value: 'wifi' },
  { label: 'Meal Included', value: 'meal' },
  { label: 'Lounge Access', value: 'lounge' },
  { label: 'Priority Boarding', value: 'priority' },
];

function formatCurrency(amount: number) {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
  }).format(amount);
}

function openAddDialog() {
  editingClass.value = null;
  form.value = {
    name: '',
    code: '',
    description: '',
    default_price: null,
    color_code: '#3498db',
    sort_order: classes.value.length,
    amenities: [],
    is_active: true,
  };
  dialog.value = true;
}

function editClass(acClass: AccommodationClass) {
  editingClass.value = acClass;
  form.value = {
    name: acClass.name,
    code: acClass.code,
    description: acClass.description || '',
    default_price: acClass.default_price,
    color_code: acClass.color_code || '#3498db',
    sort_order: acClass.sort_order,
    amenities: acClass.amenities || [],
    is_active: acClass.is_active,
  };
  dialog.value = true;
}

function confirmDelete(acClass: AccommodationClass) {
  classToDelete.value = acClass;
  deleteDialog.value = true;
}

async function saveClass() {
  if (!form.value.name || !form.value.code) {
    return;
  }

  saving.value = true;
  try {
    if (editingClass.value) {
      await operatorService.updateAccommodationClass(editingClass.value.id, form.value);
      notify.success('Class updated successfully');
    } else {
      await operatorService.createAccommodationClass(form.value);
      notify.success('Class created successfully');
    }
    dialog.value = false;
    await loadClasses();
  } catch (error) {
    notify.apiError(error);
  } finally {
    saving.value = false;
  }
}

async function deleteClass() {
  if (!classToDelete.value) return;

  deleting.value = true;
  try {
    await operatorService.deleteAccommodationClass(classToDelete.value.id);
    classes.value = classes.value.filter((c) => c.id !== classToDelete.value?.id);
    notify.success('Class deleted successfully');
    deleteDialog.value = false;
  } catch (error) {
    notify.apiError(error);
  } finally {
    deleting.value = false;
  }
}

async function loadClasses() {
  loading.value = true;
  try {
    classes.value = await operatorService.getAccommodationClasses();
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  loadClasses();
});
</script>
