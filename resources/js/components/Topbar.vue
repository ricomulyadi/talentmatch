
<script setup>
import {
    ref,
    computed,
    onMounted,
    onBeforeUnmount
} from 'vue';

const props = defineProps({
    title: String,
    darkMode: Boolean,
    user: {
        type: Object,
        default: () => ({})
    }
});

const emit = defineEmits([
    'toggle-theme',
    'toggle-sidebar',
    'navigate'
]);

const userInitials = computed(() => {
    const name = (props.user?.name || 'Talent Match').trim();

    return name
        .split(/\s+/)
        .slice(0, 2)
        .map(part => part[0]?.toUpperCase())
        .join('') || 'TM';
});

const notificationRoot = ref(null);
const notificationsOpen = ref(false);
const notifications = ref([]);
const loading = ref(false);
const errorMessage = ref('');

const unreadCount = computed(() =>
    notifications.value.filter(item => !item.read_at).length
);

function formatTime(value) {
    if (!value) return 'Just now';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Just now';

    const seconds = Math.floor((Date.now() - date.getTime()) / 1000);

    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return `${Math.floor(seconds / 60)} minutes ago`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)} hours ago`;

    return `${Math.floor(seconds / 86400)} days ago`;
}

function mapNotification(item) {
    const data = item.data || {};

    return {
        id: item.id,
        title: data.title || 'TalentMatch Update',
        description: data.message || 'There is a new update.',
        icon: data.icon || 'bell',
        type: data.type || 'general',
        actionUrl: data.action_url || null,
        created_at: item.created_at,
        time: formatTime(item.created_at),
        read_at: item.read_at || null
    };
}

async function loadNotifications() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch('/notifications', {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Failed to load notifications.');
        }

        notifications.value = (result.data || []).map(mapNotification);
    } catch (error) {
        errorMessage.value = error.message;
        console.error(error);
    } finally {
        loading.value = false;
    }
}

async function toggleNotifications() {
    notificationsOpen.value = !notificationsOpen.value;

    if (notificationsOpen.value) {
        await loadNotifications();
    }
}


async function markAsRead(id) {
    const item = notifications.value.find(n => n.id === id);

    if (!item) return;

    if (!item.read_at) {
        try {
            const response = await fetch(`/notifications/${id}/read`, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN':
                        document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            });

            if (!response.ok) {
                console.error('Failed to mark notification as read.');
                return;
            }

            item.read_at = new Date().toISOString();
        } catch (error) {
            console.error('Notification update error:', error);
            return;
        }
    }

    notificationsOpen.value = false;

    // Navigate inside the Vue dashboard, not to the JSON endpoint.
    emit('navigate', 'applications');
}

async function markAllAsRead() {
    const response = await fetch('/notifications/read-all', {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        }
    });

    if (!response.ok) return;

    notifications.value.forEach(item => {
        item.read_at = item.read_at || new Date().toISOString();
    });
}

function receiveNotification(notification) {
    const item = mapNotification({
        id: notification.id,
        data: notification,
        created_at: notification.created_at || new Date().toISOString(),
        read_at: null
    });

    notifications.value = [
        item,
        ...notifications.value.filter(n => n.id !== item.id)
    ].slice(0, 30);
}

function handleOutsideClick(event) {
    if (
        notificationsOpen.value &&
        notificationRoot.value &&
        !notificationRoot.value.contains(event.target)
    ) {
        notificationsOpen.value = false;
    }
}

function handleKeydown(event) {
    if (event.key === 'Escape') {
        notificationsOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', handleOutsideClick);
    document.addEventListener('keydown', handleKeydown);

    loadNotifications();

    if (props.user?.id && window.Echo) {
        window.Echo
            .private(`users.${props.user.id}`)
            .notification(receiveNotification);
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleOutsideClick);
    document.removeEventListener('keydown', handleKeydown);

    if (props.user?.id && window.Echo) {
        window.Echo.leave(`users.${props.user.id}`);
    }
});
</script>

<template>
    <header class="topbar">
        <div class="topbar-left">
            <button
                class="mobile-menu"
                type="button"
                aria-label="Open navigation menu"
                @click="$emit('toggle-sidebar')"
            >
                <AppIcon name="menu" :size="20" />
            </button>

            <div>
                <h2>{{ title }}</h2>
                <p>Welcome back! Here's what's happening today.</p>
            </div>
        </div>

        <div class="topbar-actions">
            <div ref="notificationRoot" class="notification-wrapper">
                <button
                    class="notification-btn"
                    type="button"
                    aria-label="Open notifications"
                    aria-controls="recent-notifications"
                    :aria-expanded="notificationsOpen"
                    @click.stop="toggleNotifications"
                >
                    <AppIcon name="bell-ring" :size="20" />
                    <span v-if="unreadCount > 0" class="notification-badge">
                        {{ unreadCount > 9 ? '9+' : unreadCount }}
                    </span>
                </button>

                <Transition name="notification-pop">
                    <section
                        v-if="notificationsOpen"
                        id="recent-notifications"
                        class="notification-panel"
                        aria-label="Recent notifications"
                        @click.stop
                    >
                        <div class="notification-panel-header">
                            <div>
                                <h3>Recent Notifications</h3>
                                <p>
                                    {{ unreadCount > 0
                                        ? `${unreadCount} unread ${unreadCount === 1 ? 'update' : 'updates'}`
                                        : 'You are all caught up' }}
                                </p>
                            </div>

                            <button
                                v-if="unreadCount > 0"
                                class="mark-all-read"
                                type="button"
                                @click="markAllAsRead"
                            >
                                Mark all as read
                            </button>
                        </div>

                        <div v-if="notifications.length" class="notification-list">
                            <button
                                v-for="item in notifications"
                                :key="item.id"
                                class="notification-item"
                                :class="{ unread: !item.read_at }"
                                type="button"
                                @click="markAsRead(item.id)"
                            >
                                <span class="notification-item-icon" :class="item.type">
                                    <AppIcon :name="item.icon" :size="19" />
                                </span>

                                <span class="notification-item-content">
                                    <span class="notification-item-title">{{ item.title }}</span>
                                    <span class="notification-item-description">{{ item.description }}</span>
                                    <span class="notification-item-time">
                                        <AppIcon name="clock" :size="12" />
                                        {{ item.time }}
                                    </span>
                                </span>

                                <span v-if="!item.read_at" class="notification-unread-dot"></span>
                            </button>
                        </div>

                        <div v-else class="notification-empty">
                            <span class="notification-empty-icon">
                                <AppIcon name="bell" :size="23" />
                            </span>
                            <strong>No notifications yet</strong>
                            <p>We'll let you know when something happens.</p>
                        </div>

                        <div class="notification-panel-footer">
                            <span>Showing recent activity</span>
                            <span class="notification-live-indicator">
                                <i></i> Up to date
                            </span>
                        </div>
                    </section>
                </Transition>
            </div>

            <div class="topbar-avatar">{{ userInitials }}</div>
        </div>
    </header>
</template>

<style scoped>
.notification-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.notification-btn {
    position: relative;
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    padding: 0;
    border: 1px solid var(--border);
    border-radius: 11px;
    background: var(--surface);
    color: var(--text);
    cursor: pointer;
    transition: background .2s ease, border-color .2s ease, color .2s ease;
}

.notification-btn:hover,
.notification-btn[aria-expanded="true"] {
    border-color: var(--primary);
    background: var(--soft-blue);
    color: var(--primary);
}

.notification-badge {
    position: absolute;
    top: -6px;
    right: -6px;
    display: grid;
    place-items: center;
    min-width: 19px;
    height: 19px;
    padding: 0 5px;
    border: 2px solid var(--surface);
    border-radius: 20px;
    background: #E65363;
    color: #FFFFFF;
    font-size: 10px;
    font-weight: 800;
    line-height: 1;
}

.notification-panel {
    position: absolute;
    z-index: 100;
    top: calc(100% + 13px);
    right: 0;
    width: 390px;
    max-width: calc(100vw - 28px);
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 15px;
    background: var(--surface);
    color: var(--text);
    box-shadow: 0 18px 48px rgba(15, 23, 42, .18);
}

.notification-panel-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 19px 19px 16px;
    border-bottom: 1px solid var(--border);
}

.notification-panel-header h3 {
    margin: 0 0 5px;
    color: var(--text);
    font-size: 15px;
    font-weight: 750;
}

.notification-panel-header p {
    margin: 0;
    color: var(--muted);
    font-size: 11px;
}

.mark-all-read {
    padding: 5px 0;
    border: 0;
    background: transparent;
    color: var(--primary);
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
}

.mark-all-read:hover {
    text-decoration: underline;
}

.notification-list {
    max-height: 390px;
    overflow-y: auto;
}

.notification-item {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    width: 100%;
    padding: 15px 17px;
    border: 0;
    border-bottom: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    text-align: left;
    cursor: pointer;
    transition: background .18s ease;
}

.notification-item:last-child {
    border-bottom: 0;
}

.notification-item:hover {
    background: var(--bg);
}

.notification-item.unread {
    background: var(--soft-blue);
}

.notification-item.unread:hover {
    filter: brightness(.98);
}

.notification-item-icon {
    display: grid;
    place-items: center;
    width: 39px;
    height: 39px;
    flex: 0 0 39px;
    border-radius: 11px;
    background: var(--bg);
    color: var(--primary);
}

.notification-item-icon.match {
    background: #EAF2FF;
    color: #3479C9;
}

.notification-item-icon.message {
    background: #E9F8F1;
    color: #259765;
}

.notification-item-icon.profile {
    background: #F1ECFF;
    color: #8058C9;
}

.notification-item-icon.opportunity {
    background: #FFF2E5;
    color: #D18A36;
}

.notification-item-content {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}

.notification-item-title {
    color: var(--text);
    font-size: 11px;
    font-weight: 750;
    line-height: 1.4;
}

.notification-item-description {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.55;
}

.notification-item-time {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-top: 2px;
    color: var(--muted);
    font-size: 9px;
}

.notification-unread-dot {
    width: 7px;
    height: 7px;
    flex: 0 0 7px;
    margin-top: 5px;
    border-radius: 50%;
    background: var(--primary);
}

.notification-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 32px 20px;
    text-align: center;
}

.notification-empty-icon {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    margin-bottom: 12px;
    border-radius: 14px;
    background: var(--soft-blue);
    color: var(--primary);
}

.notification-empty strong {
    font-size: 12px;
}

.notification-empty p {
    margin: 6px 0 0;
    color: var(--muted);
    font-size: 10px;
}

.notification-panel-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 17px;
    border-top: 1px solid var(--border);
    background: var(--bg);
    color: var(--muted);
    font-size: 9px;
}

.notification-live-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.notification-live-indicator i {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #25A56A;
}

.notification-pop-enter-active,
.notification-pop-leave-active {
    transition: opacity .16s ease, transform .16s ease;
    transform-origin: top right;
}

.notification-pop-enter-from,
.notification-pop-leave-to {
    opacity: 0;
    transform: translateY(-6px) scale(.98);
}

@media (max-width: 520px) {
    .notification-panel {
        position: fixed;
        top: 76px;
        right: 12px;
        width: 390px;
        max-width: calc(100vw - 24px);
    }
}
</style>
