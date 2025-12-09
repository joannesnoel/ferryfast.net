<template>
  <q-page class="q-pa-md">
    <div class="row items-center q-mb-lg">
      <div class="col">
        <h1 class="text-h4 q-mb-none">Reports & Analytics</h1>
        <p class="text-grey-7 q-mb-none">View business analytics and performance metrics</p>
      </div>
    </div>

    <!-- Date Range Filter -->
    <q-card class="q-mb-md">
      <q-card-section>
        <div class="row q-col-gutter-md items-end">
          <div class="col-12 col-sm-4 col-md-3">
            <q-input v-model="dateFrom" dense outlined type="date" label="From Date" />
          </div>
          <div class="col-12 col-sm-4 col-md-3">
            <q-input v-model="dateTo" dense outlined type="date" label="To Date" />
          </div>
          <div class="col-12 col-sm-4 col-md-3">
            <q-btn-group>
              <q-btn :outline="period !== '7'" label="7 Days" @click="setDateRange(7)" />
              <q-btn :outline="period !== '30'" label="30 Days" @click="setDateRange(30)" />
              <q-btn :outline="period !== '90'" label="90 Days" @click="setDateRange(90)" />
            </q-btn-group>
          </div>
          <div class="col-auto">
            <q-btn color="primary" icon="mdi-refresh" label="Refresh" @click="loadReports" :loading="loading" />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <!-- Loading State -->
    <div v-if="loading && !report" class="text-center q-py-xl">
      <q-spinner-dots size="50px" color="primary" />
      <div class="q-mt-md text-grey-7">Loading reports...</div>
    </div>

    <template v-else-if="report">
      <!-- Summary Stats -->
      <div class="row q-col-gutter-md q-mb-lg">
        <div class="col-12 col-sm-6 col-md-3">
          <q-card class="bg-primary text-white">
            <q-card-section>
              <div class="row items-center">
                <q-icon name="mdi-ticket-confirmation" size="40px" class="q-mr-md" />
                <div>
                  <div class="text-caption">Total Bookings</div>
                  <div class="text-h4">{{ report.summary.total_bookings }}</div>
                </div>
              </div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
          <q-card class="bg-positive text-white">
            <q-card-section>
              <div class="row items-center">
                <q-icon name="mdi-cash-multiple" size="40px" class="q-mr-md" />
                <div>
                  <div class="text-caption">Total Revenue</div>
                  <div class="text-h4">{{ formatCurrency(report.summary.total_revenue) }}</div>
                </div>
              </div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
          <q-card class="bg-info text-white">
            <q-card-section>
              <div class="row items-center">
                <q-icon name="mdi-account-group" size="40px" class="q-mr-md" />
                <div>
                  <div class="text-caption">Total Passengers</div>
                  <div class="text-h4">{{ report.summary.total_passengers }}</div>
                </div>
              </div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
          <q-card class="bg-purple text-white">
            <q-card-section>
              <div class="row items-center">
                <q-icon name="mdi-chart-line" size="40px" class="q-mr-md" />
                <div>
                  <div class="text-caption">Avg. Booking Value</div>
                  <div class="text-h4">{{ formatCurrency(report.summary.avg_booking_value) }}</div>
                </div>
              </div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <!-- Secondary Stats -->
      <div class="row q-col-gutter-md q-mb-lg">
        <div class="col-12 col-sm-4">
          <q-card>
            <q-card-section class="text-center">
              <div class="text-h5 text-warning">{{ report.summary.pending_bookings }}</div>
              <div class="text-caption text-grey">Pending Bookings</div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-sm-4">
          <q-card>
            <q-card-section class="text-center">
              <div class="text-h5 text-negative">{{ report.summary.cancelled_bookings }}</div>
              <div class="text-caption text-grey">Cancelled Bookings</div>
            </q-card-section>
          </q-card>
        </div>
        <div class="col-12 col-sm-4">
          <q-card>
            <q-card-section class="text-center">
              <div class="text-h5">{{ report.summary.total_schedules }}</div>
              <div class="text-caption text-grey">Total Schedules</div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <!-- Charts & Details Row -->
      <div class="row q-col-gutter-md q-mb-lg">
        <!-- Bookings Trend -->
        <div class="col-12 col-md-6">
          <q-card class="full-height">
            <q-card-section>
              <div class="text-h6 q-mb-md">
                <q-icon name="mdi-chart-line" class="q-mr-sm" />
                Bookings Trend
              </div>
              <div v-if="report.bookings_trend.labels.length > 0" class="trend-chart">
                <div class="row items-end q-gutter-xs" style="height: 150px">
                  <div
                    v-for="(value, index) in report.bookings_trend.data"
                    :key="index"
                    class="col bg-primary"
                    :style="{ height: `${getBarHeight(value, report.bookings_trend.data)}%` }"
                  >
                    <q-tooltip>{{ report.bookings_trend.labels[index] }}: {{ value }}</q-tooltip>
                  </div>
                </div>
                <div class="row q-mt-xs">
                  <div class="col text-caption text-grey text-center" v-for="(label, i) in report.bookings_trend.labels.filter((_, j) => j % Math.ceil(report.bookings_trend.labels.length / 7) === 0)" :key="i">
                    {{ label }}
                  </div>
                </div>
              </div>
              <div v-else class="text-center text-grey-5 q-py-lg">No data available</div>
            </q-card-section>
          </q-card>
        </div>

        <!-- Revenue Trend -->
        <div class="col-12 col-md-6">
          <q-card class="full-height">
            <q-card-section>
              <div class="text-h6 q-mb-md">
                <q-icon name="mdi-chart-bar" class="q-mr-sm" />
                Revenue Trend
              </div>
              <div v-if="report.revenue_trend.labels.length > 0" class="trend-chart">
                <div class="row items-end q-gutter-xs" style="height: 150px">
                  <div
                    v-for="(value, index) in report.revenue_trend.data"
                    :key="index"
                    class="col bg-positive"
                    :style="{ height: `${getBarHeight(value, report.revenue_trend.data)}%` }"
                  >
                    <q-tooltip>{{ report.revenue_trend.labels[index] }}: {{ formatCurrency(value) }}</q-tooltip>
                  </div>
                </div>
              </div>
              <div v-else class="text-center text-grey-5 q-py-lg">No data available</div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <!-- Report Sections -->
      <div class="row q-col-gutter-md">
        <!-- Bookings by Status -->
        <div class="col-12 col-md-6">
          <q-card>
            <q-card-section>
              <div class="text-h6 q-mb-md">
                <q-icon name="mdi-clipboard-list" class="q-mr-sm" />
                Bookings by Status
              </div>
              <q-list dense separator>
                <q-item v-for="(count, status) in report.bookings_by_status" :key="status">
                  <q-item-section>
                    <q-badge :color="getStatusColor(status)" class="q-pa-sm text-capitalize">
                      {{ status }}
                    </q-badge>
                  </q-item-section>
                  <q-item-section side>
                    <span class="text-weight-bold">{{ count }}</span>
                  </q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </q-card>
        </div>

        <!-- Top Routes -->
        <div class="col-12 col-md-6">
          <q-card>
            <q-card-section>
              <div class="text-h6 q-mb-md">
                <q-icon name="mdi-map-marker-path" class="q-mr-sm" />
                Top Routes by Passengers
              </div>
              <q-list dense separator>
                <q-item v-for="(route, index) in report.top_routes" :key="index">
                  <q-item-section avatar>
                    <q-avatar color="primary" text-color="white" size="sm">{{ index + 1 }}</q-avatar>
                  </q-item-section>
                  <q-item-section>
                    <q-item-label>{{ route.route }}</q-item-label>
                    <q-item-label caption>{{ route.bookings }} bookings</q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <span class="text-weight-bold">{{ route.passengers }} pax</span>
                  </q-item-section>
                </q-item>
                <q-item v-if="report.top_routes.length === 0">
                  <q-item-section class="text-grey-5">No data available</q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </q-card>
        </div>

        <!-- Revenue by Route -->
        <div class="col-12 col-md-6">
          <q-card>
            <q-card-section>
              <div class="text-h6 q-mb-md">
                <q-icon name="mdi-cash" class="q-mr-sm" />
                Revenue by Route
              </div>
              <q-list dense separator>
                <q-item v-for="(route, index) in report.revenue_by_route" :key="index">
                  <q-item-section>{{ route.route }}</q-item-section>
                  <q-item-section side>
                    <span class="text-weight-bold text-positive">{{ formatCurrency(route.revenue) }}</span>
                  </q-item-section>
                </q-item>
                <q-item v-if="report.revenue_by_route.length === 0">
                  <q-item-section class="text-grey-5">No data available</q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </q-card>
        </div>

        <!-- Passengers by Type -->
        <div class="col-12 col-md-6">
          <q-card>
            <q-card-section>
              <div class="text-h6 q-mb-md">
                <q-icon name="mdi-account-group" class="q-mr-sm" />
                Passengers by Type
              </div>
              <q-list dense separator>
                <q-item>
                  <q-item-section avatar>
                    <q-icon name="mdi-account" color="primary" />
                  </q-item-section>
                  <q-item-section>Adults</q-item-section>
                  <q-item-section side>
                    <span class="text-weight-bold">{{ report.passenger_demographics.by_type.adult || 0 }}</span>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section avatar>
                    <q-icon name="mdi-account-child" color="info" />
                  </q-item-section>
                  <q-item-section>Children</q-item-section>
                  <q-item-section side>
                    <span class="text-weight-bold">{{ report.passenger_demographics.by_type.child || 0 }}</span>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section avatar>
                    <q-icon name="mdi-baby-carriage" color="pink" />
                  </q-item-section>
                  <q-item-section>Infants</q-item-section>
                  <q-item-section side>
                    <span class="text-weight-bold">{{ report.passenger_demographics.by_type.infant || 0 }}</span>
                  </q-item-section>
                </q-item>
                <q-separator />
                <q-item>
                  <q-item-section>
                    <q-item-label class="text-weight-bold">Total</q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <span class="text-weight-bold text-primary">{{ report.passenger_demographics.total }}</span>
                  </q-item-section>
                </q-item>
              </q-list>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <!-- Period Info -->
      <q-card class="q-mt-md">
        <q-card-section class="bg-grey-2">
          <div class="row items-center justify-between">
            <div class="text-caption text-grey-7">
              <q-icon name="mdi-calendar-range" class="q-mr-xs" />
              Report Period: {{ formatDisplayDate(report.period.start_date) }} - {{ formatDisplayDate(report.period.end_date) }}
            </div>
            <div class="text-caption text-grey-7">
              <q-icon name="mdi-clock-outline" class="q-mr-xs" />
              Generated: {{ new Date().toLocaleString() }}
            </div>
          </div>
        </q-card-section>
      </q-card>
    </template>
  </q-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useNotificationStore } from '@/stores/notification';
import { operatorService } from '@/services';
import type { ReportsData } from '@/services/operator.service';

const notify = useNotificationStore();

// State
const loading = ref(false);
const period = ref('30');
const dateFrom = ref(new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0]);
const dateTo = ref(new Date().toISOString().split('T')[0]);
const report = ref<ReportsData | null>(null);

// Helpers
function formatCurrency(amount: number): string {
  return new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount);
}

function formatDisplayDate(dateStr: string): string {
  return new Date(dateStr).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
}

function getStatusColor(status: string): string {
  const colors: Record<string, string> = {
    pending: 'warning',
    confirmed: 'positive',
    cancelled: 'negative',
    completed: 'info',
    expired: 'grey',
  };
  return colors[status] || 'grey';
}

function getBarHeight(value: number, data: number[]): number {
  const max = Math.max(...data, 1);
  return Math.max((value / max) * 100, 5);
}

function setDateRange(days: number) {
  period.value = days.toString();
  const now = new Date();
  dateTo.value = now.toISOString().split('T')[0];
  dateFrom.value = new Date(now.getTime() - days * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
  loadReports();
}

async function loadReports() {
  loading.value = true;
  try {
    report.value = await operatorService.getReports({
      start_date: dateFrom.value,
      end_date: dateTo.value,
    });
  } catch (error) {
    notify.apiError(error);
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  loadReports();
});
</script>

<style lang="scss" scoped>
.trend-chart {
  .col {
    min-width: 8px;
    border-radius: 4px 4px 0 0;
    transition: all 0.2s ease;
    cursor: pointer;
    
    &:hover {
      opacity: 0.8;
    }
  }
}
</style>
