<template>
  <q-page class="flex flex-center q-pa-md">
    <div class="text-center">
      <q-icon name="mdi-compass-off-outline" size="96px" color="grey-5" class="q-mb-md" />
      <div class="text-h2 text-weight-bold text-grey-7 q-mb-sm">404</div>
      <h1 class="text-h5 q-mt-none q-mb-md">Page not found</h1>
      <p class="text-body1 text-grey-7 q-mb-lg">
        The page you're looking for doesn't exist, has moved, or you don't have access to it.
      </p>
      <div class="row q-col-gutter-sm justify-center">
        <div class="col-auto">
          <q-btn color="primary" unelevated icon="mdi-home-outline" label="Go home" :to="{ name: 'home' }" />
        </div>
        <div class="col-auto">
          <q-btn outline color="primary" icon="mdi-arrow-left" label="Go back" @click="$router.back()" />
        </div>
      </div>
    </div>
  </q-page>
</template>
