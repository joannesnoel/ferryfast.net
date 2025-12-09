<template>
  <q-page class="flex flex-center">
    <div class="text-center">
      <div class="text-h1 text-weight-thin q-mb-md" style="font-size: 150px; line-height: 1">
        404
      </div>
      <h1 class="text-h4 q-mb-md">Page Not Found</h1>
      <p class="text-body1 text-grey-7 q-mb-lg">
        The page you're looking for doesn't exist or has been moved.
      </p>
      <q-btn color="primary" label="Go Home" :to="{ name: 'home' }" />
    </div>
  </q-page>
</template>
