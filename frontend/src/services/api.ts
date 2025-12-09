import axios, { AxiosInstance, AxiosError, InternalAxiosRequestConfig } from 'axios';
import { useAuthStore } from '@/stores/auth';
import { useOperatorStore } from '@/stores/operator';

const API_URL = import.meta.env.VITE_API_URL;

const api: AxiosInstance = axios.create({
  baseURL: API_URL,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  timeout: 30000,
});

// Request interceptor
api.interceptors.request.use(
  (config: InternalAxiosRequestConfig) => {
    // Add auth token
    const authStore = useAuthStore();
    if (authStore.token) {
      config.headers.Authorization = `Bearer ${authStore.token}`;
    }

    // Add operator header
    const operatorStore = useOperatorStore();
    if (operatorStore.currentOperator) {
      config.headers['X-Operator-ID'] = operatorStore.currentOperator.id;
    } else if (operatorStore.operatorSlug) {
      config.headers['X-Operator-Slug'] = operatorStore.operatorSlug;
    }

    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Response interceptor
api.interceptors.response.use(
  (response) => response,
  async (error: AxiosError) => {
    const authStore = useAuthStore();

    // Handle 401 Unauthorized
    if (error.response?.status === 401) {
      authStore.logout();
      window.location.href = '/login';
    }

    // Handle 403 Forbidden
    if (error.response?.status === 403) {
      console.error('Access denied:', error.response.data);
    }

    // Handle 422 Validation errors
    if (error.response?.status === 422) {
      const data = error.response.data as { errors?: Record<string, string[]> };
      if (data.errors) {
        // Return errors for form handling
        return Promise.reject({ validationErrors: data.errors });
      }
    }

    // Handle 500 Server errors
    if (error.response?.status === 500) {
      console.error('Server error:', error.response.data);
    }

    return Promise.reject(error);
  }
);

export default api;

// Helper function for handling API errors
export function getErrorMessage(error: unknown): string {
  if (axios.isAxiosError(error)) {
    const data = error.response?.data as { message?: string };
    return data?.message || error.message || 'An error occurred';
  }
  if (error instanceof Error) {
    return error.message;
  }
  return 'An unexpected error occurred';
}

// Helper for validation errors
export function getValidationErrors(error: unknown): Record<string, string[]> | null {
  if (typeof error === 'object' && error !== null && 'validationErrors' in error) {
    return (error as { validationErrors: Record<string, string[]> }).validationErrors;
  }
  return null;
}
