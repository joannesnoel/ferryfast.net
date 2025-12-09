<template>
  <q-layout view="hHh lpR fFf">
    <q-header elevated class="bg-primary">
      <q-toolbar>
        <q-btn
          flat
          dense
          round
          icon="directions_boat"
          to="/"
        />
        <q-toolbar-title>
          <router-link to="/" class="text-white" style="text-decoration: none">
            FerryFast
          </router-link>
        </q-toolbar-title>
      </q-toolbar>
    </q-header>

    <q-page-container>
      <q-page class="flex flex-center bg-grey-2">
        <router-view />
      </q-page>
    </q-page-container>
  </q-layout>
</template>

<script setup lang="ts">
// Minimal layout for auth pages
</script>

<style scoped>
.q-page {
  min-height: calc(100vh - 50px);
}
</style>
