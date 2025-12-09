<template>
  <q-layout view="hHh LpR fFf">
    <!-- Header -->
    <q-header elevated class="bg-dark">
      <q-toolbar>
        <q-btn flat dense round icon="menu" aria-label="Menu" @click="toggleLeftDrawer" />

        <q-toolbar-title>
          <span class="text-weight-bold">{{ operatorStore.operatorName || 'Operator' }}</span>
          <span class="text-caption q-ml-sm text-grey-5">{{ isAgent ? 'Ticket Agent' : 'Dashboard' }}</span>
        </q-toolbar-title>

        <q-space />

        <!-- Quick Actions -->
        <q-btn flat round icon="mdi-qrcode-scan" :to="{ name: 'operator-check-in' }">
          <q-tooltip>Check-in</q-tooltip>
        </q-btn>

        <!-- User Menu -->
        <q-btn flat round icon="mdi-account-circle">
          <q-menu>
            <q-list style="min-width: 200px">
              <q-item>
                <q-item-section>
                  <q-item-label>{{ authStore.user?.name }}</q-item-label>
                  <q-item-label caption>{{ authStore.user?.role_label }}</q-item-label>
                </q-item-section>
              </q-item>
              <q-separator />
              <q-item clickable v-close-popup :to="{ name: 'home' }">
                <q-item-section avatar>
                  <q-icon name="mdi-web" />
                </q-item-section>
                <q-item-section>View Public Site</q-item-section>
              </q-item>
              <q-separator />
              <q-item clickable v-close-popup @click="handleLogout">
                <q-item-section avatar>
                  <q-icon name="mdi-logout" />
                </q-item-section>
                <q-item-section>Logout</q-item-section>
              </q-item>
            </q-list>
          </q-menu>
        </q-btn>
      </q-toolbar>
    </q-header>

    <!-- Left Drawer -->
    <q-drawer
      v-model="leftDrawerOpen"
      side="left"
      bordered
      :width="250"
      :breakpoint="1024"
      class="bg-grey-1"
    >
      <q-scroll-area class="fit">
        <q-list padding>
          <!-- Dashboard -->
          <q-item clickable :to="{ name: 'operator-dashboard' }" exact active-class="bg-primary text-white">
            <q-item-section avatar>
              <q-icon name="mdi-view-dashboard" />
            </q-item-section>
            <q-item-section>Dashboard</q-item-section>
          </q-item>

          <!-- Fleet Management - Owner/Manager only -->
          <template v-if="canManageFleet">
            <q-separator spaced />
            <q-item-label header>Fleet Management</q-item-label>

            <q-item clickable :to="{ name: 'operator-vessels' }" active-class="bg-primary text-white">
              <q-item-section avatar>
                <q-icon name="mdi-ferry" />
              </q-item-section>
              <q-item-section>Vessels</q-item-section>
            </q-item>

            <q-item clickable :to="{ name: 'operator-accommodation-classes' }" active-class="bg-primary text-white">
              <q-item-section avatar>
                <q-icon name="mdi-seat" />
              </q-item-section>
              <q-item-section>Accommodation Classes</q-item-section>
            </q-item>
          </template>

          <!-- Routes & Schedules -->
          <template v-if="canManageSchedules">
            <q-separator spaced />
            <q-item-label header>Routes & Schedules</q-item-label>

            <q-item v-if="canManageRoutes" clickable :to="{ name: 'operator-ports' }" active-class="bg-primary text-white">
              <q-item-section avatar>
                <q-icon name="mdi-anchor" />
              </q-item-section>
              <q-item-section>Ports</q-item-section>
            </q-item>

            <q-item v-if="canManageRoutes" clickable :to="{ name: 'operator-routes' }" active-class="bg-primary text-white">
              <q-item-section avatar>
                <q-icon name="mdi-map-marker-path" />
              </q-item-section>
              <q-item-section>Routes</q-item-section>
            </q-item>

            <q-item clickable :to="{ name: 'operator-schedules' }" active-class="bg-primary text-white">
              <q-item-section avatar>
                <q-icon name="mdi-calendar-clock" />
              </q-item-section>
              <q-item-section>Schedules</q-item-section>
            </q-item>
          </template>

          <!-- Operations - All operators -->
          <q-separator spaced />
          <q-item-label header>Operations</q-item-label>

          <q-item clickable :to="{ name: 'operator-bookings' }" active-class="bg-primary text-white">
            <q-item-section avatar>
              <q-icon name="mdi-ticket" />
            </q-item-section>
            <q-item-section>Bookings</q-item-section>
          </q-item>

          <q-item clickable :to="{ name: 'operator-check-in' }" active-class="bg-primary text-white">
            <q-item-section avatar>
              <q-icon name="mdi-qrcode-scan" />
            </q-item-section>
            <q-item-section>Check-in</q-item-section>
          </q-item>

          <!-- Analytics - Owner/Manager/Accountant only -->
          <template v-if="canViewReports">
            <q-separator spaced />
            <q-item-label header>Analytics</q-item-label>

            <q-item clickable :to="{ name: 'operator-reports' }" active-class="bg-primary text-white">
              <q-item-section avatar>
                <q-icon name="mdi-chart-bar" />
              </q-item-section>
              <q-item-section>Reports</q-item-section>
            </q-item>
          </template>

          <!-- Settings - Owner/Manager only -->
          <template v-if="canManageSettings">
            <q-separator spaced />

            <q-item clickable :to="{ name: 'operator-settings' }" active-class="bg-primary text-white">
              <q-item-section avatar>
                <q-icon name="mdi-cog" />
              </q-item-section>
              <q-item-section>Settings</q-item-section>
            </q-item>

            <q-item clickable :to="{ name: 'operator-staff' }" active-class="bg-primary text-white">
              <q-item-section avatar>
                <q-icon name="mdi-account-group" />
              </q-item-section>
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

  const leftDrawerOpen = ref(true);

  // Role checks
  const userRole = computed(() => authStore.user?.role || '');
  const isOwner = computed(() => userRole.value === 'owner');
  const isManager = computed(() => userRole.value === 'manager');
  const isAgent = computed(() => userRole.value === 'agent');
  const isAccountant = computed(() => userRole.value === 'accountant');

  // Permission-based menu visibility
  const canManageFleet = computed(() => 
    isOwner.value || isManager.value || authStore.hasPermission('vessels.manage')
  );

  const canManageRoutes = computed(() => 
    isOwner.value || isManager.value || authStore.hasPermission('routes.manage')
  );

  const canManageSchedules = computed(() => 
    isOwner.value || isManager.value || authStore.hasPermission('schedules.view')
  );

  const canViewReports = computed(() => 
    isOwner.value || isManager.value || isAccountant.value || authStore.hasPermission('reports.view')
  );

  const canManageSettings = computed(() => 
    isOwner.value || isManager.value || authStore.hasPermission('settings.edit')
  );

  function toggleLeftDrawer() {
    leftDrawerOpen.value = !leftDrawerOpen.value;
  }

  async function handleLogout() {
    await authStore.logout();
    notify.success('Logged out successfully');
    router.push({ name: 'login' });
  }
</script>
