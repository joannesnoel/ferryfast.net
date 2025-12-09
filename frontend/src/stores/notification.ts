import { defineStore } from 'pinia';
import { Notify } from 'quasar';

export const useNotificationStore = defineStore('notification', () => {
  function success(message: string, options?: object) {
    Notify.create({
      type: 'positive',
      message,
      position: 'top-right',
      timeout: 3000,
      ...options,
    });
  }

  function error(message: string, options?: object) {
    Notify.create({
      type: 'negative',
      message,
      position: 'top-right',
      timeout: 5000,
      ...options,
    });
  }

  function warning(message: string, options?: object) {
    Notify.create({
      type: 'warning',
      message,
      position: 'top-right',
      timeout: 4000,
      ...options,
    });
  }

  function info(message: string, options?: object) {
    Notify.create({
      type: 'info',
      message,
      position: 'top-right',
      timeout: 3000,
      ...options,
    });
  }

  function apiError(err: unknown) {
    let message = 'An error occurred';

    if (err instanceof Error) {
      message = err.message;
    } else if (typeof err === 'object' && err !== null) {
      const errObj = err as { response?: { data?: { message?: string } }; message?: string };
      message = errObj.response?.data?.message || errObj.message || message;
    }

    error(message);
  }

  return {
    success,
    error,
    warning,
    info,
    apiError,
  };
});
