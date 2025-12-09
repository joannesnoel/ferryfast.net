<template>
  <q-page class="q-pa-md">
    <!-- Header -->
    <div class="row items-center q-mb-lg">
      <div class="col">
        <h1 class="text-h4 q-my-none">Platform Settings</h1>
        <p class="text-grey-7 q-mb-none">Configure global platform settings</p>
      </div>
    </div>

    <!-- Settings Cards -->
    <div class="row q-col-gutter-md">
      <!-- Fee Configuration Link -->
      <div class="col-12 col-md-6 col-lg-4">
        <q-card class="cursor-pointer hover-card" @click="navigateTo('admin-fee-config')">
          <q-card-section>
            <div class="row items-center no-wrap">
              <q-avatar color="primary" text-color="white" size="48px">
                <q-icon name="mdi-percent" />
              </q-avatar>
              <div class="col q-ml-md">
                <div class="text-h6">Fee Configuration</div>
                <div class="text-caption text-grey-7">
                  Manage platform commission rates and settings
                </div>
              </div>
              <q-icon name="mdi-chevron-right" color="grey-5" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Commission Management Link -->
      <div class="col-12 col-md-6 col-lg-4">
        <q-card class="cursor-pointer hover-card" @click="navigateTo('admin-commissions')">
          <q-card-section>
            <div class="row items-center no-wrap">
              <q-avatar color="positive" text-color="white" size="48px">
                <q-icon name="mdi-cash-multiple" />
              </q-avatar>
              <div class="col q-ml-md">
                <div class="text-h6">Commissions</div>
                <div class="text-caption text-grey-7">
                  Track and collect platform commissions
                </div>
              </div>
              <q-icon name="mdi-chevron-right" color="grey-5" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Tenant Management Link -->
      <div class="col-12 col-md-6 col-lg-4">
        <q-card class="cursor-pointer hover-card" @click="navigateTo('admin-tenants')">
          <q-card-section>
            <div class="row items-center no-wrap">
              <q-avatar color="deep-purple" text-color="white" size="48px">
                <q-icon name="mdi-domain" />
              </q-avatar>
              <div class="col q-ml-md">
                <div class="text-h6">Tenants</div>
                <div class="text-caption text-grey-7">
                  Manage ferry operators on the platform
                </div>
              </div>
              <q-icon name="mdi-chevron-right" color="grey-5" size="24px" />
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Platform Information -->
    <q-card class="q-mt-lg">
      <q-card-section>
        <div class="text-h6 q-mb-md">Platform Information</div>
        
        <q-list separator>
          <q-item>
            <q-item-section>
              <q-item-label caption>Platform Name</q-item-label>
              <q-item-label>Ferry Ticketing Platform</q-item-label>
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>
              <q-item-label caption>Version</q-item-label>
              <q-item-label>1.0.0</q-item-label>
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>
              <q-item-label caption>Environment</q-item-label>
              <q-item-label>
                <q-badge :color="isProduction ? 'positive' : 'warning'" :label="environment" />
              </q-item-label>
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>
              <q-item-label caption>API Endpoint</q-item-label>
              <q-item-label class="text-caption">{{ apiEndpoint }}</q-item-label>
            </q-item-section>
          </q-item>
        </q-list>
      </q-card-section>
    </q-card>

    <!-- Coming Soon Section -->
    <q-card class="q-mt-lg">
      <q-card-section>
        <div class="text-h6 q-mb-md">Coming Soon</div>
        <p class="text-grey-7">The following features are planned for future releases:</p>
        
        <div class="row q-col-gutter-md q-mt-sm">
          <div class="col-12 col-md-6">
            <q-card flat bordered>
              <q-card-section>
                <div class="row items-center no-wrap">
                  <q-icon name="mdi-email-outline" size="24px" color="grey-5" class="q-mr-sm" />
                  <div>
                    <div class="text-subtitle2">Email Templates</div>
                    <div class="text-caption text-grey-6">Customize email notifications</div>
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>
          <div class="col-12 col-md-6">
            <q-card flat bordered>
              <q-card-section>
                <div class="row items-center no-wrap">
                  <q-icon name="mdi-bell-outline" size="24px" color="grey-5" class="q-mr-sm" />
                  <div>
                    <div class="text-subtitle2">Notification Settings</div>
                    <div class="text-caption text-grey-6">Configure platform notifications</div>
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>
          <div class="col-12 col-md-6">
            <q-card flat bordered>
              <q-card-section>
                <div class="row items-center no-wrap">
                  <q-icon name="mdi-credit-card-outline" size="24px" color="grey-5" class="q-mr-sm" />
                  <div>
                    <div class="text-subtitle2">Payment Gateways</div>
                    <div class="text-caption text-grey-6">Configure payment processors</div>
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>
          <div class="col-12 col-md-6">
            <q-card flat bordered>
              <q-card-section>
                <div class="row items-center no-wrap">
                  <q-icon name="mdi-shield-outline" size="24px" color="grey-5" class="q-mr-sm" />
                  <div>
                    <div class="text-subtitle2">Security Settings</div>
                    <div class="text-caption text-grey-6">Password policies and 2FA</div>
                  </div>
                </div>
              </q-card-section>
            </q-card>
          </div>
        </div>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useRouter } from 'vue-router';

const router = useRouter();

// Computed
const environment = computed(() => {
  return import.meta.env.MODE || 'development';
});

const isProduction = computed(() => {
  return environment.value === 'production';
});

const apiEndpoint = computed(() => {
  return import.meta.env.VITE_API_URL || 'http://localhost:8080/api/v1';
});

// Methods
function navigateTo(routeName: string) {
  router.push({ name: routeName });
}
</script>

<style scoped>
.hover-card {
  transition: transform 0.2s, box-shadow 0.2s;
}
.hover-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}
</style>
