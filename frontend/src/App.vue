<template>
  <router-view />
</template>

<script setup lang="ts">
  import { onMounted } from 'vue';
  import { useAuthStore } from '@/stores/auth';

  const authStore = useAuthStore();

  onMounted(async () => {
    // Try to restore auth session on app load
    await authStore.initialize();
  });
</script>
