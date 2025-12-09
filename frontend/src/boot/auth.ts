import { boot } from 'quasar/wrappers';
import { useAuthStore } from '@/stores/auth';
import { useOperatorStore } from '@/stores/operator';

export default boot(async () => {
  const authStore = useAuthStore();
  const operatorStore = useOperatorStore();

  // Initialize tenant detection
  operatorStore.initialize();

  // Initialize auth state
  await authStore.initialize();
});
