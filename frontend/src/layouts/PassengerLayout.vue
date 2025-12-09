<template>
  <q-layout view="hHh lpR fFf">
    <!-- Header -->
    <q-header elevated class="bg-primary">
      <q-toolbar>
        <q-btn flat dense round icon="menu" aria-label="Menu" @click="toggleLeftDrawer" />

        <q-toolbar-title>
          <router-link to="/" class="text-white text-decoration-none">
            <span class="text-weight-bold">FerryFast</span>
          </router-link>
        </q-toolbar-title>

        <q-space />

        <!-- Auth buttons -->
        <template v-if="!authStore.isAuthenticated">
          <q-btn flat label="Login" :to="{ name: 'login' }" class="q-mr-sm" />
          <q-btn outline label="Register" :to="{ name: 'register' }" />
        </template>
        <template v-else>
          <q-btn flat round icon="mdi-account-circle">
            <q-menu>
              <q-list style="min-width: 200px">
                <q-item-label header>{{ authStore.user?.name }}</q-item-label>
                <q-item clickable v-close-popup :to="{ name: 'passenger-dashboard' }">
                  <q-item-section avatar>
                    <q-icon name="mdi-view-dashboard" />
                  </q-item-section>
                  <q-item-section>Dashboard</q-item-section>
                </q-item>
                <q-item clickable v-close-popup :to="{ name: 'my-bookings' }">
                  <q-item-section avatar>
                    <q-icon name="mdi-ticket-confirmation" />
                  </q-item-section>
                  <q-item-section>My Bookings</q-item-section>
                </q-item>
                <q-item clickable v-close-popup :to="{ name: 'profile' }">
                  <q-item-section avatar>
                    <q-icon name="mdi-account" />
                  </q-item-section>
                  <q-item-section>My Profile</q-item-section>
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
        </template>
      </q-toolbar>
    </q-header>

    <!-- Left Drawer -->
    <q-drawer v-model="leftDrawerOpen" side="left" bordered>
      <q-list>
        <q-item-label header>Navigation</q-item-label>

        <q-item clickable :to="{ name: 'home' }" exact>
          <q-item-section avatar>
            <q-icon name="mdi-home" />
          </q-item-section>
          <q-item-section>Home</q-item-section>
        </q-item>

        <q-item clickable :to="{ name: 'search' }">
          <q-item-section avatar>
            <q-icon name="mdi-magnify" />
          </q-item-section>
          <q-item-section>Search Ferries</q-item-section>
        </q-item>

        <template v-if="authStore.isAuthenticated">
          <q-separator spaced />
          <q-item-label header>My Account</q-item-label>

          <q-item clickable :to="{ name: 'passenger-dashboard' }">
            <q-item-section avatar>
              <q-icon name="mdi-view-dashboard" />
            </q-item-section>
            <q-item-section>Dashboard</q-item-section>
          </q-item>

          <q-item clickable :to="{ name: 'my-bookings' }">
            <q-item-section avatar>
              <q-icon name="mdi-ticket-confirmation" />
            </q-item-section>
            <q-item-section>My Bookings</q-item-section>
          </q-item>

          <q-item clickable :to="{ name: 'profile' }">
            <q-item-section avatar>
              <q-icon name="mdi-account" />
            </q-item-section>
            <q-item-section>My Profile</q-item-section>
          </q-item>
        </template>

        <template v-if="authStore.isOperator">
          <q-separator spaced />
          <q-item clickable :to="{ name: 'operator-dashboard' }">
            <q-item-section avatar>
              <q-icon name="mdi-view-dashboard" />
            </q-item-section>
            <q-item-section>Operator Dashboard</q-item-section>
          </q-item>
        </template>

        <template v-if="authStore.isSuperAdmin">
          <q-separator spaced />
          <q-item clickable :to="{ name: 'admin-dashboard' }">
            <q-item-section avatar>
              <q-icon name="mdi-shield-crown" />
            </q-item-section>
            <q-item-section>Admin Panel</q-item-section>
          </q-item>
        </template>
      </q-list>
    </q-drawer>

    <!-- Page Container -->
    <q-page-container>
      <router-view />
    </q-page-container>

    <!-- Footer -->
    <q-footer class="bg-grey-9 text-white q-pa-md">
      <div class="row items-center justify-center">
        <div class="text-caption">
          &copy; {{ new Date().getFullYear() }} FerryFast. All rights reserved.
        </div>
      </div>
    </q-footer>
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

  const leftDrawerOpen = ref(false);

  function toggleLeftDrawer() {
    leftDrawerOpen.value = !leftDrawerOpen.value;
  }

  async function handleLogout() {
    await authStore.logout();
    notify.success('Logged out successfully');
    router.push({ name: 'home' });
  }
</script>
