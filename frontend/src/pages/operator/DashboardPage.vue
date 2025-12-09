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
            <div class="row q-gutter-md">
              <q-btn color="primary" icon="mdi-calendar-plus" label="Add Schedule" :to="{ name: 'operator-schedule-create' }" />
              <q-btn color="secondary" icon="mdi-qrcode-scan" label="Check-in" :to="{ name: 'operator-check-in' }" />
              <q-btn outline color="primary" icon="mdi-ticket" label="View Bookings" :to="{ name: 'operator-bookings' }" />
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
                <q-badge :color="getStatusColor(props.value)">
                  {{ props.value }}
                </q-badge>
              </q-td>
            </template>
            <template #body-cell-actions="props">
              <q-td :props="props">
                <q-btn flat round size="sm" icon="mdi-eye" :to="{ name: 'operator-booking-details', params: { id: props.row.id } }" />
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
            <q-item v-for="schedule in todaySchedules" :key="schedule.id">
              <q-item-section>
                <q-item-label>{{ schedule.route?.origin_port?.name }} → {{ schedule.route?.destination_port?.name }}</q-item-label>
                <q-item-label caption>{{ schedule.departure_time }} - {{ schedule.vessel?.name }}</q-item-label>
              </q-item-section>
              <q-item-section side>
                <q-badge :color="schedule.status === 'departed' ? 'grey' : 'primary'">
                  {{ schedule.status }}
                </q-badge>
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
  import type { Booking, Schedule } from '@/types';

  const notify = useNotificationStore();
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

  function formatCurrency(amount: number) {
    return new Intl.NumberFormat('en-PH', {
      style: 'currency',
      currency: 'PHP',
    }).format(amount);
  }

  function getStatusColor(status: string) {
    const colors: Record<string, string> = {
      pending: 'warning',
      confirmed: 'positive',
      cancelled: 'negative',
      completed: 'info',
      expired: 'grey',
    };
    return colors[status] || 'grey';
  }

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
