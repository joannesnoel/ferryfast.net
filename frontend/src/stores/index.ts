import { createPinia } from 'pinia';

const pinia = createPinia();

export default pinia;

export { useAuthStore } from './auth';
export { useOperatorStore } from './operator';
export { useBookingStore } from './booking';
export { useNotificationStore } from './notification';
