<template>
  <q-layout view="lHh LpR fFf">
    <!-- Header -->
    <q-header elevated class="bg-deep-purple-9">
      <q-toolbar>
        <q-btn flat dense round icon="mdi-menu" aria-label="Menu" @click="toggleLeftDrawer" />

        <q-toolbar-title class="row items-center no-wrap">
          <q-icon name="mdi-shield-crown-outline" size="24px" class="q-mr-sm" />
          <div class="column no-wrap">
            <span class="text-weight-bold" style="line-height: 1.2">FerryFast</span>
            <span class="text-caption text-purple-2" style="line-height: 1.2">Platform Admin</span>
          </div>
        </q-toolbar-title>

        <q-space />

        <!-- User Menu -->
        <q-btn flat round icon="mdi-account-circle-outline" aria-label="Account menu">
          <q-menu>
            <q-list style="min-width: 220px">
              <q-item>
                <q-item-section>
                  <q-item-label class="text-weight-medium">{{ authStore.user?.name }}</q-item-label>
                  <q-item-label caption>Super Administrator</q-item-label>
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
          <q-item clickable :to="{ name: 'admin-dashboard' }" exact active-class="nav-active">
            <q-item-section avatar><q-icon name="mdi-view-dashboard-outline" /></q-item-section>
            <q-item-section>Dashboard</q-item-section>
          </q-item>

          <q-separator spaced />
          <q-item-label header>Operators</q-item-label>

          <q-item clickable :to="{ name: 'admin-operators' }" active-class="nav-active">
            <q-item-section avatar><q-icon name="mdi-domain" /></q-item-section>
            <q-item-section>Operators</q-item-section>
          </q-item>

          <q-separator spaced />
          <q-item-label header>Revenue</q-item-label>

          <q-item clickable :to="{ name: 'admin-commissions' }" active-class="nav-active">
            <q-item-section avatar><q-icon name="mdi-cash-multiple" /></q-item-section>
            <q-item-section>Commissions</q-item-section>
          </q-item>

          <q-separator spaced />
          <q-item-label header>Configuration</q-item-label>

          <q-item clickable :to="{ name: 'admin-fee-config' }" active-class="nav-active">
            <q-item-section avatar><q-icon name="mdi-percent-outline" /></q-item-section>
            <q-item-section>Fee Configuration</q-item-section>
          </q-item>

          <q-item clickable :to="{ name: 'admin-settings' }" active-class="nav-active">
            <q-item-section avatar><q-icon name="mdi-cog-outline" /></q-item-section>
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

const leftDrawerOpen = ref(false);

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
  background: rgba(103, 58, 183, 0.12);
  color: #512da8;
  font-weight: 500;
}
</style>
