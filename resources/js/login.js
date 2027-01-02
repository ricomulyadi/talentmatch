
import { createApp } from 'vue';
import AppIcon from './components/AppIcon.vue';
import Login from './Login.vue';

const app = createApp(Login);
app.component('AppIcon', AppIcon);
app.mount('#login-app');
