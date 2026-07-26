import './bootstrap';
import { createApp } from 'vue';
import { BootstrapVue, IconsPlugin } from 'bootstrap-vue';
import router from './router';

import 'bootstrap/dist/css/bootstrap.css';
import 'bootstrap-vue/dist/bootstrap-vue.css';

import App from './components/App.vue';

const app = createApp(App);
app.use(router);
app.use(BootstrapVue);
app.use(IconsPlugin);
app.mount('#app');
