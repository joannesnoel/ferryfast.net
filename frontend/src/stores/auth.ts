import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { LocalStorage } from 'quasar';
import { authService } from '@/services';
import type { User, LoginForm, RegisterForm } from '@/types';

const TOKEN_KEY = 'ferry_auth_token';
const USER_KEY = 'ferry_auth_user';

export const useAuthStore = defineStore('auth', () => {
  // State
  const user = ref<User | null>(null);
  const token = ref<string | null>(null);
  const loading = ref(false);
  const initialized = ref(false);

  // Getters
  const isAuthenticated = computed(() => !!token.value && !!user.value);
  const isSuperAdmin = computed(() => user.value?.role === 'super_admin');
  const isOperator = computed(() =>
    ['owner', 'manager', 'agent', 'accountant'].includes(user.value?.role || '')
  );
  const isPassenger = computed(() => user.value?.role === 'passenger');
  const userRole = computed(() => user.value?.role || null);

  // Actions
  async function initialize() {
    if (initialized.value) return;

    const storedToken = LocalStorage.getItem<string>(TOKEN_KEY);
    const storedUser = LocalStorage.getItem<User>(USER_KEY);

    if (storedToken && storedUser) {
      token.value = storedToken;
      user.value = storedUser;

      // Verify token is still valid. Only drop the session when the API
      // explicitly rejects the token; a network blip should not log users out.
      try {
        const freshUser = await authService.getMe();
        user.value = freshUser;
        LocalStorage.set(USER_KEY, freshUser);
      } catch (error) {
        const status = (error as { response?: { status?: number } })?.response?.status;
        if (status === 401 || status === 403) {
          clearAuth();
        }
      }
    }

    initialized.value = true;
  }

  async function login(form: LoginForm) {
    loading.value = true;
    try {
      const response = await authService.login(form);
      setAuth(response.user, response.token);
      return response.user;
    } finally {
      loading.value = false;
    }
  }

  async function register(form: RegisterForm) {
    loading.value = true;
    try {
      const response = await authService.register(form);
      setAuth(response.user, response.token);
      return response.user;
    } finally {
      loading.value = false;
    }
  }

  async function logout() {
    try {
      if (token.value) {
        await authService.logout();
      }
    } catch {
      // Ignore logout errors
    } finally {
      clearAuth();
    }
  }

  async function refreshUser() {
    if (!token.value) return;

    try {
      const freshUser = await authService.getMe();
      user.value = freshUser;
      LocalStorage.set(USER_KEY, freshUser);
    } catch (error) {
      const status = (error as { response?: { status?: number } })?.response?.status;
      if (status === 401 || status === 403) {
        clearAuth();
      }
    }
  }

  /** Where this user's "home" is after login. */
  function homeRoute(): { name: string } {
    if (isSuperAdmin.value) return { name: 'admin-dashboard' };
    if (isOperator.value) return { name: 'operator-dashboard' };
    return { name: 'home' };
  }

  function setUser(newUser: User) {
    user.value = newUser;
    LocalStorage.set(USER_KEY, newUser);
  }

  function setAuth(newUser: User, newToken: string) {
    user.value = newUser;
    token.value = newToken;
    LocalStorage.set(TOKEN_KEY, newToken);
    LocalStorage.set(USER_KEY, newUser);
  }

  function clearAuth() {
    user.value = null;
    token.value = null;
    LocalStorage.remove(TOKEN_KEY);
    LocalStorage.remove(USER_KEY);
  }

  function hasPermission(permission: string): boolean {
    if (!user.value) return false;
    if (isSuperAdmin.value) return true;
    if (user.value.role === 'owner') return true;
    return user.value.permissions?.includes(permission) || false;
  }

  function hasAnyPermission(permissions: string[]): boolean {
    return permissions.some((p) => hasPermission(p));
  }

  return {
    // State
    user,
    token,
    loading,
    initialized,
    // Getters
    isAuthenticated,
    isSuperAdmin,
    isOperator,
    isPassenger,
    userRole,
    // Actions
    initialize,
    login,
    register,
    logout,
    refreshUser,
    setUser,
    clearAuth,
    homeRoute,
    hasPermission,
    hasAnyPermission,
  };
});
