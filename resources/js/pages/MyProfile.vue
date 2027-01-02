<script setup>
import { ref, computed, onMounted } from 'vue';

const props = defineProps({
    user: {
        type: Object,
        default: () => ({})
    }
});

const emit = defineEmits(['profile-updated']);

const profile = ref({
    name: props.user?.name || '',
    username: props.user?.username || '',
    email: props.user?.email || '',
    location: '',
    headline: '',
    bio: '',
    education: '',
    university: '',
    experience: '',
    interests: [],
    career_goals: '',
    work_preferences: []
});

const skills = ref([]);
const newSkill = ref('');
const newInterest = ref('');
const editing = ref(false);
const saved = ref(false);
const isLoading = ref(true);
const isSaving = ref(false);
const errorMessage = ref('');
const originalProfile = ref({});
const originalSkills = ref([]);

const hasChanges = computed(() =>
    JSON.stringify(profile.value) !== JSON.stringify(originalProfile.value) ||
    JSON.stringify(skills.value) !== JSON.stringify(originalSkills.value)
);

const workPreferenceOptions = ['Remote', 'Hybrid', 'Onsite'];

function cloneProfile(data) {
    return {
        ...data,
        interests: [...(data.interests || [])],
        work_preferences: [...(data.work_preferences || [])]
    };
}

const initials = computed(() => {
    return (profile.value.name || 'Talent Match')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(part => part.charAt(0).toUpperCase())
        .join('') || 'TM';
});

const accountLabel = computed(() =>
    props.user?.role === 'company' ? 'RECRUITER ACCOUNT' : 'TALENT ACCOUNT'
);

const completion = computed(() => {
    const fields = [
        profile.value.name,
        profile.value.username,
        profile.value.email,
        profile.value.location,
        profile.value.headline,
        profile.value.bio,
        profile.value.education,
        profile.value.university,
        profile.value.experience,
        profile.value.interests.length,
        profile.value.career_goals,
        profile.value.work_preferences.length
    ];

    const completedFields = fields.filter(value =>
        typeof value === 'number'
            ? value > 0
            : String(value || '').trim().length > 0
    ).length;
    const skillScore = skills.value.length > 0 ? 1 : 0;

    return Math.round(
        ((completedFields + skillScore) / (fields.length + 1)) * 100
    );
});

function applyServerData(data) {
    const user = data.user || {};
    const details = data.profile || {};

    profile.value = {
        name: user.name || '',
        username: user.username || '',
        email: user.email || '',
        location: details.location || '',
        headline: details.headline || '',
        bio: details.bio || '',
        education: details.education || '',
        university: details.university || '',
        experience: details.current_position || '',
        interests: Array.isArray(details.interests) ? [...details.interests] : [],
        career_goals: details.career_goals || '',
        work_preferences: Array.isArray(details.work_preferences)
            ? [...details.work_preferences]
            : []
    };

    skills.value = Array.isArray(data.skills) ? [...data.skills] : [];
    originalProfile.value = cloneProfile(profile.value);
    originalSkills.value = [...skills.value];

    if (data.user) {
        emit('profile-updated', data.user);
    }
}

async function loadProfile() {
    isLoading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch('/talent/profile', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'Tidak dapat memuat profil.');
        }

        applyServerData(data);
    } catch (error) {
        console.error('Load profile error:', error);
        errorMessage.value = error.message || 'Gagal memuat profil.';
    } finally {
        isLoading.value = false;
    }
}

function addSkill() {
    const skill = newSkill.value.trim();
    if (!skill) return;

    const exists = skills.value.some(
        item => item.toLowerCase() === skill.toLowerCase()
    );

    if (!exists && skills.value.length < 30) skills.value.push(skill);
    newSkill.value = '';
}

function removeSkill(index) {
    skills.value.splice(index, 1);
}

function addInterest() {
    const interest = newInterest.value.trim();
    if (!interest) return;

    const exists = profile.value.interests.some(
        item => item.toLowerCase() === interest.toLowerCase()
    );

    if (!exists && profile.value.interests.length < 20) {
        profile.value.interests.push(interest);
    }

    newInterest.value = '';
}

function removeInterest(index) {
    profile.value.interests.splice(index, 1);
}

function toggleWorkPreference(preference) {
    const preferences = profile.value.work_preferences;
    const index = preferences.indexOf(preference);

    if (index >= 0) {
        preferences.splice(index, 1);
    } else {
        preferences.push(preference);
    }
}

function startEdit() {
    saved.value = false;
    errorMessage.value = '';
    editing.value = true;
}

async function saveProfile() {
    errorMessage.value = '';
    saved.value = false;

    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    if (!csrfToken) {
        errorMessage.value = 'CSRF token tidak ditemukan. Muat ulang halaman.';
        return;
    }

    isSaving.value = true;

    try {
        const payload = {
            name: profile.value.name.trim(),
            username: profile.value.username.trim(),
            email: profile.value.email.trim(),
            location: profile.value.location,
            headline: profile.value.headline,
            bio: profile.value.bio,
            education: profile.value.education,
            university: profile.value.university,
            current_position: profile.value.experience,
            skills: skills.value,
            interests: profile.value.interests,
            career_goals: profile.value.career_goals,
            work_preferences: profile.value.work_preferences
        };

        const response = await fetch('/talent/profile', {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(payload)
        });

        const data = await response.json();

        if (!response.ok) {
            if (data.errors) {
                errorMessage.value = Object.values(data.errors).flat()[0] || data.message;
            } else {
                errorMessage.value = data.message || 'Profil gagal disimpan.';
            }
            return;
        }

        applyServerData(data);
        editing.value = false;
        saved.value = true;
    } catch (error) {
        console.error('Save profile error:', error);
        errorMessage.value = 'Terjadi kesalahan saat menyimpan profil. Silakan coba lagi.';
    } finally {
        isSaving.value = false;
    }
}

function cancelEdit() {
    profile.value = cloneProfile(originalProfile.value);
    skills.value = [...originalSkills.value];
    newSkill.value = '';
    newInterest.value = '';
    editing.value = false;
    errorMessage.value = '';
}

onMounted(loadProfile);
</script>

<template>
    <div class="profile-page">

        <div class="profile-heading">
            <div>
                <span class="profile-eyebrow">YOUR IDENTITY</span>
                <h1>My Profile</h1>
                <p>Build your professional identity and showcase your potential.</p>
            </div>

            <button
                v-if="!editing"
                class="profile-edit-btn"
                @click="startEdit"
            >
                <AppIcon name="edit-3" :size="15" /> Edit Profile
            </button>

            <div v-else class="editing-indicator">
                <span class="editing-indicator-dot"></span>
                Editing mode
            </div>
        </div>

        <div v-if="saved" class="profile-success">
            ✓ Your profile has been saved successfully.
        </div>

        <div v-if="errorMessage" class="profile-error" role="alert">
            {{ errorMessage }}
        </div>

        <div v-if="isLoading" class="profile-loading">
            Loading your profile...
        </div>

        <div v-else class="profile-layout">

            <div class="profile-main">

                <!-- PERSONAL INFORMATION -->
                <section class="profile-card">
                    <div class="profile-card-heading">
                        <div>
                            <h2>Personal Information</h2>
                            <p>Your basic account information.</p>
                        </div>
                        <span class="profile-section-icon"><AppIcon name="user-round" :size="20" /></span>
                    </div>

                    <div class="profile-identity">
                        <div class="profile-photo">{{ initials }}</div>
                        <div>
                            <h3>{{ profile.name }}</h3>
                            <p>@{{ profile.username }}</p>
                            <span class="profile-role">
                                {{ accountLabel }}
                            </span>
                        </div>
                    </div>

                    <div class="profile-fields">
                        <label>
                            Full Name
                            <input v-model="profile.name" :disabled="!editing" placeholder="Your full name">
                        </label>

                        <label>
                            Username
                            <input v-model="profile.username" :disabled="!editing" placeholder="Your username">
                        </label>

                        <label>
                            Email Address
                            <input v-model="profile.email" type="email" :disabled="!editing" placeholder="Your email">
                        </label>

                        <label>
                            Location
                            <input v-model="profile.location" :disabled="!editing" placeholder="Your location">
                        </label>
                    </div>
                </section>

                <!-- PROFESSIONAL PROFILE -->
                <section class="profile-card">
                    <div class="profile-card-heading">
                        <div>
                            <h2>Professional Profile</h2>
                            <p>Tell people who you are and what you do.</p>
                        </div>
                        <span class="profile-section-icon"><AppIcon name="sparkles" :size="20" /></span>
                    </div>

                    <div class="profile-fields single-column">
                        <label>
                            Professional Headline
                            <input
                                v-model="profile.headline"
                                :disabled="!editing"
                                placeholder="e.g. UI/UX Designer"
                            >
                        </label>

                        <label>
                            About Me
                            <textarea
                                v-model="profile.bio"
                                :disabled="!editing"
                                rows="4"
                                placeholder="Tell us about yourself..."
                            ></textarea>
                        </label>
                    </div>
                </section>

                <!-- SKILLS -->
                <section class="profile-card">
                    <div class="profile-card-heading">
                        <div>
                            <h2>Skills & Expertise</h2>
                            <p>Highlight the skills that represent your abilities.</p>
                        </div>
                        <span class="profile-section-icon"><AppIcon name="code" :size="20" /></span>
                    </div>

                    <div class="skill-list">
                        <span
                            v-for="(skill, index) in skills"
                            :key="skill"
                            class="skill-chip"
                        >
                            {{ skill }}
                            <button
                                v-if="editing"
                                @click="removeSkill(index)"
                                aria-label="Remove skill"
                            >×</button>
                        </span>
                    </div>

                    <div v-if="editing" class="add-skill">
                        <input
                            v-model="newSkill"
                            placeholder="Add a skill..."
                            @keyup.enter="addSkill"
                        >
                        <button @click="addSkill">+ Add</button>
                    </div>
                </section>

                <!-- EDUCATION -->
                <section class="profile-card">
                    <div class="profile-card-heading">
                        <div>
                            <h2>Education</h2>
                            <p>Your academic background.</p>
                        </div>
                        <span class="profile-section-icon"><AppIcon name="graduation-cap" :size="20" /></span>
                    </div>

                    <div class="profile-fields">
                        <label>
                            Degree / Major
                            <input
                                v-model="profile.education"
                                :disabled="!editing"
                                placeholder="Your major"
                            >
                        </label>

                        <label>
                            Institution
                            <input
                                v-model="profile.university"
                                :disabled="!editing"
                                placeholder="Your university"
                            >
                        </label>
                    </div>
                </section>

                <!-- EXPERIENCE -->
                <section class="profile-card">
                    <div class="profile-card-heading">
                        <div>
                            <h2>Experience</h2>
                            <p>Your professional or organizational experience.</p>
                        </div>
                        <span class="profile-section-icon"><AppIcon name="briefcase-business" :size="20" /></span>
                    </div>

                    <div class="profile-fields single-column">
                        <label>
                            Current / Latest Position
                            <input
                                v-model="profile.experience"
                                :disabled="!editing"
                                placeholder="e.g. Graphic Designer"
                            >
                        </label>
                    </div>
                </section>

                <!-- SMART MATCH PREFERENCES -->
                <section class="profile-card">
                    <div class="profile-card-heading">
                        <div>
                            <h2>Smart Match Preferences</h2>
                            <p>Help us find opportunities that match your potential.</p>
                        </div>
                        <span class="profile-section-icon"><AppIcon name="target" :size="20" /></span>
                    </div>

                    <div class="profile-fields single-column">
                        <div class="preference-field">
                            <label>Areas of Interest</label>
                            <p class="preference-description">Add topics or fields that interest you.</p>

                            <div class="skill-list">
                                <span
                                    v-for="(interest, index) in profile.interests"
                                    :key="interest"
                                    class="skill-chip"
                                >
                                    {{ interest }}
                                    <button
                                        v-if="editing"
                                        type="button"
                                        @click="removeInterest(index)"
                                        aria-label="Remove interest"
                                    >×</button>
                                </span>
                                <span v-if="!profile.interests.length" class="empty-preference">
                                    No interests added yet.
                                </span>
                            </div>

                            <div v-if="editing" class="add-skill">
                                <input
                                    v-model="newInterest"
                                    placeholder="e.g. UI/UX Design"
                                    @keyup.enter="addInterest"
                                >
                                <button type="button" @click="addInterest">+ Add</button>
                            </div>
                        </div>

                        <label>
                            Career Goals
                            <textarea
                                v-model="profile.career_goals"
                                :disabled="!editing"
                                rows="4"
                                placeholder="Describe your career goals..."
                            ></textarea>
                        </label>

                        <div class="preference-field">
                            <label>Preferred Work Arrangement</label>
                            <p class="preference-description">Select the working arrangements that suit you.</p>

                            <div class="preference-options">
                                <button
                                    v-for="option in workPreferenceOptions"
                                    :key="option"
                                    type="button"
                                    class="preference-option"
                                    :class="{
                                        active: profile.work_preferences.includes(option),
                                        disabled: !editing
                                    }"
                                    :disabled="!editing"
                                    :aria-pressed="profile.work_preferences.includes(option)"
                                    @click="toggleWorkPreference(option)"
                                >
                                    <span class="preference-check">
                                        {{ profile.work_preferences.includes(option) ? '✓' : '+' }}
                                    </span>
                                    {{ option }}
                                </button>
                            </div>

                            <p v-if="!profile.work_preferences.length" class="empty-preference">
                                No work preference selected.
                            </p>
                        </div>
                    </div>
                </section>

            </div>

            <!-- PROFILE SIDEBAR -->
            <aside class="profile-side">

                <section class="profile-card completion-card">
                    <div class="completion-top">
                        <h3>Profile Strength</h3>
                        <span>{{ completion }}%</span>
                    </div>

                    <div class="completion-track">
                        <div
                            class="completion-fill"
                            :style="{ width: completion + '%' }"
                        ></div>
                    </div>

                    <p>
                        A complete profile helps you get discovered
                        by more relevant opportunities.
                    </p>
                </section>

                <section class="profile-card">
                    <h3 class="side-card-title">Profile Visibility</h3>
                    <div class="visibility-status">
                        <span class="visibility-dot"></span>
                        <strong>Public Profile</strong>
                    </div>
                    <p class="side-description">
                        Your profile can be discovered by other users.
                    </p>
                </section>

                <section class="profile-card">
                    <h3 class="side-card-title">Profile Tips</h3>

                    <div class="profile-tip">
                        <span>01</span>
                        <p>Use a clear professional headline.</p>
                    </div>

                    <div class="profile-tip">
                        <span>02</span>
                        <p>Add relevant skills and expertise.</p>
                    </div>

                    <div class="profile-tip">
                        <span>03</span>
                        <p>Describe your experience and interests.</p>
                    </div>
                </section>

            </aside>
        </div>

        <!-- STICKY SAVE BAR -->
        <Transition name="save-bar">
            <div v-if="editing" class="profile-sticky-save">
                <div class="sticky-save-inner">
                    <div class="sticky-save-status">
                        <span class="sticky-save-icon">✦</span>
                        <div>
                            <strong>{{ hasChanges ? 'Unsaved changes' : 'You are editing your profile' }}</strong>
                            <p>{{ hasChanges ? 'Save your updates when you are ready.' : 'Your changes will appear here.' }}</p>
                        </div>
                    </div>
                    <div class="sticky-save-actions">
                        <button class="profile-cancel-btn" type="button" @click="cancelEdit" :disabled="isSaving">
                            Cancel
                        </button>
                        <button class="profile-save-btn" type="button" @click="saveProfile" :disabled="isSaving || !hasChanges">
                            <AppIcon name="check" :size="15" />
                            {{ isSaving ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.profile-page {
    color: var(--text);
    padding-bottom: 24px;
}

.profile-page:has(.profile-sticky-save) {
    padding-bottom: 112px;
}

.profile-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 28px;
}

.profile-eyebrow {
    color: var(--primary);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.8px;
}

.profile-heading h1 {
    margin: 9px 0;
    font-size: 27px;
}

.profile-heading p,
.profile-card-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
}

.profile-edit-btn,
.profile-save-btn {
    padding: 12px 17px;
    border: 0;
    border-radius: 9px;
    background: #1760B8;
    color: white;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.editing-indicator {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 10px 13px;
    border: 1px solid rgba(22, 163, 74, .18);
    border-radius: 999px;
    background: rgba(22, 163, 74, .07);
    color: #168653;
    font-size: 11px;
    font-weight: 700;
}

.editing-indicator-dot,
.sticky-save-icon {
    display: inline-grid;
    place-items: center;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #16A34A;
}

.profile-cancel-btn {
    padding: 11px 16px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: var(--surface);
    color: var(--text);
    cursor: pointer;
}

.profile-success {
    padding: 13px 16px;
    margin-bottom: 20px;
    border-radius: 9px;
    background: #E7F8EF;
    color: #168653;
    font-size: 12px;
}

.profile-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 280px;
    align-items: start;
    gap: 20px;
}

.profile-main,
.profile-side {
    display: grid;
    gap: 18px;
}

.profile-card {
    position: relative;
    padding: 23px;
    border: 1px solid var(--border);
    border-radius: 16px;
    background: var(--surface);
    box-shadow: 0 4px 16px rgba(23, 43, 77, .025);
    transition: border-color .22s ease, box-shadow .22s ease, transform .22s ease;
    animation: profile-card-enter .45s ease both;
}

.profile-card:hover {
    border-color: color-mix(in srgb, var(--primary) 28%, var(--border));
    box-shadow: 0 10px 26px rgba(23, 43, 77, .06);
    transform: translateY(-2px);
}

@keyframes profile-card-enter {
    from { opacity: 0; transform: translateY(9px); }
    to { opacity: 1; transform: translateY(0); }
}

.profile-card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 22px;
}

.profile-card-heading h2 {
    margin: 0 0 7px;
    font-size: 15px;
}

.profile-section-icon {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: var(--soft-blue);
    color: var(--primary);
    font-size: 19px;
}

.profile-identity {
    display: flex;
    align-items: center;
    gap: 16px;
    padding-bottom: 22px;
    margin-bottom: 22px;
    border-bottom: 1px solid var(--border);
}

.profile-photo {
    display: grid;
    place-items: center;
    width: 66px;
    height: 66px;
    border-radius: 18px;
    background: #1760B8;
    color: white;
    font-size: 20px;
    font-weight: 800;
}

.profile-identity h3 {
    margin: 0 0 5px;
    font-size: 16px;
}

.profile-identity p {
    margin: 0 0 8px;
    color: var(--muted);
    font-size: 12px;
}

.profile-role {
    color: var(--primary);
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1px;
}

.profile-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.profile-fields.single-column {
    grid-template-columns: 1fr;
}

.profile-fields label {
    display: grid;
    gap: 9px;
    color: var(--text);
    font-size: 11px;
    font-weight: 700;
}

.profile-fields input,
.profile-fields textarea,
.add-skill input {
    width: 100%;
    min-width: 0;
    padding: 12px 13px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--bg);
    color: var(--text);
    outline: none;
    font: inherit;
    font-size: 12px;
}

.profile-fields input:focus,
.profile-fields textarea:focus,
.add-skill input:focus {
    border-color: var(--primary);
}

.profile-fields input:disabled,
.profile-fields textarea:disabled {
    opacity: 1;
    cursor: default;
}

.profile-fields textarea {
    resize: vertical;
    line-height: 1.7;
}

.skill-list {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
}

.skill-chip {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 9px 12px;
    border-radius: 7px;
    background: var(--soft-blue);
    color: var(--primary);
    font-size: 11px;
    font-weight: 600;
}

.skill-chip button {
    border: 0;
    padding: 0;
    background: transparent;
    color: inherit;
    font-size: 16px;
}

.add-skill {
    display: flex;
    gap: 9px;
    margin-top: 17px;
}

.add-skill button {
    padding: 0 15px;
    border: 0;
    border-radius: 8px;
    background: #1760B8;
    color: white;
    font-size: 11px;
    font-weight: 700;
}

.completion-top {
    display: flex;
    justify-content: space-between;
    gap: 10px;
}

.completion-top h3,
.side-card-title {
    margin: 0;
    font-size: 14px;
}

.completion-top span {
    color: var(--primary);
    font-weight: 800;
    font-size: 17px;
}

.completion-track {
    height: 8px;
    margin: 17px 0 13px;
    overflow: hidden;
    border-radius: 20px;
    background: var(--soft-blue);
}

.completion-fill {
    height: 100%;
    border-radius: inherit;
    background: #1760B8;
    transition: width .3s ease;
}

.completion-card > p,
.side-description {
    margin: 0;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.8;
}

.visibility-status {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 18px 0 10px;
    font-size: 12px;
}

.visibility-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #25A56A;
}

.profile-tip {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 20px;
}

.profile-tip span {
    color: var(--primary);
    font-size: 10px;
    font-weight: 800;
}

.profile-tip p {
    margin: 0;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
}

@media (max-width: 1000px) {
    .profile-layout {
        grid-template-columns: 1fr;
    }

    .profile-side {
        grid-template-columns: repeat(2, 1fr);
    }

    .profile-side .profile-card:last-child {
        grid-column: 1 / -1;
    }
}

@media (max-width: 600px) {
    .profile-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .profile-sticky-save {
        padding: 10px 12px calc(10px + env(safe-area-inset-bottom));
    }

    .sticky-save-inner {
        align-items: stretch;
        flex-direction: column;
        gap: 10px;
    }

    .sticky-save-status p { display: none; }

    .sticky-save-actions {
        display: grid;
        grid-template-columns: .8fr 1.2fr;
    }

    .sticky-save-actions button {
        min-height: 42px;
    }

    .profile-fields,
    .profile-side {
        grid-template-columns: 1fr;
    }

    .profile-side .profile-card:last-child {
        grid-column: auto;
    }

    .profile-card {
        padding: 18px;
    }
}


.profile-error {
    margin-bottom: 18px;
    padding: 13px 15px;
    border: 1px solid #F2B8B8;
    border-radius: 9px;
    background: #FFF1F1;
    color: #B83E3E;
    font-size: 12px;
    line-height: 1.6;
}

.profile-loading {
    padding: 35px 20px;
    border: 1px solid var(--border);
    border-radius: 13px;
    background: var(--surface);
    color: var(--muted);
    font-size: 13px;
    text-align: center;
}

.profile-save-btn:disabled {
    opacity: .55;
    cursor: not-allowed;
}

/* Fixed action bar: save is reachable from any scroll position. */
.profile-sticky-save {
    position: fixed;
    z-index: 80;
    right: 0;
    bottom: 0;
    left: 0;
    padding: 13px 24px calc(13px + env(safe-area-inset-bottom));
    border-top: 1px solid var(--border);
    background: color-mix(in srgb, var(--surface) 92%, transparent);
    box-shadow: 0 -8px 28px rgba(23, 43, 77, .09);
    backdrop-filter: blur(16px);
}

.sticky-save-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    width: min(1120px, 100%);
    margin: 0 auto;
}

.sticky-save-status {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.sticky-save-icon {
    width: 34px;
    height: 34px;
    flex: 0 0 34px;
    border-radius: 11px;
    background: var(--soft-blue);
    color: var(--primary);
    font-size: 16px;
}

.sticky-save-status strong {
    display: block;
    color: var(--text);
    font-size: 12px;
}

.sticky-save-status p {
    margin: 4px 0 0;
    color: var(--muted);
    font-size: 10px;
}

.sticky-save-actions {
    display: flex;
    align-items: center;
    gap: 9px;
    flex: 0 0 auto;
}

.sticky-save-actions .profile-save-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.save-bar-enter-active, .save-bar-leave-active { transition: opacity .2s ease, transform .2s ease; }
.save-bar-enter-from, .save-bar-leave-to { opacity: 0; transform: translateY(18px); }


/* SMART MATCH PREFERENCES */
.preference-field {
    display: grid;
    gap: 10px;
}

.preference-field > label {
    color: var(--text);
    font-size: 11px;
    font-weight: 700;
}

.preference-description {
    margin: -3px 0 5px;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.6;
}

.empty-preference {
    color: var(--muted);
    font-size: 11px;
    font-style: italic;
}

.preference-options {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.preference-option {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: var(--bg);
    color: var(--text);
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s ease;
}

.preference-option.active {
    border-color: var(--primary);
    background: var(--soft-blue);
    color: var(--primary);
}

.preference-option.disabled {
    cursor: default;
}

.preference-option:disabled {
    opacity: 1;
}

.preference-check {
    font-weight: 800;
}

</style>
