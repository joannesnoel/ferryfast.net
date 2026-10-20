<template>
  <q-layout view="lHh LpR fFf">
    <!-- Header -->
    <q-header elevated class="bg-dark">
      <q-toolbar>
        <q-btn flat dense round icon="mdi-menu" aria-label="Menu" @click="toggleLeftDrawer" />

        <q-toolbar-title class="row items-center no-wrap">
          <q-avatar v-if="operatorLogo" size="28px" class="q-mr-sm bg-white">
            <img :src="operatorLogo" :alt="operatorName" />
          </q-avatar>
          <q-icon v-else name="mdi-ferry" size="24px" class="q-mr-sm" />
          <div class="column no-wrap">
            <span class="text-weight-bold ellipsis" style="line-height: 1.2">{{ operatorName }}</span>
            <span class="text-caption text-grey-5" style="line-height: 1.2">{{ isAgent ? 'Ticket Agent' : 'Operator Dashboard' }}</span>
          </div>
        </q-toolbar-title>

        <q-space />

        <!-- Quick Actions -->
        <q-btn flat round icon="mdi-qrcode-scan" :to="{ name: 'operator-check-in' }" aria-label="Check-in">
          <q-tooltip>Check-in</q-tooltip>
        </q-btn>

        <!-- User Menu -->
        <q-btn flat round icon="mdi-account-circle-outline" aria-label="Account menu">
          <q-menu>
            <q-list style="min-width: 220px">
              <q-item>
                <q-item-section>
                  <q-item-label class="text-weight-medium">{{ authStore.user?.name }}</q-item-label>
                  <q-item-label caption>{{ authStore.user?.role_label }}</q-item-label>
                </q-item-section>
              </q-item>
              <q-separator />
              <q-item clickable v-close-popup :to="{ name: 'home' }">
                <q-item-section avatar><q-icon name="mdi-web" /></q-item-section>
                <q-item-section>View public site</q-item-section>
              </q-item>
              <q-item clickable v-close-popup :to="{ name: 'profile' }">
                <q-item-section avatar><q-icon name="mdi-account-outline" /></q-item-section>
                <q-item-section>My profile</q-item-section>
              </q-item>
              <q-separator />
              <q-item clickable v-close-popup @click="handleLogout">
                <q-item-section avatar><q-icon name="mdi-logout" /></q-item-section>
                <q-item-section>Sign out</q-item-section>
              </q-item>
            </q-list>
          </q-menu>
        </q-btn>
      </q-toolbar>
    </q-header>

    <!-- Left Drawer: docked on desktop, overlay on phones -->
    <q-drawer v-model="leftDrawerOpen" show-if-above side="left" bordered :width="250" :breakpoint="1024" class="bg-grey-1">
      <q-scroll-area class="fit">
        <q-list padding>
          <!-- Dashboard -->
          <q-item clickable :to="{ name: 'operator-dashboard' }" exact active-class="nav-active">
            <q-item-section avatar><q-icon name="mdi-view-dashboard-outline" /></q-item-section>
            <q-item-section>Dashboard</q-item-section>
          </q-item>

          <!-- Fleet Management - Owner/Manager only -->
          <template v-if="canManageFleet">
            <q-separator spaced />
            <q-item-label header>Fleet</q-item-label>

            <q-item clickable :to="{ name: 'operator-vessels' }" active-class="nav-active">
              <q-item-section avatar><q-icon name="mdi-ferry" /></q-item-section>
              <q-item-section>Vessels</q-item-section>
            </q-item>

            <q-item clickable :to="{ name: 'operator-accommodation-classes' }" active-class="nav-active">
              <q-item-section avatar><q-icon name="mdi-seat-outline" /></q-item-section>
              <q-item-section>Accommodation Classes</q-item-section>
            </q-item>
          </template>

          <!-- Routes & Schedules -->
          <template v-if="canManageSchedules">
            <q-separator spaced />
            <q-item-label header>Routes &amp; Schedules</q-item-label>

            <q-item v-if="canManageRoutes" clickable :to="{ name: 'operator-ports' }" active-class="nav-active">
              <q-item-section avatar><q-icon name="mdi-anchor" /></q-item-section>
              <q-item-section>Ports</q-item-section>
            </q-item>

            <q-item v-if="canManageRoutes" clickable :to="{ name: 'operator-routes' }" active-class="nav-active">
              <q-item-section avatar><q-icon name="mdi-map-marker-path" /></q-item-section>
              <q-item-section>Routes</q-item-section>
            </q-item>

            <q-item clickable :to="{ name: 'operator-schedules' }" active-class="nav-active">
              <q-item-section avatar><q-icon name="mdi-calendar-clock-outline" /></q-item-section>
              <q-item-section>Schedules</q-item-section>
            </q-item>
          </template>

          <!-- Operations - All operators -->
          <q-separator spaced />
          <q-item-label header>Operations</q-item-label>

          <q-item clickable :to="{ name: 'operator-bookings' }" active-class="nav-active">
            <q-item-section avatar><q-icon name="mdi-ticket-outline" /></q-item-section>
            <q-item-section>Bookings</q-item-section>
          </q-item>

          <q-item clickable :to="{ name: 'operator-check-in' }" active-class="nav-active">
            <q-item-section avatar><q-icon name="mdi-qrcode-scan" /></q-item-section>
            <q-item-section>Check-in</q-item-section>
          </q-item>

          <!-- Analytics - Owner/Manager/Accountant only -->
          <template v-if="canViewReports">
            <q-separator spaced />
            <q-item-label header>Analytics</q-item-label>

            <q-item clickable :to="{ name: 'operator-reports' }" active-class="nav-active">
              <q-item-section avatar><q-icon name="mdi-chart-bar" /></q-item-section>
              <q-item-section>Reports</q-item-section>
            </q-item>
          </template>

          <!-- Settings - Owner/Manager only -->
          <template v-if="canManageSettings">
            <q-separator spaced />
            <q-item-label header>Administration</q-item-label>

            <q-item clickable :to="{ name: 'operator-settings' }" active-class="nav-active">
              <q-item-section avatar><q-icon name="mdi-cog-outline" /></q-item-section>
              <q-item-section>Settings</q-item-section>
            </q-item>

            <q-item clickable :to="{ name: 'operator-staff' }" active-class="nav-active">
              <q-item-section avatar><q-icon name="mdi-account-group-outline" /></q-item-section>
              <q-item-section>Staff</q-item-section>
            </q-item>
          </template>
        </q-list>
      </q-scroll-area>
    </q-drawer>

    <!-- Page Container -->
    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useOperatorStore } from '@/stores/operator';
import { useNotificationStore } from '@/stores/notification';

const router = useRouter();
const authStore = useAuthStore();
const operatorStore = useOperatorStore();
const notify = useNotificationStore();

// `show-if-above` opens it on desktop; phones start with it closed
const leftDrawerOpen = ref(false);

const operatorName = computed(() => authStore.user?.operator?.name || operatorStore.operatorName || 'Operator');
const operatorLogo = computed(() => authStore.user?.operator?.logo_url || operatorStore.currentOperator?.logo_path || null);

// Role checks
const userRole = computed(() => authStore.user?.role || '');
const isOwner = computed(() => userRole.value === 'owner');
const isManager = computed(() => userRole.value === 'manager');
const isAgent = computed(() => userRole.value === 'agent');
const isAccountant = computed(() => userRole.value === 'accountant');

// Permission-based menu visibility
const canManageFleet = computed(() => isOwner.value || isManager.value || authStore.hasPermission('vessels.manage'));

const canManageRoutes = computed(() => isOwner.value || isManager.value || authStore.hasPermission('routes.manage'));

const canManageSchedules = computed(() => isOwner.value || isManager.value || authStore.hasPermission('schedules.view'));

const canViewReports = computed(
  () => isOwner.value || isManager.value || isAccountant.value || authStore.hasPermission('reports.view')
);

const canManageSettings = computed(() => isOwner.value || isManager.value || authStore.hasPermission('settings.edit'));

function toggleLeftDrawer() {
  leftDrawerOpen.value = !leftDrawerOpen.value;
}

async function handleLogout() {
  await authStore.logout();
  notify.success('Signed out');
  router.push({ name: 'login' });
}
</script>

<style lang="scss" scoped>
.nav-active {
  background: rgba(11, 99, 179, 0.1);
  color: var(--q-primary);
  font-weight: 500;
}
</style>
