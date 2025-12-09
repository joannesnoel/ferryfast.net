import { createApp } from 'vue';
import { Quasar, Notify, Dialog, Loading, LocalStorage, SessionStorage, Meta } from 'quasar';
import { createPinia } from 'pinia';

import router from './router';
import App from './App.vue';

// Quasar styles
import '@quasar/extras/roboto-font/roboto-font.css';
import '@quasar/extras/material-icons/material-icons.css';
import '@quasar/extras/mdi-v7/mdi-v7.css';
import 'quasar/src/css/index.sass';

// App styles
import './assets/styles/app.scss';

const app = createApp(App);

app.use(createPinia());
app.use(router);

app.use(Quasar, {
  plugins: {
    Notify,
    Dialog,
    Loading,
    LocalStorage,
    SessionStorage,
    Meta,
  },
  config: {
    brand: {
      primary: '#1976D2',
      secondary: '#26A69A',
      accent: '#9C27B0',
      dark: '#1D1D1D',
      positive: '#21BA45',
      negative: '#C10015',
      info: '#31CCEC',
      warning: '#F2C037',
    },
    notify: {
      position: 'top-right',
      timeout: 3000,
    },
  },
});

app.mount('#q-app');
