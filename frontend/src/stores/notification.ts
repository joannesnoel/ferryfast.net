import { defineStore } from 'pinia';
import { Notify, Screen } from 'quasar';
import { getErrorMessage } from '@/services/api';

/** Toasts sit top-center on phones (top-right is clipped there) and top-right on wider screens. */
function position(): 'top' | 'top-right' {
  return Screen.lt.sm ? 'top' : 'top-right';
}

export const useNotificationStore = defineStore('notification', () => {
  function success(message: string, options?: object) {
    Notify.create({
      type: 'positive',
      message,
      position: position(),
      timeout: 3000,
      ...options,
    });
  }

  function error(message: string, options?: object) {
    Notify.create({
      type: 'negative',
      message,
      position: position(),
      timeout: 5000,
      actions: [{ icon: 'mdi-close', color: 'white', round: true, dense: true }],
      ...options,
    });
  }

  function warning(message: string, options?: object) {
    Notify.create({
      type: 'warning',
      message,
      position: position(),
      timeout: 4000,
      ...options,
    });
  }

  function info(message: string, options?: object) {
    Notify.create({
      type: 'info',
      message,
      position: position(),
      timeout: 3000,
      ...options,
    });
  }

  /** Show the most useful message from an API failure (first validation error, then the API message). */
  function apiError(err: unknown, fallback?: string) {
    error(getErrorMessage(err, fallback));
  }

  return {
    success,
    error,
    warning,
    info,
    apiError,
  };
});
