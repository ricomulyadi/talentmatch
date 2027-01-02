<script setup>
import { computed } from 'vue';

const props = defineProps({
    activePage: {
        type: String,
        default: 'overview'
    },
    darkMode: {
        type: Boolean,
        default: false
    },
    user: {
        type: Object,
        default: () => ({})
    },
    connectionRequestCount: {
        type: Number,
        default: 0
    }
});

defineEmits(['navigate']);

const isRecruiter = computed(() => props.user?.role === 'company');
const isAdmin = computed(() => props.user?.role === 'admin');

const navigationItems = computed(() => {
    if (isAdmin.value) {
        return [
            { id: 'overview', icon: 'layout-dashboard', label: 'Overview' },
            { id: 'admin-users', icon: 'users', label: 'User Management' },
            { id: 'admin-companies', icon: 'building-2', label: 'Companies' },
            { id: 'admin-jobs', icon: 'briefcase-business', label: 'Job Management' },
            { id: 'admin-applications', icon: 'clipboard-list', label: 'Applications' }
        ];
    }

    if (isRecruiter.value) {
        return [
            { id: 'overview', icon: 'layout-dashboard', label: 'Overview' },
            { id: 'explore', icon: 'users', label: 'Explore Talent' },
            { id: 'smart-match', icon: 'sparkles', label: 'Smart Match' },
            { id: 'jobs', icon: 'briefcase-business', label: 'Job Management' },
            { id: 'applications', icon: 'clipboard-list', label: 'Applications' },
            { id: 'messages', icon: 'messages-square', label: 'Messages' }
        ];
    }

    return [
        { id: 'overview', icon: 'layout-dashboard', label: 'Overview' },
        { id: 'smart-match', icon: 'sparkles', label: 'Smart Match' },
        {
            id: 'connection-requests',
            icon: 'user-round-plus',
            label: 'Connection Requests',
            badge: props.connectionRequestCount
        },
        { id: 'opportunities', icon: 'briefcase-business', label: 'Opportunities' },
        { id: 'applications', icon: 'clipboard-list', label: 'My Applications' },
        { id: 'messages', icon: 'messages-square', label: 'Messages' }
    ];
});

const userInitials = computed(() => {
    return (props.user?.name || 'Talent User')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(word => word.charAt(0).toUpperCase())
        .join('');
});

const accountLabel = computed(() => {
    return isAdmin.value ? 'Administrator' : (isRecruiter.value ? 'Company Account' : 'Talent Account');
});

const emitNavigate = (id) => {
    // Forward existing navigation event.
};
</script>

<template>
    <aside class="sidebar" :class="{ 'sidebar-dark': darkMode }">
        <!-- BRAND -->
        <a href="/" class="brand">
            <span class="brand-icon">
                T
                <span class="brand-icon-dot"></span>
            </span>

            <span class="brand-wordmark">
                talent<span class="brand-blue">match</span>
            </span>
        </a>

        <!-- WORKSPACE LABEL -->
        <div class="sidebar-section-label">
            <span>WORKSPACE</span>
            <span class="section-line"></span>
        </div>

        <!-- MAIN NAVIGATION -->
        <nav class="sidebar-nav">
            <button
                v-for="item in navigationItems"
                :key="item.id"
                :class="[
                    'nav-item',
                    { active: activePage === item.id }
                ]"
                :aria-current="activePage === item.id ? 'page' : undefined"
                @click="$emit('navigate', item.id)"
            >
                <span class="nav-active-indicator"></span>

                <span class="nav-icon">
                    <AppIcon :name="item.icon" :size="19" />
                </span>

                <span class="nav-label">{{ item.label }}</span>

                <span
                    v-if="item.badge > 0"
                    class="nav-badge"
                >
                    {{ item.badge > 99 ? '99+' : item.badge }}
                </span>

                <span v-if="activePage === item.id" class="nav-arrow">
                    <AppIcon name="chevron-right" :size="15" />
                </span>
            </button>
        </nav>

        <!-- PREFERENCES -->
        <div class="sidebar-section-label preference-label">
            <span>PREFERENCES</span>
            <span class="section-line"></span>
        </div>

        <nav class="sidebar-nav">
            <button
                class="nav-item"
                :class="{ active: activePage === 'settings' }"
                @click="$emit('navigate', 'settings')"
            >
                <span class="nav-active-indicator"></span>

                <span class="nav-icon">
                    <AppIcon name="settings" :size="19" />
                </span>

                <span class="nav-label">Settings</span>

                <span v-if="activePage === 'settings'" class="nav-arrow">
                    <AppIcon name="chevron-right" :size="15" />
                </span>
            </button>
        </nav>

        <!-- BOTTOM ACCOUNT CARD -->
        <div class="sidebar-bottom">
            <div class="sidebar-account-card">
                <div class="sidebar-user">
                    <div class="user-avatar">
                        {{ userInitials }}
                        <span class="user-online-indicator"></span>
                    </div>

                    <div class="user-details">
                        <strong>{{ user?.name || 'Talent User' }}</strong>
                        <small>{{ accountLabel }}</small>
                    </div>

                    <span class="user-menu">
                        <AppIcon name="more-horizontal" :size="19" />
                    </span>
                </div>
            </div>

            <div class="sidebar-footer">
                <span class="footer-dot"></span>
                TalentMatch Workspace
            </div>
        </div>
    </aside>
</template>

<style scoped>
.sidebar {
    --sidebar-accent: #1760B8;
    --sidebar-soft: #EAF2FF;
    --sidebar-text: #263750;
    --sidebar-muted: #8994A6;
    --sidebar-border: #E9EDF3;
    --sidebar-surface: #FFFFFF;

    display: flex;
    flex-direction: column;
    width: 252px;
    min-width: 252px;
    height: 100%;
    min-height: 100vh;
    padding: 25px 17px 16px;
    background: var(--sidebar-surface);
    border-right: 1px solid var(--sidebar-border);
    color: var(--sidebar-text);
    box-sizing: border-box;
}

/* BRAND */
.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    margin: 0 0 43px 5px;
    color: inherit;
    text-decoration: none;
    width: fit-content;
}

.brand-icon {
    position: relative;
    display: grid;
    place-items: center;
    width: 37px;
    height: 37px;
    border-radius: 12px;
    background: linear-gradient(145deg, #2679D6, #12519F);
    color: white;
    font-size: 19px;
    font-weight: 900;
    box-shadow: 0 5px 13px #1760B82B;
}

.brand-icon-dot {
    position: absolute;
    right: -2px;
    top: -2px;
    width: 9px;
    height: 9px;
    border: 2px solid white;
    border-radius: 50%;
    background: #56C99B;
}

.brand-wordmark {
    font-size: 19px;
    font-weight: 850;
    letter-spacing: -0.9px;
}

.brand-blue {
    color: var(--sidebar-accent);
}

/* SECTION LABEL */
.sidebar-section-label {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 10px;
    margin-bottom: 12px;
    color: var(--sidebar-muted);
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.section-line {
    flex: 1;
    height: 1px;
    background: var(--sidebar-border);
}

.preference-label {
    margin-top: 30px;
}

/* NAVIGATION */
.sidebar-nav {
    display: grid;
    gap: 5px;
}

.nav-item {
    position: relative;
    display: flex;
    align-items: center;
    width: 100%;
    min-height: 45px;
    gap: 12px;
    padding: 0 11px;
    border: 1px solid transparent;
    border-radius: 10px;
    background: transparent;
    color: var(--sidebar-muted);
    text-align: left;
    cursor: pointer;
    transition:
        background .22s ease,
        color .22s ease,
        border-color .22s ease,
        transform .22s ease;
}

.nav-item:hover {
    background: #F4F7FC;
    color: var(--sidebar-accent);
    transform: translateX(2px);
}

.nav-item.active {
    background: var(--sidebar-soft);
    border-color: #DCEAFF;
    color: var(--sidebar-accent);
}

.nav-active-indicator {
    position: absolute;
    left: -1px;
    top: 10px;
    bottom: 10px;
    width: 3px;
    border-radius: 0 5px 5px 0;
    background: transparent;
    transition: background .2s ease;
}

.nav-item.active .nav-active-indicator {
    background: var(--sidebar-accent);
}

.nav-icon {
    display: grid;
    place-items: center;
    width: 22px;
    flex-shrink: 0;
    transition: transform .2s ease;
}

.nav-item:hover .nav-icon {
    transform: scale(1.08);
}

.nav-label {
    flex: 1;
    min-width: 0;
    font-size: 11px;
    font-weight: 650;
}

.nav-item.active .nav-label {
    font-weight: 800;
}

.nav-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 21px;
    height: 21px;
    padding: 0 6px;
    border-radius: 20px;
    background: #E94F64;
    color: white;
    font-size: 9px;
    font-weight: 850;
}

.nav-arrow {
    display: grid;
    place-items: center;
    color: var(--sidebar-accent);
    animation: arrow-in .2s ease;
}

@keyframes arrow-in {
    from {
        opacity: 0;
        transform: translateX(-4px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* BOTTOM */
.sidebar-bottom {
    margin-top: auto;
    padding-top: 20px;
}

.sidebar-account-card {
    padding: 11px;
    border: 1px solid var(--sidebar-border);
    border-radius: 13px;
    background: #F9FAFC;
    transition: border-color .2s ease, background .2s ease;
}

.sidebar-account-card:hover {
    border-color: #D6E5FA;
    background: #F5F8FD;
}

.sidebar-user {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.user-avatar {
    position: relative;
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 11px;
    background: linear-gradient(145deg, #DCEBFF, #BBD7FA);
    color: #1760B8;
    font-size: 11px;
    font-weight: 850;
}

.user-online-indicator {
    position: absolute;
    right: -2px;
    bottom: -2px;
    width: 10px;
    height: 10px;
    border: 2px solid white;
    border-radius: 50%;
    background: #39B982;
}

.user-details {
    display: grid;
    flex: 1;
    min-width: 0;
    gap: 4px;
}

.user-details strong {
    overflow: hidden;
    color: var(--sidebar-text);
    font-size: 10px;
    font-weight: 800;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-details small {
    color: var(--sidebar-muted);
    font-size: 9px;
}

.user-menu {
    display: grid;
    place-items: center;
    color: var(--sidebar-muted);
}

.sidebar-footer {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    margin-top: 15px;
    color: var(--sidebar-muted);
    font-size: 9px;
}

.footer-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #47BD8B;
}

/* DARK MODE */
.sidebar-dark {
    --sidebar-text: #E7EDF7;
    --sidebar-muted: #98A6BA;
    --sidebar-border: #29374B;
    --sidebar-surface: #172438;
    --sidebar-soft: #203B5F;
}

.sidebar-dark .nav-item:hover {
    background: #21334B;
}

.sidebar-dark .nav-item.active {
    border-color: #31577F;
}

.sidebar-dark .sidebar-account-card {
    background: #1D2D43;
}

.sidebar-dark .sidebar-account-card:hover {
    background: #223650;
}

.sidebar-dark .user-details strong {
    color: #E7EDF7;
}

.sidebar-dark .user-online-indicator {
    border-color: #1D2D43;
}

/* ACCESSIBILITY */
@media (prefers-reduced-motion: reduce) {
    .sidebar *,
    .sidebar *::before,
    .sidebar *::after {
        animation-duration: .01ms !important;
        transition-duration: .01ms !important;
    }
}
</style>
