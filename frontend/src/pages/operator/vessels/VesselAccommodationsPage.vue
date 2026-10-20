<template>
  <q-page class="q-pa-md">
    <div class="page-header">
      <div class="col">
        <q-btn flat icon="mdi-arrow-left" label="Back" :to="{ name: 'operator-vessels' }" class="q-mb-sm" />
        <h1 class="text-h4 q-mb-none">{{ vessel?.name }} - Accommodations</h1>
        <p class="text-grey-7 q-mb-none">Manage accommodation classes and capacities for this vessel</p>
      </div>
      <div class="col-12 col-sm-auto">
        <q-btn color="primary" unelevated class="full-width" icon="mdi-plus" label="Add Accommodation" @click="openAddDialog" />
      </div>
    </div>

    <!-- Vessel Info Card -->
    <q-card class="q-mb-md" v-if="vessel">
      <q-card-section>
        <div class="row q-col-gutter-md">
          <div class="col-12 col-sm-4">
            <div class="text-caption text-grey-7">Vessel Code</div>
            <div class="text-body1">{{ vessel.code }}</div>
          </div>
          <div class="col-12 col-sm-4">
            <div class="text-caption text-grey-7">Type</div>
            <div class="text-body1">{{ vessel.type || 'N/A' }}</div>
          </div>
          <div class="col-12 col-sm-4">
            <div class="text-caption text-grey-7">Total Capacity</div>
            <div class="text-body1">{{ vessel.total_capacity }} passengers</div>
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Accommodations Table -->
    <q-card>
      <q-table
        :rows="accommodations"
        :columns="columns"
        row-key="id"
        :loading="loading"
        flat
        :pagination="{ rowsPerPage: 0 }"
        hide-pagination
      >
        <template #body-cell-class="props">
          <q-td :props="props">
            <div class="row items-center q-gutter-sm">
              <q-badge :style="{ backgroundColor: props.row.accommodation_class?.color_code || '#666' }">
                {{ props.row.accommodation_class?.code }}
              </q-badge>
              <span>{{ props.row.accommodation_class?.name }}</span>
            </div>
          </q-td>
        </template>
        <template #body-cell-price="props">
          <q-td :props="props">
            {{ formatCurrency(props.row.default_price || props.row.accommodation_class?.default_price || 0) }}
          </q-td>
        </template>
        <template #body-cell-actions="props">
          <q-td :props="props">
            <q-btn flat round size="sm" icon="mdi-pencil" color="info" @click="editAccommodation(props.row)">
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
            <span>No accommodations configured. Add one to get started.</span>
          </div>
        </template>
      </q-table>
    </q-card>

    <!-- Add/Edit Dialog -->
    <q-dialog v-model="dialog" persistent>
      <q-card style="width: 400px; max-width: 100%">
        <q-card-section>
          <div class="text-h6">{{ editingAccommodation ? 'Edit Accommodation' : 'Add Accommodation' }}</div>
        </q-card-section>
        <q-card-section class="q-gutter-y-md">
          <q-select
            v-model="accommodationForm.accommodation_class_id"
            :options="availableClasses"
            label="Accommodation Class *"
            outlined
            emit-value
            map-options
            option-value="id"
            option-label="name"
            :rules="[(val) => !!val || 'Class is required']"
          />
          <q-input
            v-model.number="accommodationForm.capacity"
            label="Capacity *"
            outlined
            type="number"
            min="1"
            :rules="[(val) => val > 0 || 'Capacity must be greater than 0']"
          />
          <q-input
            v-model.number="accommodationForm.default_price"
            label="Default Price (optional)"
            outlined
            type="number"
            min="0"
            prefix="PHP"
            hint="Leave empty to use class default price"
          />
          <q-toggle v-model="accommodationForm.has_seat_numbers" label="Has Seat Numbers" />
          <q-input
            v-if="accommodationForm.has_seat_numbers"
            v-model="accommodationForm.seat_prefix"
            label="Seat Prefix"
            outlined
            hint="e.g., 'A' for seats A1, A2, etc."
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn
            color="primary"
            :label="editingAccommodation ? 'Update' : 'Add'"
            @click="saveAccommodation"
            :loading="saving"
          />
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
          Are you sure you want to delete this accommodation configuration?
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn flat label="Delete" color="negative" @click="deleteAccommodation" :loading="deleting" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { operatorService } from '@/services';
import { useNotificationStore } from '@/stores/notification';
import type { Vessel, VesselAccommodation, AccommodationClass } from '@/types';

const route = useRoute();
const router = useRouter();
const notify = useNotificationStore();

const loading = ref(false);
const saving = ref(false);
const deleting = ref(false);
const vessel = ref<Vessel | null>(null);
const accommodations = ref<VesselAccommodation[]>([]);
const allClasses = ref<AccommodationClass[]>([]);
const dialog = ref(false);
const deleteDialog = ref(false);
const editingAccommodation = ref<VesselAccommodation | null>(null);
const accommodationToDelete = ref<VesselAccommodation | null>(null);

const vesselId = computed(() => Number(route.params.id));

const accommodationForm = ref({
  accommodation_class_id: null as number | null,
  capacity: 1,
  default_price: null as number | null,
  has_seat_numbers: false,
  seat_prefix: '',
});

const columns = [
  { name: 'class', label: 'Class', field: 'accommodation_class', align: 'left' as const },
  { name: 'capacity', label: 'Capacity', field: 'capacity', align: 'center' as const },
  { name: 'price', label: 'Default Price', field: 'default_price', align: 'right' as const },
  { name: 'seats', label: 'Seat Numbers', field: 'has_seat_numbers', align: 'center' as const, format: (v: boolean) => v ? 'Yes' : 'No' },
  { name: 'actions', label: 'Actions', field: 'actions', align: 'center' as const },
];

const availableClasses = computed(() => {
  if (editingAccommodation.value) {
    return allClasses.value;
  }
  const usedClassIds = accommodations.value.map((a) => a.accommodation_class_id);
  return allClasses.value.filter((c) => !usedClassIds.includes(c.id));
});

function formatCurrency(amount: number) {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
  }).format(amount);
}

function openAddDialog() {
  editingAccommodation.value = null;
  accommodationForm.value = {
    accommodation_class_id: null,
    capacity: 1,
    default_price: null,
    has_seat_numbers: false,
    seat_prefix: '',
  };
  dialog.value = true;
}

function editAccommodation(accommodation: VesselAccommodation) {
  editingAccommodation.value = accommodation;
  accommodationForm.value = {
    accommodation_class_id: accommodation.accommodation_class_id,
    capacity: accommodation.capacity,
    default_price: accommodation.default_price,
    has_seat_numbers: accommodation.has_seat_numbers,
    seat_prefix: '',
  };
  dialog.value = true;
}

function confirmDelete(accommodation: VesselAccommodation) {
  accommodationToDelete.value = accommodation;
  deleteDialog.value = true;
}

async function saveAccommodation() {
  if (!accommodationForm.value.accommodation_class_id || accommodationForm.value.capacity < 1) {
    return;
  }

  saving.value = true;
  try {
    if (editingAccommodation.value) {
      await operatorService.updateVesselAccommodation(
        vesselId.value,
        editingAccommodation.value.id,
        accommodationForm.value
      );
      notify.success('Accommodation updated successfully');
    } else {
      await operatorService.createVesselAccommodation(vesselId.value, accommodationForm.value);
      notify.success('Accommodation added successfully');
    }
    dialog.value = false;
    await loadVessel();
  } catch (error) {
    notify.apiError(error);
  } finally {
    saving.value = false;
  }
}

async function deleteAccommodation() {
  if (!accommodationToDelete.value) return;

  deleting.value = true;
  try {
    await operatorService.deleteVesselAccommodation(vesselId.value, accommodationToDelete.value.id);
    notify.success('Accommodation deleted successfully');
    deleteDialog.value = false;
    await loadVessel();
  } catch (error) {
    notify.apiError(error);
  } finally {
    deleting.value = false;
  }
}

async function loadVessel() {
  loading.value = true;
  try {
    vessel.value = await operatorService.getVessel(vesselId.value);
    accommodations.value = vessel.value.accommodations || [];
  } catch (error) {
    notify.apiError(error);
    router.push({ name: 'operator-vessels' });
  } finally {
    loading.value = false;
  }
}

async function loadClasses() {
  try {
    allClasses.value = await operatorService.getAccommodationClasses();
  } catch (error) {
    notify.apiError(error);
  }
}

onMounted(async () => {
  await Promise.all([loadVessel(), loadClasses()]);
});
</script>
