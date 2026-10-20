<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="page-header">
      <q-btn flat round dense icon="mdi-arrow-left" aria-label="Back" @click="goBack" />
      <div class="col">
        <div class="row items-center q-gutter-sm no-wrap">
          <q-avatar v-if="operator?.logo_path" size="48px">
            <img :src="operator.logo_path" :alt="operator.name" />
          </q-avatar>
          <q-avatar v-else color="deep-purple" text-color="white" size="48px">
            {{ operator?.name?.charAt(0)?.toUpperCase() || 'O' }}
          </q-avatar>
          <div class="col">
            <h1 class="text-h4 q-my-none ellipsis">{{ operator?.name || 'Loading...' }}</h1>
            <div class="text-grey-7">
              <q-badge :color="getStatusColor(operator?.status)" :label="formatStatus(operator?.status)" class="q-mr-sm" />
              <span class="text-caption">{{ operator?.slug }}</span>
            </div>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-auto row q-gutter-sm">
        <q-btn outline color="primary" icon="mdi-pencil" label="Edit" :to="{ name: 'admin-operator-edit', params: { id: operatorId } }" />
        <q-btn-dropdown color="grey-7" outline icon="mdi-dots-vertical" label="Actions">
          <q-list>
            <q-item v-if="operator?.status !== 'active'" clickable v-close-popup @click="updateStatus('active')">
              <q-item-section avatar><q-icon name="mdi-check-circle-outline" color="positive" /></q-item-section>
              <q-item-section>Activate</q-item-section>
            </q-item>
            <q-item v-if="operator?.status !== 'suspended'" clickable v-close-popup @click="updateStatus('suspended')">
              <q-item-section avatar><q-icon name="mdi-pause-circle-outline" color="warning" /></q-item-section>
              <q-item-section>Suspend</q-item-section>
            </q-item>
            <q-item v-if="operator?.status !== 'inactive'" clickable v-close-popup @click="updateStatus('inactive')">
              <q-item-section avatar><q-icon name="mdi-close-circle-outline" color="negative" /></q-item-section>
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

    <template v-else-if="operator">
      <!-- Period selector -->
      <div class="row items-center q-mb-md q-col-gutter-sm">
        <div class="col text-subtitle2 text-grey-7">Performance over the last {{ period }} days</div>
        <div class="col-auto">
          <q-btn-toggle
            v-model="period"
            :options="[
              { label: '7d', value: 7 },
              { label: '30d', value: 30 },
              { label: '90d', value: 90 },
            ]"
            outline
            dense
            color="primary"
            toggle-color="primary"
            @update:model-value="fetchStats"
          />
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="row q-col-gutter-md q-mb-lg">
        <div class="col-12 col-sm-6 col-md-3">
          <q-card>
            <q-card-section>
              <div class="row items-center no-wrap">
                <div class="col">
                  <div class="text-grey-7 text-caption">Bookings</div>
                  <div class="text-h4 text-weight-bold">{{ stats?.summary.bookings ?? 0 }}</div>
                  <div class="text-caption text-grey-6">{{ operator.counts?.bookings ?? 0 }} all time</div>
                </div>
                <q-icon name="mdi-ticket-confirmation-outline" size="48px" color="blue-3" />
              </div>
            </q-card-section>
          </q-card>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <q-card>
            <q-card-section>
              <div class="row items-center no-wrap">
                <div class="col">
                  <div class="text-grey-7 text-caption">Revenue</div>
                  <div class="text-h5 text-weight-bold">{{ formatCurrency(stats?.summary.revenue) }}</div>
                  <div class="text-caption text-grey-6">gross, in period</div>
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
                  <div class="text-grey-7 text-caption">Passengers</div>
                  <div class="text-h4 text-weight-bold">{{ stats?.summary.passengers ?? 0 }}</div>
                  <div class="text-caption text-grey-6">in period</div>
                </div>
                <q-icon name="mdi-account-group-outline" size="48px" color="teal-3" />
              </div>
            </q-card-section>
          </q-card>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <q-card>
            <q-card-section>
              <div class="row items-center no-wrap">
                <div class="col">
                  <div class="text-grey-7 text-caption">Platform Fees</div>
                  <div class="text-h5 text-weight-bold text-warning">{{ formatCurrency(stats?.summary.platform_fees) }}</div>
                  <div class="text-caption text-grey-6">earned in period</div>
                </div>
                <q-icon name="mdi-percent-outline" size="48px" color="orange-3" />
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
                    <q-item-label>{{ operator.name }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Booking Site</q-item-label>
                    <q-item-label>
                      <a :href="bookingSiteUrl" target="_blank" rel="noopener" class="text-primary">{{ bookingSiteHost }}</a>
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Custom Domain</q-item-label>
                    <q-item-label>{{ operator.domain || 'Not configured' }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Email</q-item-label>
                    <q-item-label>
                      <a v-if="operator.email" :href="`mailto:${operator.email}`" class="text-primary">{{ operator.email }}</a>
                      <span v-else class="text-grey-6">Not provided</span>
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Phone</q-item-label>
                    <q-item-label>
                      <a v-if="operator.phone" :href="`tel:${operator.phone}`" class="text-primary">{{ operator.phone }}</a>
                      <span v-else class="text-grey-6">Not provided</span>
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item v-if="operator.owner">
                  <q-item-section>
                    <q-item-label caption>Owner Account</q-item-label>
                    <q-item-label>{{ operator.owner.name }} · {{ operator.owner.email }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Created</q-item-label>
                    <q-item-label>{{ formatDate(operator.created_at, 'MMMM d, yyyy') }}</q-item-label>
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
                <q-btn flat dense color="primary" label="Edit" :to="{ name: 'admin-fee-config', query: { operator: operatorId } }" />
              </div>
            </q-card-section>
            <q-card-section class="q-pt-none">
              <q-list separator>
                <q-item>
                  <q-item-section>
                    <q-item-label caption>Fee Type</q-item-label>
                    <q-item-label class="text-capitalize">
                      {{ operator.fee_config?.fee_type || 'Platform default' }}
                    </q-item-label>
                  </q-item-section>
                </q-item>
                <q-item v-if="operator.fee_config && operator.fee_config.fee_type !== 'fixed'">
                  <q-item-section>
                    <q-item-label caption>Percentage</q-item-label>
                    <q-item-label>{{ Number(operator.fee_config.percentage_rate || 0) }}%</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item v-if="operator.fee_config && operator.fee_config.fee_type !== 'percentage'">
                  <q-item-section>
                    <q-item-label caption>Fixed Fee</q-item-label>
                    <q-item-label>{{ formatCurrency(operator.fee_config.fixed_fee) }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-item v-if="operator.fee_config?.effective_from">
                  <q-item-section>
                    <q-item-label caption>Effective From</q-item-label>
                    <q-item-label>{{ formatDate(operator.fee_config.effective_from) }}</q-item-label>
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
                <div v-for="item in resourceTiles" :key="item.label" class="col-6">
                  <div class="text-center q-pa-md bg-grey-1 rounded-borders">
                    <q-icon :name="item.icon" size="32px" :color="item.color" />
                    <div class="text-h5 text-weight-bold q-mt-sm">{{ item.value }}</div>
                    <div class="text-caption text-grey-7">{{ item.label }}</div>
                  </div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <!-- Top routes -->
          <q-card class="q-mt-md">
            <q-card-section>
              <div class="text-h6 q-mb-md">Top Routes</div>
              <q-list v-if="stats?.top_routes.length" separator dense>
                <q-item v-for="(r, index) in stats.top_routes" :key="r.id" class="q-px-none">
                  <q-item-section avatar>
                    <q-avatar color="primary" text-color="white" size="sm">{{ index + 1 }}</q-avatar>
                  </q-item-section>
                  <q-item-section>
                    <q-item-label>{{ r.name || `Route #${r.id}` }}</q-item-label>
                    <q-item-label caption>{{ r.bookings }} bookings · {{ r.passengers }} passengers</q-item-label>
                  </q-item-section>
                  <q-item-section side>
                    <span class="text-weight-bold text-positive">{{ formatCurrency(r.revenue) }}</span>
                  </q-item-section>
                </q-item>
              </q-list>
              <div v-else class="text-center text-grey-6 q-py-md">No bookings in this period</div>
            </q-card-section>
          </q-card>

          <!-- Bookings Trend -->
          <q-card class="q-mt-md">
            <q-card-section>
              <div class="text-h6 q-mb-md">Bookings per Day</div>

              <div v-if="!stats?.bookings_by_day.labels.length" class="text-center text-grey-6 q-py-md">
                No booking data available
              </div>
              <div v-else class="row items-end no-wrap" style="height: 150px">
                <div v-for="(count, index) in stats.bookings_by_day.bookings" :key="index" class="col text-center">
                  <div class="bg-primary q-mx-xs rounded-borders" :style="{ height: getBarHeight(count) + 'px' }">
                    <q-tooltip>{{ stats.bookings_by_day.labels[index] }}: {{ count }} booking{{ count === 1 ? '' : 's' }}</q-tooltip>
                  </div>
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
import { adminService, type OperatorStats } from '@/services/admin.service';
import { useNotificationStore } from '@/stores/notification';
import { useFormatters } from '@/composables/useFormatters';
import type { Operator } from '@/types';

const route = useRoute();
const router = useRouter();
const notify = useNotificationStore();
const { formatCurrency, formatDate, formatStatus, getStatusColor } = useFormatters();

// State
const loading = ref(true);
const operator = ref<Operator | null>(null);
const stats = ref<OperatorStats | null>(null);
const period = ref(30);

// Computed
const operatorId = computed(() => Number(route.params.id));

const bookingSiteHost = computed(() => {
  if (!operator.value) return '';
  if (operator.value.domain) return operator.value.domain;
  const base = window.location.hostname.split('.').slice(-2).join('.');
  return `${operator.value.slug}.${base}`;
});

const bookingSiteUrl = computed(() => `${window.location.protocol}//${bookingSiteHost.value}`);

const resourceTiles = computed(() => [
  { label: 'Vessels', icon: 'mdi-ferry', color: 'blue', value: stats.value?.counts.vessels ?? operator.value?.counts?.vessels ?? 0 },
  { label: 'Ports', icon: 'mdi-anchor', color: 'teal', value: stats.value?.counts.ports ?? operator.value?.counts?.ports ?? 0 },
  { label: 'Routes', icon: 'mdi-map-marker-path', color: 'purple', value: stats.value?.counts.routes ?? operator.value?.counts?.routes ?? 0 },
  { label: 'Staff', icon: 'mdi-account-group-outline', color: 'orange', value: stats.value?.counts.staff ?? 0 },
]);

// Methods
async function fetchOperator() {
  loading.value = true;
  try {
    const [operatorData] = await Promise.all([adminService.getOperator(operatorId.value), fetchStats()]);
    operator.value = operatorData;
  } catch (error) {
    notify.apiError(error, 'Failed to load operator details');
    router.push({ name: 'admin-operators' });
  } finally {
    loading.value = false;
  }
}

async function fetchStats() {
  try {
    stats.value = await adminService.getOperatorStats(operatorId.value, period.value);
  } catch (error) {
    notify.apiError(error, 'Failed to load operator statistics');
  }
}

async function updateStatus(status: string) {
  try {
    await adminService.updateOperatorStatus(operatorId.value, status);
    notify.success(`Operator ${status === 'active' ? 'activated' : status === 'suspended' ? 'suspended' : 'deactivated'}`);
    fetchOperator();
  } catch (error) {
    notify.apiError(error, 'Failed to update operator status');
  }
}

function goBack() {
  router.push({ name: 'admin-operators' });
}

function getBarHeight(value: number): number {
  const max = Math.max(...(stats.value?.bookings_by_day.bookings || [0]));
  if (max === 0) return 0;
  return Math.max((value / max) * 130, 4);
}

onMounted(() => {
  fetchOperator();
});
</script>
