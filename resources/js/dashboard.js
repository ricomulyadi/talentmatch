import './bootstrap';
import { createApp } from 'vue';
import Dashboard from './Dashboard.vue';
import AppIcon from './components/AppIcon.vue';

const root = document.getElementById('dashboard-app');

if (!root) {
    throw new Error('Dashboard element not found.');
}

let currentUser = {};

try {
    currentUser = JSON.parse(root.dataset.user || '{}');
} catch (error) {
    console.error('Failed to read authenticated user:', error);
}

const app = createApp(Dashboard, {
    currentUser
});

// Register icon globally
app.component('AppIcon', AppIcon);

app.mount(root);