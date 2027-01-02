
import { createApp } from 'vue';
import AppIcon from './components/AppIcon.vue';
import Register from './Register.vue';

const app = createApp(Register);
app.component('AppIcon', AppIcon);
app.mount('#register-app');
