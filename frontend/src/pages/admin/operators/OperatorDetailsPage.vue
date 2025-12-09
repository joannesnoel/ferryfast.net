<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="row items-center q-mb-lg">
      <q-btn
        flat
        round
        dense
        icon="mdi-arrow-left"
        class="q-mr-sm"
        @click="goBack"
      />
      <div class="col">
        <div class="row items-center q-gutter-sm">
          <q-avatar v-if="operator?.logo_path" size="48px">
            <img :src="operator.logo_path" :alt="operator.name" />
          </q-avatar>
          <q-avatar v-else color="deep-purple" text-color="white" size="48px">
            {{ operator?.name?.charAt(0)?.toUpperCase() || 'O' }}
          </q-avatar>
          <div>
            <h1 class="text-h4 q-my-none">{{ operator?.name || 'Loading...' }}</h1>
            <div class="text-grey-7">
              <q-badge
                :color="getStatusColor(operator?.status || '')"
                :label="operator?.status || 'unknown'"
                class="text-capitalize q-mr-sm"
              />
              <span class="text-caption">{{ operator?.slug }}</span>
            </div>
          </div>
        </div>
      </div>
      <div class="col-auto q-gutter-sm">
        <q-btn
          outline
          color="primary"
          icon="mdi-pencil"
          label="Edit"
          :to="{ name: 'admin-operator-edit', params: { id: operatorId } }"
        />
        <q-btn-dropdown
          color="grey-7"
          outline
          icon="mdi-dots-vertical"
          label="Actions"
        >
          <q-list>
            <q-item
              v-if="operator?.status !== 'active'"
              clickable
              v-close-popup
              @click="updateStatus('active')"
            >
              <q-item-section avatar>
                <q-icon name="mdi-check-circle" color="positive" />
              </q-item-section>
              <q-item-section>Activate</q-item-section>
            </q-item>
            <q-item
              v-if="operator?.status !== 'suspended'"
              clickable
              v-close-popup
              @click="updateStatus('suspended')"
            >
              <q-item-section avatar>
                <q-icon name="mdi-pause-circle" color="warning" />
              </q-item-section>
              <q-item-section>Suspend</q-item-section>
            </q-item>
            <q-item
              v-if="operator?.status !== 'inactive'"
              clickable
              v-close-popup
              @click="updateStatus('inactive')"
            >
              <q-item-section avatar>
                <q-icon name="mdi-close-circle" color="negative" />
              </q-item-section>
              <q-item-section>Deactivate</q-item-section>
            </q-item>
          </q-list>
        </q-btn-dropdown>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="row justify-center q-py-xl">
      <q-spinner-dots size="50px" color="primary" />
    </div>

    <template v-else>
      <!-- Stats Cards -->
      <div class="row q-col-gutter-md q-mb-lg">
        <div class="col-12 col-sm-6 col-md-3">
          <q-card>
            <q-card-section>
              <div class="row items-center no-wrap">
                <div class="col">
                  <div class="text-grey-7 text-caption">Total Bookings</div>
                  <div class="text-h4 text-weight-bold">{{ stats.bookings.total }}</div>
                  <div class="text-caption text-grey-6">
                    {{ stats.bookings.period }} in period
                  </div>
                </div>
                <q-icon name="mdi-ticket-confirmation" size="48px" color="blue-3" />
              </div>
            </q-card-section>
          </q-card>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <q-card>
            <q-card-section>
              <div class="row items-center no-wrap">
                <div class="col">
                  <div class="text-grey-7 text-caption">Total Revenue</div>
                  <div class="text-h5 text-weight-bold">{{ formatCurrency(stats.revenue.total) }}</div>
                  <div class="text-caption text-grey-6">
                    {{ formatCurrency(stats.revenue.period) }} in period
                  </div>
                </div>
                <q-icon name="mdi-cash-multiple" size="48px" color="green-3" />
              </div>
            </q-card-section>
          </q-card>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <q-card>
            <q-card-section>
              <div class="row items-center no-wrap">
                <div class="col">
                  <div class="text-grey-7 text-caption">Total Passengers</div>
                  <div class="text-h4 text-weight-bold">{{ stats.passengers.total }}</div>
                  <div class="text-caption text-grey-6">
                    {{ stats.passengers.period }} in period
                  </div>
                </div>
                <q-icon name="mdi-account-group" size="48px" color="teal-3" />
              </div>
            </q-card-section>
          </q-card>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <q-card>
            <q-card-section>
              <div class="row items-center no-wrap">
                <div class="col">
                  <div class="text-grey-7 text-caption">Platform Commission</div>
                  <div class="text-h5 text-weight-bold text-warning">
                    {{ formatCurrency(stats.commission.pending) }}
                  </div>
                  <div class="text-caption text-grey-6">
                    {{ formatCurrency(stats.commission.collected) }} collected
                  </div>
                </div>
                <q-icon name="mdi-percent" size="48px" color="orange-3" />
              </div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <!-- Details Section -->
      <div class="row q-col-gutter-md">
        <!-- Left Column: Operator Information -->
        <div class="col-12 col-md-6">
          <q-card>
            <q-card-section>
              <div class="text-h6 q-mb-md">Operator Information</div>
              
              <q-list separator>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Company Name</q-item-label>
                    <q-item-label>{{ operator?.name || '-' }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>URL Slug</q-item-label>
                    <q-item-label>{{ operator?.slug || '-' }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Custom Domain</q-item-label>
                    <q-item-label>{{ operator?.domain || 'Not configured' }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Email</q-item-label>
                    <q-item-label>
                      <a v-if="operator?.email" :href="`mailto:${operator.email}`" class="text-primary">
                        {{ operator.email }}
                      </a>
                      <span v-else class="text-grey-6">Not provided</span>
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Phone</q-item-label>
                    <q-item-label>
                      <a v-if="operator?.phone" :href="`tel:${operator.phone}`" class="text-primary">
                        {{ operator.phone }}
                      </a>
                      <span v-else class="text-grey-6">Not provided</span>
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Created</q-item-label>
                    <q-item-label>{{ formatDate(operator?.created_at) }}</q-item-label>
                  </q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </q-card>

          <!-- Fee Configuration -->
          <q-card class="q-mt-md">
            <q-card-section>
              <div class="row items-center">
                <div class="text-h6">Fee Configuration</div>
                <q-space />
                <q-btn
                  flat
                  dense
                  color="primary"
                  label="Edit"
                  :to="{ name: 'admin-fee-config' }"
                />
              </div>
            </q-card-section>
            <q-card-section class="q-pt-none">
              <q-list separator>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Fee Type</q-item-label>
                    <q-item-label class="text-capitalize">
                      {{ stats.feeConfig?.fee_type || 'Not configured' }}
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item v-if="stats.feeConfig?.fee_type === 'percentage'">
                  <q-item-section>
                    <q-item-label caption>Percentage</q-item-label>
                    <q-item-label>{{ stats.feeConfig.fee_percentage }}%</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item v-if="stats.feeConfig?.fee_type === 'fixed'">
                  <q-item-section>
                    <q-item-label caption>Fixed Amount</q-item-label>
                    <q-item-label>{{ formatCurrency(stats.feeConfig.fee_fixed) }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Minimum Fee</q-item-label>
                    <q-item-label>{{ formatCurrency(stats.feeConfig?.min_fee || 0) }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Maximum Fee</q-item-label>
                    <q-item-label>
                      {{ stats.feeConfig?.max_fee ? formatCurrency(stats.feeConfig.max_fee) : 'No limit' }}
                    </q-item-label>
                  </q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </q-card>
        </div>

        <!-- Right Column: Resources & Activity -->
        <div class="col-12 col-md-6">
          <!-- Resources -->
          <q-card>
            <q-card-section>
              <div class="text-h6 q-mb-md">Resources</div>
              
              <div class="row q-col-gutter-md">
                <div class="col-6">
                  <div class="text-center q-pa-md bg-grey-1 rounded-borders">
                    <q-icon name="mdi-ferry" size="32px" color="blue" />
                    <div class="text-h5 text-weight-bold q-mt-sm">{{ stats.resources.vessels }}</div>
                    <div class="text-caption text-grey-7">Vessels</div>
                  </div>
                </div>
                <div class="col-6">
                  <div class="text-center q-pa-md bg-grey-1 rounded-borders">
                    <q-icon name="mdi-anchor" size="32px" color="teal" />
                    <div class="text-h5 text-weight-bold q-mt-sm">{{ stats.resources.ports }}</div>
                    <div class="text-caption text-grey-7">Ports</div>
                  </div>
                </div>
                <div class="col-6">
                  <div class="text-center q-pa-md bg-grey-1 rounded-borders">
                    <q-icon name="mdi-map-marker-path" size="32px" color="purple" />
                    <div class="text-h5 text-weight-bold q-mt-sm">{{ stats.resources.routes }}</div>
                    <div class="text-caption text-grey-7">Routes</div>
                  </div>
                </div>
                <div class="col-6">
                  <div class="text-center q-pa-md bg-grey-1 rounded-borders">
                    <q-icon name="mdi-calendar-clock" size="32px" color="orange" />
                    <div class="text-h5 text-weight-bold q-mt-sm">{{ stats.resources.schedules }}</div>
                    <div class="text-caption text-grey-7">Active Schedules</div>
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Users -->
          <q-card class="q-mt-md">
            <q-card-section>
              <div class="text-h6 q-mb-md">Users</div>
              
              <div class="row q-col-gutter-md">
                <div class="col-4">
                  <div class="text-center">
                    <div class="text-h5 text-weight-bold">{{ stats.users.owners }}</div>
                    <div class="text-caption text-grey-7">Owners</div>
                  </div>
                </div>
                <div class="col-4">
                  <div class="text-center">
                    <div class="text-h5 text-weight-bold">{{ stats.users.staff }}</div>
                    <div class="text-caption text-grey-7">Staff</div>
                  </div>
                </div>
                <div class="col-4">
                  <div class="text-center">
                    <div class="text-h5 text-weight-bold">{{ stats.users.total }}</div>
                    <div class="text-caption text-grey-7">Total</div>
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Recent Bookings Trend -->
          <q-card class="q-mt-md">
            <q-card-section>
              <div class="text-h6 q-mb-md">Booking Trend (Last 30 Days)</div>
              
              <div v-if="stats.bookingsTrend.length === 0" class="text-center text-grey-6 q-py-md">
                No booking data available
              </div>
              <div v-else class="row items-end" style="height: 150px">
                <div
                  v-for="(day, index) in stats.bookingsTrend"
                  :key="index"
                  class="col text-center"
                >
                  <div
                    class="bg-primary q-mx-xs"
                    :style="{ height: getBarHeight(day.count) + 'px' }"
                  ></div>
                </div>
              </div>
            </q-card-section>
          </q-card>
        </div>
      </div>
    </template>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useQuasar } from 'quasar';
import { adminService } from '@/services/admin.service';
import type { Operator } from '@/types';

const route = useRoute();
const router = useRouter();
const $q = useQuasar();

// State
const loading = ref(true);
const operator = ref<Operator | null>(null);

interface OperatorStats {
  bookings: { total: number; period: number };
  revenue: { total: number; period: number };
  passengers: { total: number; period: number };
  commission: { pending: number; collected: number };
  resources: { vessels: number; ports: number; routes: number; schedules: number };
  users: { owners: number; staff: number; total: number };
  feeConfig: {
    fee_type: string;
    fee_percentage?: number;
    fee_fixed?: number;
    min_fee?: number;
    max_fee?: number;
  } | null;
  bookingsTrend: { date: string; count: number }[];
}

const stats = ref<OperatorStats>({
  bookings: { total: 0, period: 0 },
  revenue: { total: 0, period: 0 },
  passengers: { total: 0, period: 0 },
  commission: { pending: 0, collected: 0 },
  resources: { vessels: 0, ports: 0, routes: 0, schedules: 0 },
  users: { owners: 0, staff: 0, total: 0 },
  feeConfig: null,
  bookingsTrend: [],
});

// Computed
const operatorId = computed(() => Number(route.params.id));

// Methods
async function fetchOperator() {
  loading.value = true;
  try {
    const [operatorData, statsData] = await Promise.all([
      adminService.getOperator(operatorId.value),
      adminService.getOperatorStats(operatorId.value),
    ]);
    
    operator.value = operatorData;
    
    // Map stats data
    const s = statsData as Record<string, unknown>;
    stats.value = {
      bookings: (s.bookings as OperatorStats['bookings']) || { total: 0, period: 0 },
      revenue: (s.revenue as OperatorStats['revenue']) || { total: 0, period: 0 },
      passengers: (s.passengers as OperatorStats['passengers']) || { total: 0, period: 0 },
      commission: (s.commission as OperatorStats['commission']) || { pending: 0, collected: 0 },
      resources: (s.resources as OperatorStats['resources']) || { vessels: 0, ports: 0, routes: 0, schedules: 0 },
      users: (s.users as OperatorStats['users']) || { owners: 0, staff: 0, total: 0 },
      feeConfig: (s.fee_config as OperatorStats['feeConfig']) || null,
      bookingsTrend: (s.bookings_trend as OperatorStats['bookingsTrend']) || [],
    };
  } catch (error) {
    console.error('Failed to fetch operator:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load operator details',
    });
    router.push({ name: 'admin-operators' });
  } finally {
    loading.value = false;
  }
}

async function updateStatus(status: string) {
  try {
    await adminService.updateOperatorStatus(operatorId.value, status);
    $q.notify({
      type: 'positive',
      message: `Operator ${status === 'active' ? 'activated' : status === 'suspended' ? 'suspended' : 'deactivated'} successfully`,
    });
    fetchOperator();
  } catch (error) {
    console.error('Failed to update operator status:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to update operator status',
    });
  }
}

function goBack() {
  router.push({ name: 'admin-operators' });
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

function formatCurrency(value?: number): string {
  if (value === undefined || value === null) return 'PHP 0.00';
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2,
  }).format(value);
}

function formatDate(dateString?: string): string {
  if (!dateString) return '-';
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  });
}

function getBarHeight(value: number): number {
  const max = Math.max(...stats.value.bookingsTrend.map(d => d.count));
  if (max === 0) return 0;
  const height = (value / max) * 130;
  return Math.max(height, 4);
}

onMounted(() => {
  fetchOperator();
});
</script>
