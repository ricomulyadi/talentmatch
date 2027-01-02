<script setup>
import JobManagement from './pages/JobManagement.vue';
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { loadConversations } from './stores/messagingStore';
import ConnectionRequests from './pages/ConnectionRequests.vue';
import RecruiterOverview from './pages/RecruiterOverview.vue';
import TalentSmartMatch from './pages/TalentSmartMatch.vue';
import FindTalent from './pages/FindTalent.vue';
import Sidebar from './components/Sidebar.vue';
import Topbar from './components/Topbar.vue';
import FloatingChat from './components/FloatingChat.vue';
import MyApplications from './pages/MyApplications.vue';
import RecruiterApplications from './pages/RecruiterApplications.vue';
import Overview from './pages/Overview.vue';
import MyProfile from './pages/MyProfile.vue';
import SmartMatch from './pages/SmartMatch.vue';
import ExploreTalent from './pages/ExploreTalent.vue';
import Opportunities from './pages/Opportunities.vue';
import Messages from './pages/Messages.vue';
import AdminDashboard from './pages/AdminDashboard.vue';
import AdminSettings from './pages/AdminSettings.vue';


const activePage = ref('overview');
const darkMode = ref(false);
const sidebarOpen = ref(false);
const props = defineProps({
    currentUser: {
        type: Object,
        default: () => ({})
    }
});
const connectionRequestCount = ref(0);
let connectionRequestPolling = null;

async function loadConnectionRequestCount() {
    if (currentUser.value?.role !== 'talent') {
        connectionRequestCount.value = 0;
        return;
    }

    try {
        const response = await fetch('/talent/connection-requests', {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) return;

        const result = await response.json();

        if (result.success) {
            connectionRequestCount.value = result.meta?.total ?? result.data?.length ?? 0;
        }
    } catch (error) {
        console.error('Failed to load connection request count:', error);
    }
}
// Keep the authenticated user reactive so profile changes update the sidebar immediately.
const currentUser = ref({ ...props.currentUser });

// Settings navigation
const settingsSection = ref(null);

const pageTitles = {
    'find-talent': 'Find Talent',
    overview: 'Overview',
    'smart-match': 'Smart Match',
    explore: 'Explore Talent',
    jobs: 'Job Management',
    opportunities: 'Opportunities',
    messages: 'Messages',
    settings: 'Settings',
    'connection-requests': 'Connection Requests',
    'applications': currentUser.value?.role === 'company'
    ? 'Applications'
    : 'My Applications',
    'admin-users': 'User Management',
    'admin-companies': 'Company Management',
    'admin-jobs': 'Job Management',
    'admin-applications': 'Applications',
};

const settingsTitles = {
    profile: 'My Profile',
    appearance: 'Appearance',
    notifications: 'Notifications',
    security: 'Privacy & Security',
    help: 'Help & Support'
};

const pageTitle = computed(() => {
    if (activePage.value === 'settings' && settingsSection.value) {
        return settingsTitles[settingsSection.value] || 'Settings';
    }

    return pageTitles[activePage.value] || 'Dashboard';
});

// Load theme
onMounted(() => {
    if (currentUser.value?.id) {
    loadConversations(currentUser.value.id).catch(error => {
        console.error('Failed to load messages:', error);
    });
}
    darkMode.value = localStorage.getItem('talent-theme') === 'dark';

    loadConnectionRequestCount();

    if (currentUser.value?.role === 'talent') {
        connectionRequestPolling = window.setInterval(
            loadConnectionRequestCount,
            30000
        );
    }
});

onUnmounted(() => {
    if (connectionRequestPolling) {
        window.clearInterval(connectionRequestPolling);
    }
});

// Save theme
watch(darkMode, (value) => {
    document.documentElement.classList.toggle('dark-theme', value);
    localStorage.setItem('talent-theme', value ? 'dark' : 'light');
}, { immediate: true });

function toggleTheme() {
    darkMode.value = !darkMode.value;
}

// Main navigation
function navigate(page) {
    activePage.value = page;
    settingsSection.value = null;
    sidebarOpen.value = false;
}

// Settings navigation
function openSettingsSection(section) {
    settingsSection.value = section;
}

function backToSettings() {
    settingsSection.value = null;
}

function handleProfileUpdated(updatedUser) {
    currentUser.value = { ...currentUser.value, ...updatedUser };
}
</script>

<template>
    <div class="dashboard-layout" :class="{ dark: darkMode }">

        <FloatingChat :dark-mode="darkMode" />

        <Sidebar
            :active-page="activePage"
            :dark-mode="darkMode"
            :user="currentUser"
            :connection-request-count="connectionRequestCount"
            :class="{ 'sidebar-open': sidebarOpen }"
            @navigate="navigate"
        />

        <div
            v-if="sidebarOpen"
            class="sidebar-overlay"
            @click="sidebarOpen = false"
        ></div>

        <div class="dashboard-main">

            <Topbar
                :title="pageTitle"
                :dark-mode="darkMode"
                :user="currentUser"
                @toggle-theme="toggleTheme"
                @toggle-sidebar="sidebarOpen = !sidebarOpen"
                @navigate="navigate"
            />

            <main class="dashboard-content">
                <!-- OVERVIEW -->
                <AdminDashboard
                    v-if="currentUser?.role === 'admin' && ['overview', 'admin-users', 'admin-companies', 'admin-jobs', 'admin-applications'].includes(activePage)"
                    :section="activePage"
                    @navigate="navigate"
                />

                <RecruiterOverview
                    v-else-if="activePage === 'overview' && currentUser?.role === 'company'"
                    :current-user="currentUser"
                />

                <Overview
                    v-else-if="activePage === 'overview'"
                    @navigate="navigate"
                />

                <!-- FIND TALENT -->
                <FindTalent
                    v-else-if="activePage === 'find-talent'"
                />

                <!-- SMART MATCH RECRUITER -->
                <SmartMatch
                    v-else-if="
                        activePage === 'smart-match' &&
                        currentUser?.role === 'company'
                    "
                />

                <!-- SMART MATCH TALENT -->
                <TalentSmartMatch
                    v-else-if="
                        activePage === 'smart-match' &&
                        currentUser?.role === 'talent'
                    "
                />

                <!-- EXPLORE TALENT -->
                <ExploreTalent
                    v-else-if="activePage === 'explore'"
                />
                 <!-- JOB MANAGEMENT - COMPANY ONLY -->
                <JobManagement
                    v-else-if="
                        activePage === 'jobs' &&
                        currentUser?.role === 'company'
                    "
                />
                <!-- APPLICATIONS - TALENT -->
                <MyApplications
                    v-else-if="
                        activePage === 'applications' &&
                        currentUser?.role === 'talent'
                    "
                />

                <!-- APPLICATIONS - COMPANY -->
                <RecruiterApplications
                    v-else-if="
                        activePage === 'applications' &&
                        currentUser?.role === 'company'
                    "
                />
                <!-- OPPORTUNITIES -->
                <Opportunities
                    v-else-if="activePage === 'opportunities'"
                />

                <!-- CONNECTION REQUESTS - TALENT ONLY -->
                <ConnectionRequests
                    v-else-if="
                        activePage === 'connection-requests' &&
                        currentUser?.role === 'talent'
                    "
                    @requests-updated="loadConnectionRequestCount"
                />

                <!-- ADMIN SETTINGS -->
                <AdminSettings
                    v-if="activePage === 'settings' && currentUser?.role === 'admin'"
                    :user="currentUser"
                    :dark-mode="darkMode"
                    @profile-updated="handleProfileUpdated"
                    @toggle-theme="darkMode = $event"
                />

                <!-- SETTINGS -->
                <section
                    v-else-if="activePage === 'settings'"
                    class="settings-page"
                >

                    <!-- SETTINGS HOME -->
                    <template v-if="!settingsSection">

                        <div class="settings-heading">
                            <h2>Settings</h2>
                            <p>
                                Manage your account and customize your
                                Talent Match experience.
                            </p>
                        </div>

                        <div class="settings-menu">

                            <!-- MY PROFILE -->
                            <button
                                class="settings-menu-item"
                                @click="openSettingsSection('profile')"
                            >
                                <div class="settings-menu-icon"><AppIcon name="user-round" :size="22" /></div>

                                <div class="settings-menu-info">
                                    <h3>My Profile</h3>
                                    <p>
                                        Manage your personal information
                                        and professional identity.
                                    </p>
                                </div>

                                <span class="settings-arrow"><AppIcon name="chevron-right" :size="19" /></span>
                            </button>

                            <!-- APPEARANCE -->
                            <button
                                class="settings-menu-item"
                                @click="openSettingsSection('appearance')"
                            >
                                <div class="settings-menu-icon"><AppIcon name="palette" :size="22" /></div>

                                <div class="settings-menu-info">
                                    <h3>Appearance</h3>
                                    <p>
                                        Customize your dashboard theme
                                        and visual preferences.
                                    </p>
                                </div>

                                <span class="settings-arrow"><AppIcon name="chevron-right" :size="19" /></span>
                            </button>

                            <!-- NOTIFICATIONS -->
                            <button
                                class="settings-menu-item"
                                @click="openSettingsSection('notifications')"
                            >
                                <div class="settings-menu-icon"><AppIcon name="bell" :size="22" /></div>

                                <div class="settings-menu-info">
                                    <h3>Notifications</h3>
                                    <p>
                                        Manage your notification preferences.
                                    </p>
                                </div>

                                <span class="settings-arrow"><AppIcon name="chevron-right" :size="19" /></span>
                            </button>

                            <!-- PRIVACY -->
                            <button
                                class="settings-menu-item"
                                @click="openSettingsSection('security')"
                            >
                                <div class="settings-menu-icon"><AppIcon name="shield-check" :size="22" /></div>

                                <div class="settings-menu-info">
                                    <h3>Privacy & Security</h3>
                                    <p>
                                        Manage your password, privacy,
                                        and account security.
                                    </p>
                                </div>

                                <span class="settings-arrow"><AppIcon name="chevron-right" :size="19" /></span>
                            </button>

                            <!-- HELP -->
                            <button
                                class="settings-menu-item"
                                @click="openSettingsSection('help')"
                            >
                                <div class="settings-menu-icon"><AppIcon name="life-buoy" :size="22" /></div>

                                <div class="settings-menu-info">
                                    <h3>Help & Support</h3>
                                    <p>
                                        Find answers and get assistance
                                        with Talent Match.
                                    </p>
                                </div>

                                <span class="settings-arrow"><AppIcon name="chevron-right" :size="19" /></span>
                            </button>

                        </div>
                    </template>

                    <!-- SETTINGS DETAIL -->
                    <template v-else>

                        <button
                            class="settings-back"
                            @click="backToSettings"
                        >
                            <AppIcon name="arrow-left" :size="16" />
                            Back to Settings
                        </button>

                        <!-- MY PROFILE -->
                        <MyProfile
                            v-if="settingsSection === 'profile'"
                            :user="currentUser"
                            @profile-updated="handleProfileUpdated"
                        />

                        <!-- APPEARANCE -->
                        <div
                            v-else-if="settingsSection === 'appearance'"
                            class="settings-detail"
                        >
                            <h2>Appearance</h2>
                            <p>
                                Choose your preferred dashboard theme.
                            </p>

                            <div class="settings-card">
                                <h3>Theme Preference</h3>
                                <p>
                                    Customize how Talent Match looks
                                    on your device.
                                </p>

                                <div class="theme-options">
                                    <button
                                        :class="{ selected: !darkMode }"
                                        @click="darkMode = false"
                                    >
                                        <AppIcon name="sun" :size="15" /> Light Mode
                                    </button>

                                    <button
                                        :class="{ selected: darkMode }"
                                        @click="darkMode = true"
                                    >
                                        <AppIcon name="moon" :size="15" /> Dark Mode
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- NOTIFICATIONS -->
                        <div
                            v-else-if="settingsSection === 'notifications'"
                            class="settings-detail"
                        >
                            <h2>Notifications</h2>
                            <p>
                                Manage how you receive updates
                                from Talent Match.
                            </p>

                            <div class="settings-card">
                                <h3>Notification Preferences</h3>
                                <p>
                                    Notification controls will be
                                    available here.
                                </p>
                            </div>
                        </div>

                        <!-- PRIVACY & SECURITY -->
                        <div
                            v-else-if="settingsSection === 'security'"
                            class="settings-detail"
                        >
                            <h2>Privacy & Security</h2>
                            <p>
                                Manage your privacy and account security.
                            </p>

                            <div class="settings-card">
                                <h3>Account Security</h3>
                                <p>
                                    Security controls will be
                                    available here.
                                </p>
                            </div>
                        </div>

                        <!-- HELP & SUPPORT -->
                        <div
                            v-else-if="settingsSection === 'help'"
                            class="settings-detail"
                        >
                            <h2>Help & Support</h2>
                            <p>
                                Find assistance and answers
                                to your questions.
                            </p>

                            <div class="settings-card">
                                <h3>Need Help?</h3>
                                <p>
                                    Support resources will be
                                    available here.
                                </p>
                            </div>
                        </div>

                    </template>

                </section>

                <!-- FALLBACK -->
                <Messages
                    v-else-if="activePage === 'messages'"
                />
                <section v-else class="placeholder-page">
                    <div class="placeholder-icon"><AppIcon name="sparkles" :size="26" /></div>
                    <h2>{{ pageTitle }}</h2>
                    <p>This feature is coming soon.</p>

                    <button @click="navigate('overview')">
                        Back to Overview
                    </button>
                </section>

            </main>
        </div>
    </div>
</template>
<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
}

button {
    font: inherit;
    cursor: pointer;
}

.dashboard-layout {
    --bg: #F8F7F2;
    --surface: #FFFFFF;
    --text: #172B4D;
    --muted: #8793A5;
    --border: #E9EDF3;
    --primary: #1760B8;
    --soft-blue: #EAF2FF;

    display: flex;
    min-height: 100vh;
    background: var(--bg);
    color: var(--text);
    transition: background .25s, color .25s;
}

.dashboard-layout.dark {
    --bg: #101827;
    --surface: #1B2738;
    --text: #E7EDF7;
    --muted: #9AAAC0;
    --border: #304057;
    --primary: #70A9EF;
    --soft-blue: #263B57;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    height: 100vh;
    position: sticky;
    top: 0;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    padding: 30px 20px 20px;
    background: var(--surface);
    border-right: 1px solid var(--border);
    z-index: 20;
}

.brand {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--text);
    font-size: 21px;
    font-weight: 800;
    text-decoration: none;
    margin: 0 0 45px 5px;
}

.brand-icon {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    color: white;
    background: #1760B8;
}

.brand-blue {
    color: var(--primary);
}

.sidebar-label {
    color: var(--muted);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
    margin: 0 0 13px 10px;
}

.sidebar-nav {
    display: grid;
    gap: 7px;
}

.nav-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 12px;
    border: 0;
    border-radius: 9px;
    background: transparent;
    color: var(--muted);
    text-align: left;
    font-size: 13px;
    transition: .2s;
}

.nav-item:hover,
.nav-item.active {
    background: var(--soft-blue);
    color: var(--primary);
}

.nav-item.active {
    font-weight: 700;
}

.nav-icon {
    width: 20px;
    text-align: center;
    font-size: 18px;
}

.preference-label {
    margin-top: 38px;
}

.sidebar-bottom {
    margin-top: auto;
    border-top: 1px solid var(--border);
    padding-top: 18px;
}

.sidebar-user {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-avatar,
.topbar-avatar {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 12px;
    color: white;
    background: #1760B8;
    font-size: 12px;
    font-weight: 800;
}

.user-details {
    display: grid;
    gap: 4px;
    flex: 1;
}

.user-details strong {
    font-size: 12px;
}

.user-details small {
    color: var(--muted);
    font-size: 10px;
}

.user-menu {
    color: var(--muted);
}

/* MAIN */

.dashboard-main {
    flex: 1;
    min-width: 0;
}

.topbar {
    height: 85px;
    padding: 0 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--surface);
    border-bottom: 1px solid var(--border);
}

.topbar h2 {
    margin: 0 0 5px;
    font-size: 19px;
}

.topbar p {
    margin: 0;
    color: var(--muted);
    font-size: 11px;
}

.topbar-actions {
    display: flex;
    align-items: center;
    gap: 17px;
}

.theme-toggle,
.notification-btn,
.mobile-menu {
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    border-radius: 9px;
    padding: 10px 13px;
    font-size: 12px;
}

.notification-btn {
    position: relative;
    font-size: 19px;
}

.notification-dot {
    position: absolute;
    top: 8px;
    right: 8px;
    width: 6px;
    height: 6px;
    background: #EF6565;
    border-radius: 50%;
}

.mobile-menu {
    display: none;
}

.dashboard-content {
    padding: 35px 40px 60px;
    max-width: 1600px;
    margin: auto;
}

/* WELCOME */

.welcome-banner {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 235px;
    padding: 35px 40px;
    border-radius: 18px;
    background: #1760B8;
    color: white;
}

.welcome-label {
    font-size: 10px;
    letter-spacing: 2px;
    font-weight: 800;
    color: #C8DEFF;
}

.welcome-banner h1 {
    max-width: 500px;
    font-size: clamp(25px, 3vw, 36px);
    line-height: 1.2;
    margin: 16px 0 12px;
}

.welcome-banner h1 span {
    color: #A9D0FF;
}

.welcome-banner p {
    max-width: 440px;
    color: #D7E7FF;
    font-size: 13px;
    line-height: 1.7;
}

.banner-button {
    margin-top: 10px;
    padding: 12px 17px;
    border: 0;
    border-radius: 8px;
    background: white;
    color: #1760B8;
    font-size: 12px;
    font-weight: 700;
}

.welcome-decoration {
    display: grid;
    place-items: center;
    width: 180px;
    height: 180px;
    border: 1px solid #FFFFFF35;
    border-radius: 50%;
    margin-right: 50px;
}

.decoration-circle {
    display: grid;
    place-items: center;
    width: 110px;
    height: 110px;
    border-radius: 50%;
    background: #FFFFFF20;
    color: white;
    font-size: 60px;
}

/* STATS */

.section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin: 35px 0 20px;
}

.section-heading h2 {
    margin: 0 0 7px;
    font-size: 18px;
}

.section-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 12px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 17px;
}

.stat-card {
    padding: 22px;
    border: 1px solid var(--border);
    border-radius: 13px;
    background: var(--surface);
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 5px;
    color: var(--muted);
    font-size: 11px;
}

.stat-icon {
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 9px;
    font-size: 17px;
}

.stat-icon.blue { background: #EAF2FF; color: #1760B8; }
.stat-icon.purple { background: #F0EBFF; color: #8057CF; }
.stat-icon.green { background: #E7F8EF; color: #25A56A; }
.stat-icon.orange { background: #FFF1E4; color: #D58A36; }

.stat-card h3 {
    margin: 18px 0 6px;
    font-size: 28px;
}

.stat-card small {
    color: var(--muted);
    font-size: 10px;
}

/* OPPORTUNITIES */

.content-section {
    margin-top: 40px;
}

.text-button {
    background: transparent;
    border: 0;
    color: var(--primary);
    font-size: 12px;
    font-weight: 700;
}

.empty-opportunities {
    display: grid;
    justify-items: center;
    text-align: center;
    padding: 45px 20px;
    border: 1px dashed var(--border);
    border-radius: 14px;
    background: var(--surface);
}

.empty-icon,
.placeholder-icon {
    display: grid;
    place-items: center;
    width: 52px;
    height: 52px;
    border-radius: 15px;
    background: var(--soft-blue);
    color: var(--primary);
    font-size: 27px;
}

.empty-opportunities h3 {
    margin: 18px 0 8px;
    font-size: 16px;
}

.empty-opportunities p {
    max-width: 390px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
}

.outline-button,
.placeholder-page button {
    padding: 11px 16px;
    border: 1px solid var(--primary);
    border-radius: 8px;
    background: transparent;
    color: var(--primary);
    font-size: 12px;
    font-weight: 700;
}

/* SETTINGS */

.settings-page > h2 {
    font-size: 22px;
}

.settings-page > p {
    color: var(--muted);
    font-size: 13px;
}

.settings-card {
    max-width: 650px;
    margin-top: 25px;
    padding: 25px;
    border: 1px solid var(--border);
    border-radius: 13px;
    background: var(--surface);
}

.settings-card h3 {
    margin: 0 0 8px;
    font-size: 16px;
}

.settings-card p {
    color: var(--muted);
    font-size: 12px;
}

.theme-options {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 22px;
}

.theme-options button {
    padding: 13px 17px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: var(--bg);
    color: var(--text);
    font-size: 12px;
}

.theme-options button.selected {
    border: 2px solid var(--primary);
    color: var(--primary);
}

.placeholder-page {
    display: grid;
    justify-items: center;
    text-align: center;
    padding: 100px 20px;
}

.placeholder-page h2 {
    margin-bottom: 0;
}

.placeholder-page p {
    color: var(--muted);
    font-size: 13px;
}

/* MOBILE */

.sidebar-overlay {
    display: none;
}

@media (max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 760px) {
    .sidebar {
        position: fixed;
        left: -260px;
        transition: left .25s;
    }

    .dashboard-layout:has(.mobile-menu:focus) .sidebar {
        left: 0;
    }

    .mobile-menu {
        display: block;
    }

    .topbar {
        padding: 0 18px;
    }

    .topbar-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .topbar-left p {
        display: none;
    }

    .theme-toggle {
        padding: 9px;
    }

    .theme-toggle span:last-child {
        display: none;
    }

    .dashboard-content {
        padding: 22px 16px 40px;
    }

    .welcome-banner {
        padding: 25px;
    }

    .welcome-decoration {
        display: none;
    }

    .stats-grid {
        gap: 10px;
    }

    .stat-card {
        padding: 15px;
    }

    .stat-top {
        align-items: flex-start;
    }
}

@media (max-width: 420px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }

    .topbar-avatar {
        display: none;
    }
}
@media (max-width: 760px) {
    .sidebar.sidebar-open {
        left: 0;
    }

    .sidebar-overlay {
        display: block;
        position: fixed;
        inset: 0;
        background: #0008;
        z-index: 15;
    }
}

/* FloatingChat dark mode is managed by FloatingChat.vue. */

/* =====================================
   TALENT MATCH - SETTINGS PAGE
===================================== */

.dashboard-layout .settings-page {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto;
    color: var(--text);
}

.dashboard-layout .settings-heading {
    margin-bottom: 28px;
}

.dashboard-layout .settings-heading h2 {
    margin: 0 0 8px;
    font-size: 25px;
    font-weight: 700;
    color: var(--text);
}

.dashboard-layout .settings-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.6;
}

/* SETTINGS MENU */

.dashboard-layout .settings-menu {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 13px;
    width: 100%;
    max-width: 850px;
    margin-top: 28px;
}

/* MENU CARD */

.dashboard-layout .settings-menu-item {
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: flex-start;
    gap: 17px;

    width: 100%;
    min-height: 88px;
    padding: 19px 22px;

    border: 1px solid var(--border);
    border-radius: 13px;

    background: var(--surface);
    color: var(--text);

    text-align: left;
    cursor: pointer;

    transition:
        background .2s ease,
        border-color .2s ease,
        transform .2s ease,
        box-shadow .2s ease;
}

.dashboard-layout .settings-menu-item:hover {
    background: var(--soft-blue);
    border-color: var(--primary);
    transform: translateY(-2px);
    box-shadow: 0 5px 16px rgba(23, 96, 184, .07);
}

/* ICON */

.dashboard-layout .settings-menu-icon {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 46px;
    height: 46px;
    min-width: 46px;

    border-radius: 12px;
    background: var(--soft-blue);
    color: var(--primary);

    font-size: 21px;
    flex-shrink: 0;
}

/* TEXT */

.dashboard-layout .settings-menu-info {
    display: flex;
    flex: 1;
    flex-direction: column;
    justify-content: center;
    gap: 6px;
    min-width: 0;
}

.dashboard-layout .settings-menu-info h3 {
    margin: 0;
    padding: 0;
    color: var(--text);
    font-size: 14px;
    font-weight: 700;
    line-height: 1.4;
}

.dashboard-layout .settings-menu-info p {
    margin: 0;
    padding: 0;
    color: var(--muted);
    font-size: 12px;
    font-weight: 400;
    line-height: 1.5;
}

/* ARROW */

.dashboard-layout .settings-arrow {
    display: flex;
    align-items: center;
    justify-content: center;

    width: 28px;
    height: 28px;

    flex-shrink: 0;
    color: var(--muted);
    font-size: 24px;

    transition: transform .2s ease;
}

.dashboard-layout .settings-menu-item:hover .settings-arrow {
    color: var(--primary);
    transform: translateX(4px);
}

/* BACK BUTTON */

.dashboard-layout .settings-back {
    display: inline-flex;
    align-items: center;
    gap: 9px;

    margin-bottom: 25px;
    padding: 10px 14px;

    border: 1px solid var(--border);
    border-radius: 9px;

    background: var(--surface);
    color: var(--primary);

    font-size: 12px;
    font-weight: 700;
    cursor: pointer;

    transition: .2s ease;
}

.dashboard-layout .settings-back:hover {
    background: var(--soft-blue);
    transform: translateX(-3px);
}

.dashboard-layout .settings-detail {
    width: 100%;
    max-width: 100%;
}

.dashboard-layout .settings-detail > h2 {
    margin: 0 0 8px;
    font-size: 24px;
}

.dashboard-layout .settings-detail > p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.6;
}

/* APPEARANCE CARD */

.dashboard-layout .settings-card {
    width: 100%;
    max-width: 850px;
    margin-top: 25px;
    padding: 25px;

    border: 1px solid var(--border);
    border-radius: 13px;

    background: var(--surface);
    color: var(--text);
}

.dashboard-layout .settings-card h3 {
    margin: 0 0 8px;
    font-size: 16px;
}

.dashboard-layout .settings-card p {
    margin: 0;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.6;
}

/* THEME OPTIONS */

.dashboard-layout .theme-options {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 22px;
}

.dashboard-layout .theme-options button {
    padding: 13px 17px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: var(--bg);
    color: var(--text);
    font-size: 12px;
    cursor: pointer;
}

.dashboard-layout .theme-options button.selected {
    border: 2px solid var(--primary);
    color: var(--primary);
}

/* RESPONSIVE */

@media (max-width: 600px) {
    .dashboard-layout .settings-menu-item {
        min-height: 78px;
        padding: 15px;
        gap: 12px;
    }

    .dashboard-layout .settings-menu-icon {
        width: 40px;
        height: 40px;
        min-width: 40px;
    }

    .dashboard-layout .settings-menu-info h3 {
        font-size: 13px;
    }

    .dashboard-layout .settings-menu-info p {
        font-size: 11px;
    }

    .dashboard-layout .settings-card {
        padding: 18px;
    }
}

</style>