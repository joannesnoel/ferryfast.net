import axios, { AxiosInstance, AxiosError, InternalAxiosRequestConfig } from 'axios';
import { useAuthStore } from '@/stores/auth';
import { useOperatorStore } from '@/stores/operator';

const API_URL = import.meta.env.VITE_API_URL;

export interface ApiErrorData {
  message?: string;
  errors?: Record<string, string[]>;
}

/** An Axios error whose 422 body has been parsed into `validationErrors`. */
export type ApiRequestError = AxiosError<ApiErrorData> & {
  validationErrors?: Record<string, string[]>;
};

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
  async (error: ApiRequestError) => {
    const status = error.response?.status;

    // Session expired or token revoked: clear the stored session and send the
    // user to the login page, remembering where they were. Requests made while
    // logged out (e.g. a bad login attempt) are left alone so the page can show
    // the error itself.
    if (status === 401) {
      const authStore = useAuthStore();
      const isAuthEndpoint = (error.config?.url || '').startsWith('/auth/');
      if (authStore.token && !isAuthEndpoint) {
        authStore.clearAuth();
        const redirect = encodeURIComponent(window.location.pathname + window.location.search);
        window.location.href = `/login?redirect=${redirect}`;
      }
    }

    // Validation errors: expose them on the error object for form handling,
    // while keeping the original response (message, status) intact.
    if (status === 422) {
      const data = error.response?.data;
      if (data?.errors) {
        error.validationErrors = data.errors;
      }
    }

    if (status === 500) {
      console.error('Server error:', error.response?.data);
    }

    return Promise.reject(error);
  }
);

export default api;

// Helper function for handling API errors
export function getErrorMessage(error: unknown, fallback = 'Something went wrong. Please try again.'): string {
  if (axios.isAxiosError<ApiErrorData>(error)) {
    const data = error.response?.data;
    if (data?.errors) {
      const first = Object.values(data.errors).flat()[0];
      if (first) return first;
    }
    if (data?.message) return data.message;
    if (error.code === 'ECONNABORTED') return 'The request timed out. Please check your connection and try again.';
    if (!error.response) return 'Unable to reach the server. Please check your connection.';
    return fallback;
  }
  if (error instanceof Error && error.message) {
    return error.message;
  }
  return fallback;
}

// Helper for validation errors
export function getValidationErrors(error: unknown): Record<string, string[]> | null {
  if (typeof error === 'object' && error !== null && 'validationErrors' in error) {
    return (error as { validationErrors?: Record<string, string[]> }).validationErrors || null;
  }
  return null;
}
