<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    user: { type: Object, default: () => ({}) },
    darkMode: { type: Boolean, default: false }
});
const emit = defineEmits(['profile-updated', 'toggle-theme']);

const activeTab = ref('account');
const savingProfile = ref(false);
const changingPassword = ref(false);
const message = ref('');
const error = ref('');
const profile = ref({
    name: props.user?.name || '',
    username: props.user?.username || '',
    email: props.user?.email || ''
});
const password = ref({ current_password: '', password: '', password_confirmation: '' });

const initials = computed(() => (profile.value.name || 'Admin').trim().split(/\s+/).slice(0,2).map(x => x[0]?.toUpperCase()).join(''));
const notificationDefaults = {
    platform_updates: true,
    security_alerts: true,
    user_reports: true,
    email_notifications: false
};
const notifications = ref({ ...notificationDefaults });

function loadNotificationPrefs() {
    try {
        const saved = JSON.parse(localStorage.getItem('talentmatch-admin-notifications') || '{}');
        notifications.value = { ...notificationDefaults, ...saved };
    } catch {
        notifications.value = { ...notificationDefaults };
    }
}
function saveNotificationPrefs() {
    localStorage.setItem('talentmatch-admin-notifications', JSON.stringify(notifications.value));
    message.value = 'Notification preferences saved on this device.';
    error.value = '';
}
watch(() => props.user, value => {
    profile.value = {
        name: value?.name || '',
        username: value?.username || '',
        email: value?.email || ''
    };
}, { deep: true, immediate: true });
loadNotificationPrefs();

async function saveProfile() {
    savingProfile.value = true; error.value = ''; message.value = '';
    try {
        const response = await fetch('/admin/settings/profile', {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(profile.value)
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.success) {
            const validation = data.errors ? Object.values(data.errors).flat().join(' ') : '';
            throw new Error(validation || data.message || 'Unable to update administrator account.');
        }
        emit('profile-updated', data.user);
        message.value = data.message || 'Administrator account updated.';
    } catch (e) { error.value = e.message; }
    finally { savingProfile.value = false; }
}

async function changePassword() {
    changingPassword.value = true; error.value = ''; message.value = '';
    try {
        const response = await fetch('/admin/settings/password', {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(password.value)
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.success) {
            const validation = data.errors ? Object.values(data.errors).flat().join(' ') : '';
            throw new Error(validation || data.message || 'Unable to change password.');
        }
        password.value = { current_password: '', password: '', password_confirmation: '' };
        message.value = data.message || 'Password changed successfully.';
    } catch (e) { error.value = e.message; }
    finally { changingPassword.value = false; }
}
</script>

<template>
<div class="admin-settings">
    <header class="settings-head">
        <div><span class="eyebrow">ADMINISTRATION</span><h1>Admin Settings</h1><p>Manage your administrator account and platform preferences.</p></div>
        <div class="admin-chip"><span>{{ initials || 'A' }}</span><div><b>{{ profile.name || 'Administrator' }}</b><small>Administrator account</small></div></div>
    </header>

    <div v-if="message" class="feedback success">{{ message }}</div>
    <div v-if="error" class="feedback error">{{ error }}</div>

    <div class="settings-layout">
        <nav class="settings-nav">
            <button :class="{active:activeTab==='account'}" @click="activeTab='account'"><AppIcon name="user-round" :size="18"/> Administrator Account</button>
            <button :class="{active:activeTab==='security'}" @click="activeTab='security'"><AppIcon name="key-round" :size="18"/> Change Password</button>
            <button :class="{active:activeTab==='notifications'}" @click="activeTab='notifications'"><AppIcon name="bell" :size="18"/> Notifications</button>
            <button :class="{active:activeTab==='appearance'}" @click="activeTab='appearance'"><AppIcon name="palette" :size="18"/> Appearance</button>
        </nav>

        <main class="settings-content">
            <section v-if="activeTab==='account'">
                <div class="section-title"><h2>Administrator Account</h2><p>Update the information used for your administrator account.</p></div>
                <div class="account-summary"><div class="avatar">{{ initials || 'A' }}</div><div><b>{{ profile.name || 'Administrator' }}</b><small>{{ profile.email }}</small><span>ADMINISTRATOR</span></div></div>
                <form @submit.prevent="saveProfile" class="settings-form">
                    <label>Full Name<input v-model="profile.name" required maxlength="255" placeholder="Administrator name"></label>
                    <label>Username<input v-model="profile.username" maxlength="100" placeholder="Username"></label>
                    <label>Email Address<input v-model="profile.email" type="email" required maxlength="255" placeholder="admin@example.com"></label>
                    <div class="form-actions"><button class="primary" type="submit" :disabled="savingProfile"><AppIcon name="save" :size="16"/>{{ savingProfile ? 'Saving...' : 'Save Account' }}</button></div>
                </form>
            </section>

            <section v-else-if="activeTab==='security'">
                <div class="section-title"><h2>Change Password</h2><p>Use a strong password to protect administrator access.</p></div>
                <form @submit.prevent="changePassword" class="settings-form">
                    <label>Current Password<input v-model="password.current_password" type="password" autocomplete="current-password" required></label>
                    <label>New Password<input v-model="password.password" type="password" autocomplete="new-password" minlength="8" required><small>At least 8 characters.</small></label>
                    <label>Confirm New Password<input v-model="password.password_confirmation" type="password" autocomplete="new-password" required></label>
                    <div class="form-actions"><button class="primary" type="submit" :disabled="changingPassword"><AppIcon name="shield-check" :size="16"/>{{ changingPassword ? 'Updating...' : 'Update Password' }}</button></div>
                </form>
            </section>

            <section v-else-if="activeTab==='notifications'">
                <div class="section-title"><h2>Notification Preferences</h2><p>Choose which administrator alerts you want enabled on this device.</p></div>
                <div class="preference-list">
                    <label class="preference"><span><b>Platform updates</b><small>Product and platform announcements.</small></span><input type="checkbox" v-model="notifications.platform_updates"></label>
                    <label class="preference"><span><b>Security alerts</b><small>Important account and security reminders.</small></span><input type="checkbox" v-model="notifications.security_alerts"></label>
                    <label class="preference"><span><b>User reports</b><small>Show preference for reports and moderation alerts.</small></span><input type="checkbox" v-model="notifications.user_reports"></label>
                    <label class="preference"><span><b>Email notifications</b><small>Preference for receiving admin updates by email.</small></span><input type="checkbox" v-model="notifications.email_notifications"></label>
                </div>
                <div class="form-actions"><button class="primary" @click="saveNotificationPrefs"><AppIcon name="save" :size="16"/> Save Preferences</button></div>
                <p class="helper">These preferences are saved locally in this browser. They do not change server-side email delivery yet.</p>
            </section>

            <section v-else-if="activeTab==='appearance'">
                <div class="section-title"><h2>Appearance</h2><p>Choose how the TalentMatch admin workspace appears on this device.</p></div>
                <div class="theme-choice">
                    <div><span class="theme-preview light"><i></i><i></i><i></i></span><b>Light Mode</b><small>Bright and clean workspace</small></div>
                    <button :class="{selected:!darkMode}" @click="emit('toggle-theme', false)">{{ !darkMode ? 'Selected' : 'Use Light' }}</button>
                </div>
                <div class="theme-choice">
                    <div><span class="theme-preview dark"><i></i><i></i><i></i></span><b>Dark Mode</b><small>Comfortable in low-light environments</small></div>
                    <button :class="{selected:darkMode}" @click="emit('toggle-theme', true)">{{ darkMode ? 'Selected' : 'Use Dark' }}</button>
                </div>
            </section>
        </main>
    </div>
</div>
</template>

<style scoped>
.admin-settings{width:100%;color:var(--text);padding-bottom:28px}.settings-head{display:flex;justify-content:space-between;align-items:center;gap:20px;margin-bottom:24px}.eyebrow{font-size:10px;font-weight:850;letter-spacing:1.5px;color:var(--primary)}.settings-head h1{font-size:27px;margin:8px 0 6px}.settings-head p,.section-title p{font-size:12px;color:var(--muted);margin:0}.admin-chip{display:flex;align-items:center;gap:10px;padding:10px 14px;border:1px solid var(--border);border-radius:12px;background:var(--surface)}.admin-chip>span,.avatar{display:grid;place-items:center;background:var(--soft-blue);color:var(--primary);font-weight:800;border-radius:11px;width:42px;height:42px}.admin-chip b,.admin-chip small{display:block;font-size:11px}.admin-chip small{color:var(--muted);margin-top:3px}.settings-layout{display:grid;grid-template-columns:235px minmax(0,1fr);gap:18px;align-items:start}.settings-nav,.settings-content{background:var(--surface);border:1px solid var(--border);border-radius:15px}.settings-nav{padding:10px;display:flex;flex-direction:column;gap:4px}.settings-nav button{display:flex;align-items:center;gap:11px;border:0;border-radius:9px;padding:12px 11px;background:transparent;color:var(--muted);font-size:11px;font-weight:700;text-align:left;cursor:pointer}.settings-nav button.active{background:var(--soft-blue);color:var(--primary)}.settings-content{padding:24px;min-height:400px}.section-title{margin-bottom:22px}.section-title h2{font-size:17px;margin:0 0 6px}.account-summary{display:flex;align-items:center;gap:14px;padding:16px;background:var(--background,var(--surface));border:1px solid var(--border);border-radius:12px;margin-bottom:22px}.avatar{width:55px;height:55px;font-size:17px}.account-summary b,.account-summary small,.account-summary span{display:block}.account-summary b{font-size:14px}.account-summary small{font-size:11px;color:var(--muted);margin:4px 0}.account-summary span{font-size:9px;font-weight:850;letter-spacing:1px;color:var(--primary)}.settings-form{display:grid;grid-template-columns:1fr 1fr;gap:16px}.settings-form label{display:flex;flex-direction:column;gap:7px;font-size:11px;font-weight:700}.settings-form label:nth-child(3){grid-column:1/-1}.settings-form input{width:100%;box-sizing:border-box;padding:11px 12px;border:1px solid var(--border);border-radius:9px;background:var(--background,var(--surface));color:var(--text);font-size:12px;outline:none}.settings-form input:focus{border-color:var(--primary)}.settings-form label small{font-size:10px;color:var(--muted);font-weight:400}.form-actions{grid-column:1/-1;display:flex;justify-content:flex-end;margin-top:8px}.primary{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:9px;background:var(--primary);color:white;padding:11px 15px;font-size:11px;font-weight:750;cursor:pointer}.primary:disabled{opacity:.6;cursor:wait}.preference-list{display:flex;flex-direction:column}.preference{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:15px 0;border-bottom:1px solid var(--border);cursor:pointer}.preference b,.preference small{display:block}.preference b{font-size:12px}.preference small{font-size:10px;color:var(--muted);margin-top:4px}.preference input{width:17px;height:17px;accent-color:var(--primary)}.helper{font-size:10px;color:var(--muted);line-height:1.5;margin-top:15px}.theme-choice{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:14px 0;border-bottom:1px solid var(--border)}.theme-choice>div{display:grid;grid-template-columns:55px 1fr;column-gap:12px;align-items:center}.theme-preview{grid-row:span 2;width:55px;height:42px;border:1px solid var(--border);border-radius:7px;padding:6px;display:flex;flex-direction:column;gap:4px}.theme-preview i{height:5px;border-radius:4px;background:#8ab5e8}.theme-preview.light{background:#fff}.theme-preview.dark{background:#1d2938}.theme-choice b{font-size:11px}.theme-choice small{font-size:10px;color:var(--muted)}.theme-choice button{border:1px solid var(--border);border-radius:8px;padding:8px 11px;background:var(--surface);color:var(--text);font-size:10px;font-weight:700;cursor:pointer}.theme-choice button.selected{border-color:var(--primary);background:var(--soft-blue);color:var(--primary)}.feedback{padding:11px 13px;border-radius:9px;font-size:11px;margin-bottom:14px}.feedback.success{background:#edf9f1;color:#247849;border:1px solid #ccebd6}.feedback.error{background:#fff0f0;color:#ae3945;border:1px solid #efc6ca}@media(max-width:760px){.settings-layout{grid-template-columns:1fr}.settings-nav{display:grid;grid-template-columns:1fr 1fr}.settings-head{align-items:flex-start;flex-direction:column}}@media(max-width:520px){.settings-content{padding:16px}.settings-form{grid-template-columns:1fr}.settings-form label:nth-child(3){grid-column:auto}.settings-nav{grid-template-columns:1fr}}
</style>
