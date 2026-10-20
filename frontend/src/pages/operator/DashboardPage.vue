<template>
  <q-page class="q-pa-md">
    <h1 class="text-h4 q-mb-lg">Dashboard</h1>

    <!-- Stats Cards -->
    <div class="row q-col-gutter-md q-mb-lg">
      <div class="col-12 col-sm-6 col-md-3">
        <q-card class="bg-primary text-white">
          <q-card-section>
            <div class="text-h6">Today's Bookings</div>
            <div class="text-h3">{{ stats.todayBookings }}</div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card class="bg-positive text-white">
          <q-card-section>
            <div class="text-h6">Today's Revenue</div>
            <div class="text-h3">{{ formatCurrency(stats.todayRevenue) }}</div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card class="bg-info text-white">
          <q-card-section>
            <div class="text-h6">Passengers Today</div>
            <div class="text-h3">{{ stats.todayPassengers }}</div>
          </q-card-section>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <q-card class="bg-warning text-white">
          <q-card-section>
            <div class="text-h6">Pending Check-ins</div>
            <div class="text-h3">{{ stats.pendingCheckIns }}</div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="row q-col-gutter-md q-mb-lg">
      <div class="col-12">
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">Quick Actions</div>
            <div class="row q-col-gutter-sm">
              <div class="col-12 col-sm-auto">
                <q-btn color="primary" unelevated icon="mdi-calendar-plus" label="Add Schedule" :to="{ name: 'operator-schedule-create' }" class="full-width" />
              </div>
              <div class="col-12 col-sm-auto">
                <q-btn color="secondary" unelevated icon="mdi-qrcode-scan" label="Check-in" :to="{ name: 'operator-check-in' }" class="full-width" />
              </div>
              <div class="col-12 col-sm-auto">
                <q-btn outline color="primary" icon="mdi-ticket-outline" label="View Bookings" :to="{ name: 'operator-bookings' }" class="full-width" />
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Recent Bookings -->
    <div class="row q-col-gutter-md">
      <div class="col-12 col-md-8">
        <q-card>
          <q-card-section>
            <div class="text-h6">Recent Bookings</div>
          </q-card-section>
          <q-table
            :rows="recentBookings"
            :columns="bookingColumns"
            row-key="id"
            flat
            :loading="loading"
            :pagination="{ rowsPerPage: 5 }"
          >
            <template #body-cell-status="props">
              <q-td :props="props">
                <q-badge :color="getStatusColor(props.value)" :label="formatStatus(props.value)" />
              </q-td>
            </template>
            <template #body-cell-actions="props">
              <q-td :props="props">
                <q-btn flat round size="sm" icon="mdi-eye-outline" :to="{ name: 'operator-booking-details', params: { id: props.row.id } }" aria-label="View booking" />
              </q-td>
            </template>
          </q-table>
        </q-card>
      </div>

      <div class="col-12 col-md-4">
        <q-card>
          <q-card-section>
            <div class="text-h6">Today's Departures</div>
          </q-card-section>
          <q-list separator>
            <q-item v-for="schedule in todaySchedules" :key="schedule.id" clickable :to="{ name: 'operator-schedule-manifest', params: { id: schedule.id } }">
              <q-item-section>
                <q-item-label>{{ schedule.route?.origin_port?.name }} → {{ schedule.route?.destination_port?.name }}</q-item-label>
                <q-item-label caption>{{ formatTime(schedule.departure_time) }} · {{ schedule.vessel?.name }}</q-item-label>
              </q-item-section>
              <q-item-section side>
                <q-badge :color="getStatusColor(schedule.status)" :label="formatStatus(schedule.status)" />
              </q-item-section>
            </q-item>
            <q-item v-if="todaySchedules.length === 0">
              <q-item-section class="text-grey-6">No departures today</q-item-section>
            </q-item>
          </q-list>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
  import { ref, onMounted } from 'vue';
  import { operatorService } from '@/services';
  import { useNotificationStore } from '@/stores/notification';
  import { useFormatters } from '@/composables/useFormatters';
  import type { Booking, Schedule } from '@/types';

  const notify = useNotificationStore();
  const { formatCurrency, formatTime, formatStatus, getStatusColor } = useFormatters();
  const loading = ref(false);

  const stats = ref({
    todayBookings: 0,
    todayRevenue: 0,
    todayPassengers: 0,
    pendingCheckIns: 0,
  });

  const recentBookings = ref<Booking[]>([]);
  const todaySchedules = ref<Schedule[]>([]);

  const bookingColumns = [
    { name: 'booking_reference', label: 'Reference', field: 'booking_reference', align: 'left' as const },
    { name: 'contact_name', label: 'Contact', field: 'contact_name', align: 'left' as const },
    { name: 'total_passengers', label: 'Passengers', field: 'total_passengers', align: 'center' as const },
    { name: 'total_amount', label: 'Amount', field: 'total_amount', format: (v: number) => formatCurrency(v), align: 'right' as const },
    { name: 'status', label: 'Status', field: 'status', align: 'center' as const },
    { name: 'actions', label: '', field: 'actions', align: 'center' as const },
  ];

  onMounted(async () => {
    loading.value = true;
    try {
      const dashboard = await operatorService.getDashboard();
      stats.value = dashboard.stats as typeof stats.value;
      recentBookings.value = dashboard.recentBookings as Booking[];
      todaySchedules.value = dashboard.todaySchedules as Schedule[];
    } catch (error) {
      notify.apiError(error);
    } finally {
      loading.value = false;
    }
  });
</script>
