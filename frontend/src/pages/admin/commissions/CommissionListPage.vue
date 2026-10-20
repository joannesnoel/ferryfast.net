<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="row items-center q-mb-lg">
      <div class="col">
        <h1 class="text-h4 q-my-none">Commission Management</h1>
        <p class="text-grey-7 q-mb-none">Track and collect platform commissions</p>
      </div>
    </div>

    <!-- Summary Cards -->
    <div class="row q-col-gutter-md q-mb-lg">
      <div class="col-12 col-sm-6 col-md-3">
        <q-card>
          <q-card-section>
            <div class="row items-center no-wrap">
              <div class="col">
                <div class="text-grey-7 text-caption">Pending Collection</div>
                <div class="text-h5 text-weight-bold text-warning">
                  {{ formatCurrency(summary.total_pending) }}
                </div>
              </div>
              <q-icon name="mdi-clock-outline" size="40px" color="orange-3" />
            </div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card>
          <q-card-section>
            <div class="row items-center no-wrap">
              <div class="col">
                <div class="text-grey-7 text-caption">Total Collected</div>
                <div class="text-h5 text-weight-bold text-positive">
                  {{ formatCurrency(summary.total_collected) }}
                </div>
              </div>
              <q-icon name="mdi-check-circle" size="40px" color="green-3" />
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- By Operator Summary -->
    <q-card class="q-mb-lg" v-if="summary.by_operator?.length">
      <q-card-section>
        <div class="text-h6 q-mb-md">Pending by Operator</div>
        <div class="row q-col-gutter-md">
          <div
            v-for="operator in summary.by_operator"
            :key="operator.operator_id"
            class="col-12 col-sm-6 col-md-4 col-lg-3"
          >
            <q-card flat bordered>
              <q-card-section class="q-pa-sm">
                <div class="row items-center no-wrap">
                  <q-avatar color="deep-purple" text-color="white" size="32px" class="q-mr-sm">
                    {{ operator.operator_name.charAt(0) }}
                  </q-avatar>
                  <div class="col">
                    <div class="text-weight-medium ellipsis">{{ operator.operator_name }}</div>
                    <div class="text-caption text-warning">{{ formatCurrency(operator.amount) }}</div>
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Filters -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md items-center">
          <div class="col-12 col-sm-6 col-md-3">
            <q-select
              v-model="filters.operator_id"
              :options="operatorOptions"
              label="Operator"
              outlined
              dense
              emit-value
              map-options
              clearable
              @update:model-value="fetchCommissions"
            />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-select
              v-model="filters.status"
              :options="statusOptions"
              label="Status"
              outlined
              dense
              emit-value
              map-options
              clearable
              @update:model-value="fetchCommissions"
            />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-input
              v-model="filters.from_date"
              label="From Date"
              outlined
              dense
              type="date"
              clearable
              @update:model-value="fetchCommissions"
            />
          </div>
          <div class="col-12 col-sm-6 col-md-2">
            <q-input
              v-model="filters.to_date"
              label="To Date"
              outlined
              dense
              type="date"
              clearable
              @update:model-value="fetchCommissions"
            />
          </div>
          <div class="col-auto">
            <q-btn
              flat
              color="primary"
              icon="mdi-refresh"
              label="Refresh"
              @click="fetchAll"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Data Table -->
    <q-card>
      <q-table
        :rows="commissions"
        :columns="columns"
        row-key="id"
        :loading="loading"
        :pagination="pagination"
        :rows-per-page-options="[10, 20, 50]"
        @request="onRequest"
        flat
      >
        <!-- Operator Column -->
        <template #body-cell-operator="props">
          <q-td :props="props">
            <div class="text-weight-medium">{{ props.row.operator?.name || 'N/A' }}</div>
          </q-td>
        </template>

        <!-- Booking Column -->
        <template #body-cell-booking="props">
          <q-td :props="props">
            <div class="text-weight-medium">{{ props.row.booking_reference || props.row.booking?.booking_reference || 'N/A' }}</div>
            <div class="text-caption text-grey-7">
              {{ formatDate(props.row.created_at) }} · {{ props.row.passenger_count }} pax
            </div>
          </q-td>
        </template>

        <!-- Booking Amount Column -->
        <template #body-cell-booking_amount="props">
          <q-td :props="props">
            {{ formatCurrency(props.row.gross_amount) }}
          </q-td>
        </template>

        <!-- Commission Amount Column -->
        <template #body-cell-commission_amount="props">
          <q-td :props="props">
            <span class="text-weight-bold text-primary">
              {{ formatCurrency(props.row.commission_amount) }}
            </span>
          </q-td>
        </template>

        <!-- Rate Column -->
        <template #body-cell-rate="props">
          <q-td :props="props">
            {{ rateLabel(props.row) }}
          </q-td>
        </template>

        <!-- Status Column -->
        <template #body-cell-status="props">
          <q-td :props="props">
            <q-badge :color="getStatusColor(props.row.status)" :label="formatStatus(props.row.status)" />
          </q-td>
        </template>

        <!-- Collected At Column -->
        <template #body-cell-collected_at="props">
          <q-td :props="props">
            <span v-if="props.row.collected_at">
              {{ formatDate(props.row.collected_at) }}
            </span>
            <span v-else class="text-grey-5">-</span>
          </q-td>
        </template>

        <!-- Actions Column -->
        <template #body-cell-actions="props">
          <q-td :props="props">
            <q-btn
              v-if="props.row.status === 'pending'"
              flat
              dense
              color="positive"
              icon="mdi-check"
              label="Collect"
              @click="collectCommission(props.row)"
              :loading="collecting === props.row.id"
            />
            <span v-else class="text-grey-5">Collected</span>
          </q-td>
        </template>

        <!-- Empty State -->
        <template #no-data>
          <div class="full-width column items-center q-py-xl">
            <q-icon name="mdi-cash-clock" size="64px" color="grey-4" />
            <div class="text-h6 text-grey-6 q-mt-md">No commissions found</div>
            <div class="text-caption text-grey-5">
              A commission is recorded each time a booking is paid
            </div>
          </div>
        </template>
      </q-table>
    </q-card>
  </q-page>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue';
import { useQuasar, type QTableColumn, type QTableProps } from 'quasar';

type QTableRequestProps = Parameters<NonNullable<QTableProps['onRequest']>>[0];
import { adminService } from '@/services/admin.service';
import { useFormatters } from '@/composables/useFormatters';
import type { PlatformCommission, Operator } from '@/types';

const $q = useQuasar();

// State
const loading = ref(false);
const collecting = ref<number | null>(null);
const commissions = ref<PlatformCommission[]>([]);
const operators = ref<Operator[]>([]);

interface CommissionSummary {
  total_pending: number;
  total_collected: number;
  by_operator: { operator_id: number; operator_name: string; amount: number }[];
}

const summary = ref<CommissionSummary>({
  total_pending: 0,
  total_collected: 0,
  by_operator: [],
});

const filters = reactive({
  operator_id: null as number | null,
  status: null as string | null,
  from_date: '',
  to_date: '',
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
  { label: 'Pending', value: 'pending' },
  { label: 'Collected', value: 'collected' },
];

const operatorOptions = ref<{ label: string; value: number | null }[]>([
  { label: 'All Operators', value: null },
]);

// Table columns
const columns: QTableColumn[] = [
  {
    name: 'operator',
    label: 'Operator',
    field: 'operator',
    align: 'left',
  },
  {
    name: 'booking',
    label: 'Booking',
    field: 'booking',
    align: 'left',
  },
  {
    name: 'booking_amount',
    label: 'Fare Amount',
    field: 'gross_amount',
    align: 'right',
  },
  {
    name: 'rate',
    label: 'Rate',
    field: 'fee_calculation',
    align: 'center',
  },
  {
    name: 'commission_amount',
    label: 'Commission',
    field: 'commission_amount',
    align: 'right',
  },
  {
    name: 'status',
    label: 'Status',
    field: 'status',
    align: 'center',
  },
  {
    name: 'collected_at',
    label: 'Collected At',
    field: 'collected_at',
    align: 'left',
  },
  {
    name: 'actions',
    label: 'Actions',
    field: 'actions',
    align: 'center',
  },
];

// Fetch functions
async function fetchAll() {
  await Promise.all([
    fetchOperators(),
    fetchCommissions(),
    fetchSummary(),
  ]);
}

async function fetchOperators() {
  try {
    const response = await adminService.getOperators({ per_page: 100 });
    operators.value = response.data;
    operatorOptions.value = [
      { label: 'All Operators', value: null },
      ...response.data.map(t => ({ label: t.name, value: t.id })),
    ];
  } catch (error) {
    console.error('Failed to fetch operators:', error);
  }
}

async function fetchCommissions() {
  loading.value = true;
  try {
    const response = await adminService.getCommissions({
      operator_id: filters.operator_id || undefined,
      status: filters.status || undefined,
      from_date: filters.from_date || undefined,
      to_date: filters.to_date || undefined,
      page: pagination.value.page,
      per_page: pagination.value.rowsPerPage,
    });
    commissions.value = response.data;
    pagination.value.rowsNumber = response.meta?.total ?? response.data.length;
  } catch (error) {
    console.error('Failed to fetch commissions:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load commissions',
    });
  } finally {
    loading.value = false;
  }
}

async function fetchSummary() {
  try {
    const data = await adminService.getCommissionsSummary();
    summary.value = {
      total_pending: data.total_pending ?? 0,
      total_collected: data.total_collected ?? 0,
      by_operator: data.by_operator ?? [],
    };
  } catch (error) {
    console.error('Failed to fetch summary:', error);
  }
}

// Handle table request (pagination, sorting)
function onRequest(props: QTableRequestProps) {
  const { page, rowsPerPage, sortBy, descending } = props.pagination;
  pagination.value.page = page;
  pagination.value.rowsPerPage = rowsPerPage;
  pagination.value.sortBy = sortBy || 'created_at';
  pagination.value.descending = descending;
  fetchCommissions();
}

// Actions
async function collectCommission(commission: PlatformCommission) {
  collecting.value = commission.id;
  try {
    await adminService.collectCommission(commission.id);
    $q.notify({
      type: 'positive',
      message: 'Commission marked as collected',
    });
    await Promise.all([fetchCommissions(), fetchSummary()]);
  } catch (error) {
    console.error('Failed to collect commission:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to collect commission',
    });
  } finally {
    collecting.value = null;
  }
}

// Helpers
const { formatCurrency, formatDate, formatStatus, getStatusColor, toAmount } = useFormatters();

function rateLabel(row: PlatformCommission): string {
  const rate = row.fee_calculation?.rate;
  if (typeof rate === 'number') return `${rate}%`;
  const gross = toAmount(row.gross_amount);
  return gross > 0 ? `${((toAmount(row.commission_amount) / gross) * 100).toFixed(1)}%` : '—';
}

onMounted(() => {
  fetchAll();
});
</script>
