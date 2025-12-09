import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { LocalStorage } from 'quasar';
import type { Operator } from '@/types';

const OPERATOR_KEY = 'ferry_operator';
const OPERATOR_SLUG_KEY = 'ferry_operator_slug';

export const useOperatorStore = defineStore('operator', () => {
  // State
  const currentOperator = ref<Operator | null>(null);
  const operatorSlug = ref<string | null>(null);
  const loading = ref(false);

  // Getters
  const hasOperator = computed(() => !!currentOperator.value || !!operatorSlug.value);
  const operatorName = computed(() => currentOperator.value?.name || null);
  const operatorId = computed(() => currentOperator.value?.id || null);

  // Actions
  function initialize() {
    const storedOperator = LocalStorage.getItem<Operator>(OPERATOR_KEY);
    const storedSlug = LocalStorage.getItem<string>(OPERATOR_SLUG_KEY);

    if (storedOperator) {
      currentOperator.value = storedOperator;
    }
    if (storedSlug) {
      operatorSlug.value = storedSlug;
    }

    // Try to detect from subdomain
    detectFromSubdomain();
  }

  function detectFromSubdomain() {
    const hostname = window.location.hostname;
    const parts = hostname.split('.');

    // Skip if localhost or IP
    if (hostname === 'localhost' || /^\d+\.\d+\.\d+\.\d+$/.test(hostname)) {
      return;
    }

    // Check for subdomain (e.g., operator.ferryfast.net)
    if (parts.length >= 3) {
      const subdomain = parts[0];
      // Skip common subdomains
      if (!['www', 'api', 'admin', 'app'].includes(subdomain)) {
        operatorSlug.value = subdomain;
        LocalStorage.set(OPERATOR_SLUG_KEY, subdomain);
      }
    }
  }

  function setOperator(operator: Operator) {
    currentOperator.value = operator;
    operatorSlug.value = operator.slug;
    LocalStorage.set(OPERATOR_KEY, operator);
    LocalStorage.set(OPERATOR_SLUG_KEY, operator.slug);
  }

  function setOperatorSlug(slug: string) {
    operatorSlug.value = slug;
    LocalStorage.set(OPERATOR_SLUG_KEY, slug);
  }

  function clearOperator() {
    currentOperator.value = null;
    operatorSlug.value = null;
    LocalStorage.remove(OPERATOR_KEY);
    LocalStorage.remove(OPERATOR_SLUG_KEY);
  }

  return {
    // State
    currentOperator,
    operatorSlug,
    loading,
    // Getters
    hasOperator,
    operatorName,
    operatorId,
    // Actions
    initialize,
    setOperator,
    setOperatorSlug,
    clearOperator,
  };
});
