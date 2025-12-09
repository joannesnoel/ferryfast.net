import { RouteRecordRaw } from 'vue-router';

const adminRoutes: RouteRecordRaw[] = [
  {
    path: '/admin',
    component: () => import('@/layouts/AdminLayout.vue'),
    meta: { requiresAuth: true, superAdmin: true },
    children: [
      {
        path: '',
        name: 'admin-dashboard',
        component: () => import('@/pages/admin/DashboardPage.vue'),
        meta: { title: 'Admin Dashboard' },
      },
      // Operators
      {
        path: 'operators',
        name: 'admin-operators',
        component: () => import('@/pages/admin/operators/OperatorListPage.vue'),
        meta: { title: 'Operators' },
      },
      {
        path: 'operators/create',
        name: 'admin-operator-create',
        component: () => import('@/pages/admin/operators/OperatorFormPage.vue'),
        meta: { title: 'Add Operator' },
      },
      {
        path: 'operators/:id',
        name: 'admin-operator-details',
        component: () => import('@/pages/admin/operators/OperatorDetailsPage.vue'),
        meta: { title: 'Operator Details' },
      },
      {
        path: 'operators/:id/edit',
        name: 'admin-operator-edit',
        component: () => import('@/pages/admin/operators/OperatorFormPage.vue'),
        meta: { title: 'Edit Operator' },
      },
      // Commissions
      {
        path: 'commissions',
        name: 'admin-commissions',
        component: () => import('@/pages/admin/commissions/CommissionListPage.vue'),
        meta: { title: 'Commissions' },
      },
      // Settings
      {
        path: 'settings',
        name: 'admin-settings',
        component: () => import('@/pages/admin/settings/SettingsPage.vue'),
        meta: { title: 'Platform Settings' },
      },
      {
        path: 'settings/fees',
        name: 'admin-fee-config',
        component: () => import('@/pages/admin/settings/FeeConfigPage.vue'),
        meta: { title: 'Fee Configuration' },
      },
    ],
  },
];

export default adminRoutes;
