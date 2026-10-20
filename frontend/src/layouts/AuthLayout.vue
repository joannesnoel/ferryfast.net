<template>
  <q-layout view="hHh lpR fff">
    <q-header class="bg-primary">
      <q-toolbar>
        <q-btn flat dense round icon="mdi-arrow-left" aria-label="Back to home" to="/" />
        <q-toolbar-title>
          <router-link to="/" class="text-white text-decoration-none row items-center no-wrap inline-flex">
            <q-icon name="mdi-ferry" size="24px" class="q-mr-sm" />
            <span class="text-weight-bold">FerryFast</span>
          </router-link>
        </q-toolbar-title>
      </q-toolbar>
    </q-header>

    <q-page-container>
      <q-page class="flex flex-center auth-page q-pa-md">
        <router-view />
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<script setup lang="ts">
// Minimal layout for auth pages
</script>

<style scoped>
.auth-page {
  background: linear-gradient(160deg, #e8f1fb 0%, #f4f6fa 60%);
}
.inline-flex {
  display: inline-flex;
}
</style>
