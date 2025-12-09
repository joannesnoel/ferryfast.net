import { RouteRecordRaw } from 'vue-router';

const passengerRoutes: RouteRecordRaw[] = [
  {
    path: '/',
    component: () => import('@/layouts/PassengerLayout.vue'),
    children: [
      {
        path: '',
        name: 'home',
        component: () => import('@/pages/passenger/HomePage.vue'),
        meta: { title: 'Home' },
      },
      {
        path: 'search',
        name: 'search',
        component: () => import('@/pages/passenger/SearchPage.vue'),
        meta: { title: 'Search Ferries' },
      },
      {
        path: 'schedules',
        name: 'schedules',
        component: () => import('@/pages/passenger/SchedulesPage.vue'),
        meta: { title: 'Available Schedules' },
      },
      {
        path: 'booking',
        name: 'booking',
        redirect: { name: 'booking-accommodation' },
        children: [
          {
            path: 'accommodation',
            name: 'booking-accommodation',
            component: () => import('@/pages/passenger/booking/AccommodationPage.vue'),
            meta: { title: 'Select Accommodation' },
          },
          {
            path: 'passengers',
            name: 'booking-passengers',
            component: () => import('@/pages/passenger/booking/PassengersPage.vue'),
            meta: { title: 'Passenger Details' },
          },
          {
            path: 'review',
            name: 'booking-review',
            component: () => import('@/pages/passenger/booking/ReviewPage.vue'),
            meta: { title: 'Review Booking' },
          },
          {
            path: 'payment',
            name: 'booking-payment',
            component: () => import('@/pages/passenger/booking/PaymentPage.vue'),
            meta: { title: 'Payment' },
          },
          {
            path: 'confirmation/:reference',
            name: 'booking-confirmation',
            component: () => import('@/pages/passenger/booking/ConfirmationPage.vue'),
            meta: { title: 'Booking Confirmed' },
          },
        ],
      },
      {
        path: 'booking/:reference',
        name: 'booking-details',
        component: () => import('@/pages/passenger/BookingDetailsPage.vue'),
        meta: { title: 'Booking Details' },
      },
      {
        path: 'my-bookings',
        name: 'my-bookings',
        component: () => import('@/pages/passenger/MyBookingsPage.vue'),
        meta: { title: 'My Bookings', requiresAuth: true },
      },
      {
        path: 'dashboard',
        name: 'passenger-dashboard',
        component: () => import('@/pages/passenger/DashboardPage.vue'),
        meta: { title: 'Dashboard', requiresAuth: true },
      },
      {
        path: 'profile',
        name: 'profile',
        component: () => import('@/pages/passenger/ProfilePage.vue'),
        meta: { title: 'My Profile', requiresAuth: true },
      },
    ],
  },
  // Auth routes - wrapped in AuthLayout
  {
    path: '/',
    component: () => import('@/layouts/AuthLayout.vue'),
    children: [
      {
        path: 'login',
        name: 'login',
        component: () => import('@/pages/passenger/auth/LoginPage.vue'),
        meta: { title: 'Login', guest: true },
      },
      {
        path: 'register',
        name: 'register',
        component: () => import('@/pages/passenger/auth/RegisterPage.vue'),
        meta: { title: 'Register', guest: true },
      },
      {
        path: 'forgot-password',
        name: 'forgot-password',
        component: () => import('@/pages/passenger/auth/ForgotPasswordPage.vue'),
        meta: { title: 'Forgot Password', guest: true },
      },
      {
        path: 'reset-password',
        name: 'reset-password',
        component: () => import('@/pages/passenger/auth/ResetPasswordPage.vue'),
        meta: { title: 'Reset Password', guest: true },
      },
    ],
  },
];

export default passengerRoutes;
