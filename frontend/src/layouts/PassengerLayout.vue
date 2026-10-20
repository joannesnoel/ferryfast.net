<template>
  <q-layout view="hHh lpR fff">
    <!-- Header -->
    <q-header elevated class="bg-primary">
      <q-toolbar>
        <q-btn flat dense round icon="mdi-menu" aria-label="Menu" @click="toggleLeftDrawer" />

        <q-toolbar-title class="row items-center no-wrap">
          <router-link to="/" class="text-white text-decoration-none row items-center no-wrap">
            <q-avatar v-if="operatorLogo" size="28px" class="q-mr-sm bg-white">
              <img :src="operatorLogo" :alt="operatorStore.operatorName || 'Operator'" />
            </q-avatar>
            <q-icon v-else name="mdi-ferry" size="26px" class="q-mr-sm" />
            <span class="text-weight-bold ellipsis">{{ brandName }}</span>
          </router-link>
        </q-toolbar-title>

        <q-space />

        <!-- Auth buttons -->
        <template v-if="!authStore.isAuthenticated">
          <q-btn flat dense label="Sign in" :to="{ name: 'login' }" class="q-mr-xs" />
          <q-btn v-if="$q.screen.gt.xs" outline dense label="Sign up" :to="{ name: 'register' }" />
        </template>
        <template v-else>
          <q-btn flat round icon="mdi-account-circle-outline" aria-label="Account menu">
            <q-menu>
              <q-list style="min-width: 220px">
                <q-item>
                  <q-item-section>
                    <q-item-label class="text-weight-medium">{{ authStore.user?.name }}</q-item-label>
                    <q-item-label caption>{{ authStore.user?.email }}</q-item-label>
                  </q-item-section>
                </q-item>
                <q-separator />
                <q-item v-if="authStore.isPassenger" clickable v-close-popup :to="{ name: 'passenger-dashboard' }">
                  <q-item-section avatar><q-icon name="mdi-view-dashboard-outline" /></q-item-section>
                  <q-item-section>Dashboard</q-item-section>
                </q-item>
                <q-item v-if="authStore.isPassenger" clickable v-close-popup :to="{ name: 'my-bookings' }">
                  <q-item-section avatar><q-icon name="mdi-ticket-confirmation-outline" /></q-item-section>
                  <q-item-section>My Bookings</q-item-section>
                </q-item>
                <q-item clickable v-close-popup :to="{ name: 'profile' }">
                  <q-item-section avatar><q-icon name="mdi-account-outline" /></q-item-section>
                  <q-item-section>My Profile</q-item-section>
                </q-item>
                <q-item v-if="authStore.isOperator" clickable v-close-popup :to="{ name: 'operator-dashboard' }">
                  <q-item-section avatar><q-icon name="mdi-office-building-outline" /></q-item-section>
                  <q-item-section>Operator Dashboard</q-item-section>
                </q-item>
                <q-item v-if="authStore.isSuperAdmin" clickable v-close-popup :to="{ name: 'admin-dashboard' }">
                  <q-item-section avatar><q-icon name="mdi-shield-crown-outline" /></q-item-section>
                  <q-item-section>Admin Panel</q-item-section>
                </q-item>
                <q-separator />
                <q-item clickable v-close-popup @click="handleLogout">
                  <q-item-section avatar><q-icon name="mdi-logout" /></q-item-section>
                  <q-item-section>Sign out</q-item-section>
                </q-item>
              </q-list>
            </q-menu>
          </q-btn>
        </template>
      </q-toolbar>
    </q-header>

    <!-- Left Drawer -->
    <q-drawer v-model="leftDrawerOpen" side="left" bordered :width="260" overlay behavior="mobile">
      <q-list padding>
        <q-item-label header>Navigation</q-item-label>

        <q-item clickable v-close-popup :to="{ name: 'home' }" exact active-class="text-primary">
          <q-item-section avatar><q-icon name="mdi-home-outline" /></q-item-section>
          <q-item-section>Home</q-item-section>
        </q-item>

        <q-item clickable v-close-popup :to="{ name: 'search' }" active-class="text-primary">
          <q-item-section avatar><q-icon name="mdi-magnify" /></q-item-section>
          <q-item-section>Search Ferries</q-item-section>
        </q-item>

        <template v-if="authStore.isAuthenticated">
          <q-separator spaced />
          <q-item-label header>My Account</q-item-label>

          <q-item v-if="authStore.isPassenger" clickable v-close-popup :to="{ name: 'passenger-dashboard' }" active-class="text-primary">
            <q-item-section avatar><q-icon name="mdi-view-dashboard-outline" /></q-item-section>
            <q-item-section>Dashboard</q-item-section>
          </q-item>

          <q-item v-if="authStore.isPassenger" clickable v-close-popup :to="{ name: 'my-bookings' }" active-class="text-primary">
            <q-item-section avatar><q-icon name="mdi-ticket-confirmation-outline" /></q-item-section>
            <q-item-section>My Bookings</q-item-section>
          </q-item>

          <q-item clickable v-close-popup :to="{ name: 'profile' }" active-class="text-primary">
            <q-item-section avatar><q-icon name="mdi-account-outline" /></q-item-section>
            <q-item-section>My Profile</q-item-section>
          </q-item>
        </template>
        <template v-else>
          <q-separator spaced />
          <q-item clickable v-close-popup :to="{ name: 'login' }">
            <q-item-section avatar><q-icon name="mdi-login" /></q-item-section>
            <q-item-section>Sign in</q-item-section>
          </q-item>
          <q-item clickable v-close-popup :to="{ name: 'register' }">
            <q-item-section avatar><q-icon name="mdi-account-plus-outline" /></q-item-section>
            <q-item-section>Create account</q-item-section>
          </q-item>
        </template>

        <template v-if="authStore.isOperator">
          <q-separator spaced />
          <q-item clickable v-close-popup :to="{ name: 'operator-dashboard' }">
            <q-item-section avatar><q-icon name="mdi-office-building-outline" /></q-item-section>
            <q-item-section>Operator Dashboard</q-item-section>
          </q-item>
        </template>

        <template v-if="authStore.isSuperAdmin">
          <q-separator spaced />
          <q-item clickable v-close-popup :to="{ name: 'admin-dashboard' }">
            <q-item-section avatar><q-icon name="mdi-shield-crown-outline" /></q-item-section>
            <q-item-section>Admin Panel</q-item-section>
          </q-item>
        </template>
      </q-list>
    </q-drawer>

    <!-- Page Container -->
    <q-page-container>
      <router-view />
    </q-page-container>

    <!-- Footer (scrolls with the page so it never eats screen space on phones) -->
    <q-footer class="bg-dark text-white q-pa-md">
      <div class="row items-center justify-between q-col-gutter-sm page-narrow">
        <div class="col-12 col-sm-auto text-caption text-center">
          &copy; {{ new Date().getFullYear() }} FerryFast. All rights reserved.
        </div>
        <div v-if="operatorStore.operatorName" class="col-12 col-sm-auto text-caption text-center text-grey-5">
          Tickets sold by {{ operatorStore.operatorName }}
        </div>
      </div>
    </q-footer>
  </q-layout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useQuasar } from 'quasar';
import { useAuthStore } from '@/stores/auth';
import { useOperatorStore } from '@/stores/operator';
import { useNotificationStore } from '@/stores/notification';

const $q = useQuasar();
const router = useRouter();
const authStore = useAuthStore();
const operatorStore = useOperatorStore();
const notify = useNotificationStore();

const leftDrawerOpen = ref(false);

const brandName = computed(() => operatorStore.operatorName || 'FerryFast');
const operatorLogo = computed(() => operatorStore.currentOperator?.logo_path || null);

function toggleLeftDrawer() {
  leftDrawerOpen.value = !leftDrawerOpen.value;
}

async function handleLogout() {
  await authStore.logout();
  notify.success('Signed out');
  router.push({ name: 'home' });
}
</script>
