import axios from 'axios';
import { createApp } from 'vue';
import TelemetryApp from './components/TelemetryApp.vue';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

createApp(TelemetryApp).mount('#app');
