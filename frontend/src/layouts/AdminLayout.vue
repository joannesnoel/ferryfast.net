<template>
  <q-layout view="hHh LpR fFf">
    <!-- Header -->
    <q-header elevated class="bg-deep-purple-9">
      <q-toolbar>
        <q-btn flat dense round icon="menu" aria-label="Menu" @click="toggleLeftDrawer" />

        <q-toolbar-title>
          <span class="text-weight-bold">FerryFast</span>
          <span class="text-caption q-ml-sm text-purple-2">Super Admin</span>
        </q-toolbar-title>

        <q-space />

        <!-- User Menu -->
        <q-btn flat round icon="mdi-account-circle">
          <q-menu>
            <q-list style="min-width: 200px">
              <q-item>
                <q-item-section>
                  <q-item-label>{{ authStore.user?.name }}</q-item-label>
                  <q-item-label caption>Super Administrator</q-item-label>
                </q-item-section>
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
          <q-item clickable :to="{ name: 'admin-dashboard' }" exact active-class="bg-deep-purple text-white">
            <q-item-section avatar>
              <q-icon name="mdi-view-dashboard" />
            </q-item-section>
            <q-item-section>Dashboard</q-item-section>
          </q-item>

          <q-separator spaced />
          <q-item-label header>Operator Management</q-item-label>

          <q-item clickable :to="{ name: 'admin-operators' }" active-class="bg-deep-purple text-white">
            <q-item-section avatar>
              <q-icon name="mdi-domain" />
            </q-item-section>
            <q-item-section>Operators</q-item-section>
          </q-item>

          <q-separator spaced />
          <q-item-label header>Revenue</q-item-label>

          <q-item clickable :to="{ name: 'admin-commissions' }" active-class="bg-deep-purple text-white">
            <q-item-section avatar>
              <q-icon name="mdi-cash-multiple" />
            </q-item-section>
            <q-item-section>Commissions</q-item-section>
          </q-item>

          <q-separator spaced />
          <q-item-label header>Configuration</q-item-label>

          <q-item clickable :to="{ name: 'admin-fee-config' }" active-class="bg-deep-purple text-white">
            <q-item-section avatar>
              <q-icon name="mdi-percent" />
            </q-item-section>
            <q-item-section>Fee Configuration</q-item-section>
          </q-item>

          <q-item clickable :to="{ name: 'admin-settings' }" active-class="bg-deep-purple text-white">
            <q-item-section avatar>
              <q-icon name="mdi-cog" />
            </q-item-section>
            <q-item-section>Settings</q-item-section>
          </q-item>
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
  import { ref } from 'vue';
  import { useRouter } from 'vue-router';
  import { useAuthStore } from '@/stores/auth';
  import { useNotificationStore } from '@/stores/notification';

  const router = useRouter();
  const authStore = useAuthStore();
  const notify = useNotificationStore();

  const leftDrawerOpen = ref(true);

  function toggleLeftDrawer() {
    leftDrawerOpen.value = !leftDrawerOpen.value;
  }

  async function handleLogout() {
    await authStore.logout();
    notify.success('Logged out successfully');
    router.push({ name: 'login' });
  }
</script>
