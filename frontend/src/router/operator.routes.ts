import { RouteRecordRaw } from 'vue-router';

const operatorRoutes: RouteRecordRaw[] = [
  {
    path: '/manage',
    component: () => import('@/layouts/OperatorLayout.vue'),
    meta: { requiresAuth: true, operator: true },
    children: [
      {
        path: '',
        name: 'operator-dashboard',
        component: () => import('@/pages/operator/DashboardPage.vue'),
        meta: { title: 'Dashboard' },
      },
      // Vessels
      {
        path: 'vessels',
        name: 'operator-vessels',
        component: () => import('@/pages/operator/vessels/VesselListPage.vue'),
        meta: { title: 'Vessels' },
      },
      {
        path: 'vessels/create',
        name: 'operator-vessel-create',
        component: () => import('@/pages/operator/vessels/VesselFormPage.vue'),
        meta: { title: 'Add Vessel' },
      },
      {
        path: 'vessels/:id',
        name: 'operator-vessel-edit',
        component: () => import('@/pages/operator/vessels/VesselFormPage.vue'),
        meta: { title: 'Edit Vessel' },
      },
      {
        path: 'vessels/:id/accommodations',
        name: 'operator-vessel-accommodations',
        component: () => import('@/pages/operator/vessels/VesselAccommodationsPage.vue'),
        meta: { title: 'Vessel Accommodations' },
      },
      // Accommodation Classes
      {
        path: 'accommodation-classes',
        name: 'operator-accommodation-classes',
        component: () => import('@/pages/operator/accommodations/ClassListPage.vue'),
        meta: { title: 'Accommodation Classes' },
      },
      // Ports
      {
        path: 'ports',
        name: 'operator-ports',
        component: () => import('@/pages/operator/ports/PortListPage.vue'),
        meta: { title: 'Ports' },
      },
      {
        path: 'ports/create',
        name: 'operator-port-create',
        component: () => import('@/pages/operator/ports/PortFormPage.vue'),
        meta: { title: 'Add Port' },
      },
      {
        path: 'ports/:id',
        name: 'operator-port-edit',
        component: () => import('@/pages/operator/ports/PortFormPage.vue'),
        meta: { title: 'Edit Port' },
      },
      // Routes
      {
        path: 'routes',
        name: 'operator-routes',
        component: () => import('@/pages/operator/routes/RouteListPage.vue'),
        meta: { title: 'Routes' },
      },
      {
        path: 'routes/create',
        name: 'operator-route-create',
        component: () => import('@/pages/operator/routes/RouteFormPage.vue'),
        meta: { title: 'Add Route' },
      },
      {
        path: 'routes/:id',
        name: 'operator-route-edit',
        component: () => import('@/pages/operator/routes/RouteFormPage.vue'),
        meta: { title: 'Edit Route' },
      },
      // Schedules
      {
        path: 'schedules',
        name: 'operator-schedules',
        component: () => import('@/pages/operator/schedules/ScheduleListPage.vue'),
        meta: { title: 'Schedules' },
      },
      {
        path: 'schedules/create',
        name: 'operator-schedule-create',
        component: () => import('@/pages/operator/schedules/ScheduleFormPage.vue'),
        meta: { title: 'Add Schedule' },
      },
      {
        path: 'schedules/:id',
        name: 'operator-schedule-edit',
        component: () => import('@/pages/operator/schedules/ScheduleFormPage.vue'),
        meta: { title: 'Edit Schedule' },
      },
      {
        path: 'schedules/:id/manifest',
        name: 'operator-schedule-manifest',
        component: () => import('@/pages/operator/schedules/ScheduleManifestPage.vue'),
        meta: { title: 'Passenger Manifest' },
      },
      // Bookings
      {
        path: 'bookings',
        name: 'operator-bookings',
        component: () => import('@/pages/operator/bookings/BookingListPage.vue'),
        meta: { title: 'Bookings' },
      },
      {
        path: 'bookings/:id',
        name: 'operator-booking-details',
        component: () => import('@/pages/operator/bookings/BookingDetailsPage.vue'),
        meta: { title: 'Booking Details' },
      },
      // Check-in
      {
        path: 'check-in',
        name: 'operator-check-in',
        component: () => import('@/pages/operator/check-in/CheckInPage.vue'),
        meta: { title: 'Check-in' },
      },
      // Reports
      {
        path: 'reports',
        name: 'operator-reports',
        component: () => import('@/pages/operator/reports/ReportsPage.vue'),
        meta: { title: 'Reports' },
      },
      // Settings
      {
        path: 'settings',
        name: 'operator-settings',
        component: () => import('@/pages/operator/settings/SettingsPage.vue'),
        meta: { title: 'Settings' },
      },
      {
        path: 'settings/staff',
        name: 'operator-staff',
        component: () => import('@/pages/operator/settings/StaffPage.vue'),
        meta: { title: 'Staff Management' },
      },
    ],
  },
];

export default operatorRoutes;
