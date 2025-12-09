<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="row items-center q-mb-lg">
      <div class="col">
        <h1 class="text-h4 q-my-none">Platform Dashboard</h1>
        <p class="text-grey-7 q-mb-none">Overview of platform performance and statistics</p>
      </div>
      <div class="col-auto">
        <q-select
          v-model="period"
          :options="periodOptions"
          outlined
          dense
          emit-value
          map-options
          style="min-width: 150px"
          @update:model-value="fetchDashboard"
        />
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="row q-col-gutter-md">
      <div v-for="i in 6" :key="i" class="col-12 col-sm-6 col-md-4 col-lg-2">
        <q-skeleton height="120px" />
      </div>
    </div>

    <!-- Stats Cards -->
    <div v-else class="row q-col-gutter-md q-mb-lg">
      <!-- Total Operators -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-2">
        <q-card class="stat-card">
          <q-card-section>
            <div class="row items-center no-wrap">
              <div class="col">
                <div class="text-grey-7 text-caption">Total Operators</div>
                <div class="text-h4 text-weight-bold">{{ stats?.operators.total || 0 }}</div>
                <div class="text-caption text-positive">
                  {{ stats?.operators.active || 0 }} active
                </div>
              </div>
              <q-icon name="mdi-domain" size="48px" color="deep-purple-3" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Total Bookings -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-2">
        <q-card class="stat-card">
          <q-card-section>
            <div class="row items-center no-wrap">
              <div class="col">
                <div class="text-grey-7 text-caption">Bookings</div>
                <div class="text-h4 text-weight-bold">{{ stats?.bookings.total || 0 }}</div>
                <div class="text-caption" :class="getGrowthClass(stats?.bookings.growth)">
                  <q-icon :name="getGrowthIcon(stats?.bookings.growth)" size="xs" />
                  {{ formatGrowth(stats?.bookings.growth) }}
                </div>
              </div>
              <q-icon name="mdi-ticket-confirmation" size="48px" color="blue-3" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Total Passengers -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-2">
        <q-card class="stat-card">
          <q-card-section>
            <div class="row items-center no-wrap">
              <div class="col">
                <div class="text-grey-7 text-caption">Passengers</div>
                <div class="text-h4 text-weight-bold">{{ stats?.passengers.total || 0 }}</div>
                <div class="text-caption text-grey-6">in period</div>
              </div>
              <q-icon name="mdi-account-group" size="48px" color="teal-3" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Platform Revenue -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-2">
        <q-card class="stat-card">
          <q-card-section>
            <div class="row items-center no-wrap">
              <div class="col">
                <div class="text-grey-7 text-caption">Platform Revenue</div>
                <div class="text-h5 text-weight-bold">{{ formatCurrency(stats?.revenue.total) }}</div>
                <div class="text-caption" :class="getGrowthClass(stats?.revenue.growth)">
                  <q-icon :name="getGrowthIcon(stats?.revenue.growth)" size="xs" />
                  {{ formatGrowth(stats?.revenue.growth) }}
                </div>
              </div>
              <q-icon name="mdi-cash-multiple" size="48px" color="green-3" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Pending Commissions -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-2">
        <q-card class="stat-card">
          <q-card-section>
            <div class="row items-center no-wrap">
              <div class="col">
                <div class="text-grey-7 text-caption">Pending</div>
                <div class="text-h5 text-weight-bold text-warning">
                  {{ formatCurrency(stats?.commissions.pending) }}
                </div>
                <div class="text-caption text-grey-6">to collect</div>
              </div>
              <q-icon name="mdi-clock-outline" size="48px" color="orange-3" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Total Users -->
      <div class="col-12 col-sm-6 col-md-4 col-lg-2">
        <q-card class="stat-card">
          <q-card-section>
            <div class="row items-center no-wrap">
              <div class="col">
                <div class="text-grey-7 text-caption">Total Users</div>
                <div class="text-h4 text-weight-bold">{{ stats?.users.total || 0 }}</div>
                <div class="text-caption text-grey-6">
                  {{ stats?.users.passengers || 0 }} passengers
                </div>
              </div>
              <q-icon name="mdi-account-circle" size="48px" color="purple-3" />
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row q-col-gutter-md q-mb-lg">
      <!-- Bookings Trend -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section>
            <div class="text-h6">Bookings Trend</div>
          </q-card-section>
          <q-card-section v-if="charts">
            <div class="chart-container">
              <div v-if="charts.bookings_trend.labels.length === 0" class="text-center text-grey-6 q-py-xl">
                No booking data for selected period
              </div>
              <div v-else class="row items-end" style="height: 200px">
                <div
                  v-for="(count, index) in charts.bookings_trend.bookings"
                  :key="index"
                  class="col text-center"
                >
                  <div
                    class="bg-primary q-mx-xs"
                    :style="{ height: getBarHeight(count, charts.bookings_trend.bookings) + 'px' }"
                  ></div>
                  <div class="text-caption text-grey-7 q-mt-xs">
                    {{ charts.bookings_trend.labels[index] }}
                  </div>
                </div>
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Revenue Trend -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section>
            <div class="text-h6">Revenue Trend</div>
          </q-card-section>
          <q-card-section v-if="charts">
            <div class="chart-container">
              <div v-if="charts.revenue_trend.labels.length === 0" class="text-center text-grey-6 q-py-xl">
                No revenue data for selected period
              </div>
              <div v-else class="row items-end" style="height: 200px">
                <div
                  v-for="(amount, index) in charts.revenue_trend.commission"
                  :key="index"
                  class="col text-center"
                >
                  <div
                    class="bg-positive q-mx-xs"
                    :style="{ height: getBarHeight(amount, charts.revenue_trend.commission) + 'px' }"
                  ></div>
                  <div class="text-caption text-grey-7 q-mt-xs">
                    {{ charts.revenue_trend.labels[index] }}
                  </div>
                </div>
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Bottom Row: Operator Performance & Recent Activity -->
    <div class="row q-col-gutter-md">
      <!-- Operator Performance -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section class="row items-center">
            <div class="text-h6">Top Performing Operators</div>
            <q-space />
            <q-btn flat dense color="primary" label="View All" :to="{ name: 'admin-operators' }" />
          </q-card-section>
          <q-card-section class="q-pt-none">
            <q-list separator>
              <q-item v-for="operator in charts?.operator_performance" :key="operator.id">
                <q-item-section avatar>
                  <q-avatar color="deep-purple" text-color="white" size="40px">
                    {{ operator.name.charAt(0) }}
                  </q-avatar>
                </q-item-section>
                <q-item-section>
                  <q-item-label>{{ operator.name }}</q-item-label>
                  <q-item-label caption>
                    {{ operator.bookings }} bookings
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-item-label class="text-weight-bold text-positive">
                    {{ formatCurrency(operator.commission) }}
                  </q-item-label>
                  <q-item-label caption>commission</q-item-label>
                </q-item-section>
              </q-item>
              <q-item v-if="!charts?.operator_performance?.length">
                <q-item-section class="text-grey-6 text-center">
                  No operator data available
                </q-item-section>
              </q-item>
            </q-list>
          </q-card-section>
        </q-card>
      </div>

      <!-- Recent Bookings -->
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section class="row items-center">
            <div class="text-h6">Recent Bookings</div>
            <q-space />
            <q-btn flat dense color="primary" label="View All" :to="{ name: 'admin-commissions' }" />
          </q-card-section>
          <q-card-section class="q-pt-none">
            <q-list separator>
              <q-item v-for="booking in recentBookings?.slice(0, 5)" :key="booking.id">
                <q-item-section>
                  <q-item-label class="text-weight-medium">
                    {{ booking.reference }}
                  </q-item-label>
                  <q-item-label caption>
                    {{ booking.operator }} - {{ booking.route }}
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-badge
                    :color="getStatusColor(booking.status)"
                    :label="booking.status"
                    class="q-mb-xs"
                  />
                  <q-item-label class="text-caption">
                    {{ booking.passengers }} pax
                  </q-item-label>
                </q-item-section>
              </q-item>
              <q-item v-if="!recentBookings?.length">
                <q-item-section class="text-grey-6 text-center">
                  No recent bookings
                </q-item-section>
              </q-item>
            </q-list>
          </q-card-section>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { adminService, type DashboardStats, type ChartData, type RecentBooking } from '@/services/admin.service';
import { useQuasar } from 'quasar';

const $q = useQuasar();

const loading = ref(true);
const period = ref(30);
const stats = ref<DashboardStats | null>(null);
const charts = ref<ChartData | null>(null);
const recentBookings = ref<RecentBooking[]>([]);

const periodOptions = [
  { label: 'Last 7 days', value: 7 },
  { label: 'Last 30 days', value: 30 },
  { label: 'Last 90 days', value: 90 },
];

async function fetchDashboard() {
  loading.value = true;
  try {
    const data = await adminService.getDashboard(period.value);
    stats.value = data.stats;
    charts.value = data.charts;
    recentBookings.value = data.recent_bookings;
  } catch (error) {
    console.error('Failed to fetch dashboard:', error);
    $q.notify({
      type: 'negative',
      message: 'Failed to load dashboard data',
    });
  } finally {
    loading.value = false;
  }
}

function formatCurrency(value?: number): string {
  if (value === undefined || value === null) return 'PHP 0.00';
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2,
  }).format(value);
}

function formatGrowth(value?: number): string {
  if (value === undefined || value === null || value === 0) return '0%';
  return `${value > 0 ? '+' : ''}${value.toFixed(1)}%`;
}

function getGrowthClass(value?: number): string {
  if (!value) return 'text-grey-6';
  return value > 0 ? 'text-positive' : 'text-negative';
}

function getGrowthIcon(value?: number): string {
  if (!value || value === 0) return 'mdi-minus';
  return value > 0 ? 'mdi-trending-up' : 'mdi-trending-down';
}

function getStatusColor(status: string): string {
  const colors: Record<string, string> = {
    confirmed: 'positive',
    completed: 'positive',
    pending: 'warning',
    cancelled: 'negative',
  };
  return colors[status] || 'grey';
}

function getBarHeight(value: number, data: number[]): number {
  const max = Math.max(...data);
  if (max === 0) return 0;
  const height = (value / max) * 180;
  return Math.max(height, 4); // Minimum height of 4px
}

onMounted(() => {
  fetchDashboard();
});
</script>

<style scoped>
.stat-card {
  transition: transform 0.2s;
}
.stat-card:hover {
  transform: translateY(-2px);
}
.chart-container {
  min-height: 220px;
}
</style>
