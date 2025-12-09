import { createRouter, createWebHistory, RouteRecordRaw } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import passengerRoutes from './passenger.routes';
import operatorRoutes from './operator.routes';
import adminRoutes from './admin.routes';

const routes: RouteRecordRaw[] = [
  // Passenger routes (public)
  ...passengerRoutes,

  // Operator routes (operator admin)
  ...operatorRoutes,

  // Super admin routes
  ...adminRoutes,

  // 404
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/pages/ErrorNotFound.vue'),
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(_to, _from, savedPosition) {
    if (savedPosition) {
      return savedPosition;
    } else {
      return { top: 0 };
    }
  },
});

// Navigation guards
router.beforeEach(async (to, _from, next) => {
  const authStore = useAuthStore();

  // Wait for auth to initialize
  if (!authStore.initialized) {
    await authStore.initialize();
  }

  // Check if route requires auth
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return next({
      name: 'login',
      query: { redirect: to.fullPath },
    });
  }

  // Check if route requires specific role
  if (to.meta.roles) {
    const roles = to.meta.roles as string[];
    if (!authStore.user || !roles.includes(authStore.user.role)) {
      return next({ name: 'not-found' });
    }
  }

  // Check if route requires super admin
  if (to.meta.superAdmin && !authStore.isSuperAdmin) {
    return next({ name: 'not-found' });
  }

  // Check if route requires operator
  if (to.meta.operator && !authStore.isOperator) {
    return next({ name: 'not-found' });
  }

  next();
});

export default router;
