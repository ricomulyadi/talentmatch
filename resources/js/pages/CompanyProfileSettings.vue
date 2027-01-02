<script setup>
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    user: { type: Object, default: () => ({}) }
});
const emit = defineEmits(['profile-updated']);

const loading = ref(true);
const saving = ref(false);
const editing = ref(false);
const error = ref('');
const success = ref('');
const logoFile = ref(null);
const removeLogo = ref(false);
const fileInput = ref(null);

const form = ref({
    contact_name: props.user?.name || '',
    email: props.user?.email || '',
    phone: props.user?.phone || '',
    name: '',
    industry: '',
    location: '',
    website: '',
    description: '',
    logo: null
});

const initials = computed(() => (form.value.name || 'Company')
    .trim().split(/\s+/).slice(0, 2).map(x => x[0]?.toUpperCase()).join('') || 'CO');

const logoUrl = computed(() => {
    if (logoFile.value) return URL.createObjectURL(logoFile.value);
    if (!form.value.logo) return '';
    return form.value.logo.startsWith('http')
        ? form.value.logo
        : `/storage/${String(form.value.logo).replace(/^\/+/, '')}`;
});

async function load() {
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch('/recruiter/company-profile', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Failed to load company profile.');
        Object.assign(form.value, {
            contact_name: data.user?.name || '',
            email: data.user?.email || '',
            phone: data.user?.phone || '',
            name: data.company?.name || '',
            industry: data.company?.industry || '',
            location: data.company?.location || '',
            website: data.company?.website || '',
            description: data.company?.description || '',
            logo: data.company?.logo || null
        });
        emit('profile-updated', data.user || {});
    } catch (e) {
        error.value = e.message || 'Unable to load company profile.';
    } finally {
        loading.value = false;
    }
}

function chooseLogo(event) {
    logoFile.value = event.target.files?.[0] || null;
    if (logoFile.value) removeLogo.value = false;
}

async function save() {
    saving.value = true;
    error.value = '';
    success.value = '';
    try {
        const body = new FormData();
        for (const key of ['contact_name', 'email', 'phone', 'name', 'industry', 'location', 'website', 'description']) {
            body.append(key, form.value[key] || '');
        }
        if (logoFile.value) body.append('logo', logoFile.value);
        body.append('remove_logo', removeLogo.value ? '1' : '0');

        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const response = await fetch('/recruiter/company-profile', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token,
                'X-HTTP-Method-Override': 'PUT'
            },
            body
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
            const validation = data.errors ? Object.values(data.errors).flat().join(' ') : '';
            throw new Error(validation || data.message || 'Failed to save company profile.');
        }
        form.value.logo = data.company?.logo || null;
        logoFile.value = null;
        removeLogo.value = false;
        editing.value = false;
        success.value = data.message || 'Company profile saved.';
        emit('profile-updated', data.user || {});
    } catch (e) {
        error.value = e.message || 'Unable to save company profile.';
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="company-profile-settings">
        <header class="page-heading">
            <div>
                <span class="eyebrow">COMPANY IDENTITY</span>
                <h1>Company Profile</h1>
                <p>Build your company presence and help talent understand your organization.</p>
            </div>
            <button class="primary-button" @click="editing = !editing" :disabled="loading">
                <AppIcon :name="editing ? 'x' : 'pencil'" :size="16" />
                {{ editing ? 'Cancel Editing' : 'Edit Profile' }}
            </button>
        </header>

        <div v-if="loading" class="state-message"><AppIcon name="loader-circle" /> Loading company profile...</div>
        <div v-else>
            <div v-if="error" class="notice error">{{ error }}</div>
            <div v-if="success" class="notice success">{{ success }}</div>

            <div class="profile-layout">
                <main class="profile-panel">
                    <section class="identity">
                        <div class="logo-box">
                            <img v-if="logoUrl" :src="logoUrl" alt="Company logo">
                            <span v-else>{{ initials }}</span>
                        </div>
                        <div class="identity-copy">
                            <h2>{{ form.name || 'Your Company' }}</h2>
                            <p>{{ form.industry || 'Industry not specified' }}</p>
                            <small>{{ form.location || 'Location not specified' }}</small>
                        </div>
                    </section>

                    <div v-if="editing" class="logo-actions">
                        <input ref="fileInput" type="file" accept="image/png,image/jpeg,image/webp" @change="chooseLogo">
                        <button v-if="form.logo || logoFile" class="text-button" type="button" @click="logoFile = null; removeLogo = true">Remove logo</button>
                        <small>PNG, JPG, or WEBP · maximum 2 MB</small>
                    </div>

                    <section class="form-section">
                        <h3>Company Information</h3>
                        <div class="form-grid">
                            <label class="field full">Company Name
                                <input v-model="form.name" :readonly="!editing" placeholder="Enter company name">
                            </label>
                            <label class="field">Industry
                                <input v-model="form.industry" :readonly="!editing" placeholder="e.g. Information Technology">
                            </label>
                            <label class="field">Company Location
                                <input v-model="form.location" :readonly="!editing" placeholder="City, Country">
                            </label>
                            <label class="field full">Website
                                <input v-model="form.website" :readonly="!editing" placeholder="https://company.com">
                            </label>
                            <label class="field full">About Company
                                <textarea v-model="form.description" :readonly="!editing" rows="5" placeholder="Tell talent about your company, culture, and work."></textarea>
                            </label>
                        </div>
                    </section>

                    <section class="form-section">
                        <h3>Recruiter Contact</h3>
                        <div class="form-grid">
                            <label class="field">Contact Person
                                <input v-model="form.contact_name" :readonly="!editing">
                            </label>
                            <label class="field">Business Email
                                <input v-model="form.email" type="email" :readonly="!editing">
                            </label>
                            <label class="field full">Phone Number
                                <input v-model="form.phone" :readonly="!editing" placeholder="Optional">
                            </label>
                        </div>
                    </section>

                    <div v-if="editing" class="form-actions">
                        <button class="secondary-button" type="button" @click="load" :disabled="saving">Discard</button>
                        <button class="primary-button" type="button" @click="save" :disabled="saving">
                            <AppIcon :name="saving ? 'loader-circle' : 'save'" :size="16" />
                            {{ saving ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </main>

                <aside class="side-column">
                    <section class="side-card">
                        <span class="side-icon"><AppIcon name="building-2" :size="20" /></span>
                        <h3>Company visibility</h3>
                        <p>Your company information can be shown to talent in company and job discovery experiences.</p>
                        <div class="visibility"><i></i> Company profile available</div>
                    </section>
                    <section class="side-card">
                        <span class="side-icon"><AppIcon name="lightbulb" :size="20" /></span>
                        <h3>Profile tips</h3>
                        <ul>
                            <li>Use your official company name.</li>
                            <li>Add a clear company description.</li>
                            <li>Keep your contact information current.</li>
                            <li>Use a recognizable company logo.</li>
                        </ul>
                    </section>
                </aside>
            </div>
        </div>
    </div>
</template>

<style scoped>
.company-profile-settings{width:100%;color:var(--text)}
.page-heading{display:flex;align-items:center;justify-content:space-between;gap:20px;margin:0 0 26px}
.eyebrow{display:block;color:var(--primary);font-size:10px;font-weight:800;letter-spacing:1.6px;margin-bottom:10px}
.page-heading h1{font-size:27px;font-weight:750;margin:0 0 8px}
.page-heading p{color:var(--muted);font-size:13px;margin:0}
.profile-layout{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(250px,.75fr);gap:22px;align-items:start}
.profile-panel,.side-card{background:var(--surface);border:1px solid var(--border);border-radius:16px}
.profile-panel{padding:26px}
.identity{display:flex;align-items:center;gap:18px;padding-bottom:24px;border-bottom:1px solid var(--border)}
.logo-box{width:82px;height:82px;flex:0 0 82px;border-radius:18px;background:var(--soft-blue);color:var(--primary);display:grid;place-items:center;font-size:25px;font-weight:800;overflow:hidden}
.logo-box img{width:100%;height:100%;object-fit:cover}
.identity-copy h2{font-size:21px;margin:0 0 5px}.identity-copy p{color:var(--primary);font-weight:650;margin:0 0 5px;font-size:13px}.identity-copy small{color:var(--muted);font-size:11px}
.form-section{padding-top:23px}.form-section h3{font-size:15px;margin:0 0 17px}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.field{display:flex;flex-direction:column;gap:8px;font-size:11px;font-weight:700}
.field.full{grid-column:1/-1}
.field input,.field textarea{width:100%;box-sizing:border-box;border:1px solid var(--border);border-radius:10px;padding:12px 13px;background:var(--background,var(--surface));color:var(--text);font:inherit;font-size:12px;outline:none}
.field input:focus,.field textarea:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(23,96,184,.09)}
.field input[readonly],.field textarea[readonly]{background:var(--background,var(--surface));color:var(--text);opacity:.88}
.field textarea{resize:vertical;line-height:1.6}
.logo-actions{display:flex;flex-direction:column;align-items:flex-start;gap:7px;padding:16px 0 0;color:var(--muted);font-size:10px}
.logo-actions input{max-width:100%;font-size:11px}.text-button{border:0;background:none;color:var(--primary);font-size:11px;font-weight:700;cursor:pointer}
.form-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:25px;padding-top:20px;border-top:1px solid var(--border)}
.primary-button,.secondary-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:9px;padding:11px 15px;font-size:12px;font-weight:700;cursor:pointer}
.primary-button{border:1px solid var(--primary);background:var(--primary);color:#fff}.primary-button:disabled,.secondary-button:disabled{opacity:.6;cursor:not-allowed}
.secondary-button{border:1px solid var(--border);background:var(--surface);color:var(--text)}
.side-column{display:flex;flex-direction:column;gap:16px}.side-card{padding:20px}.side-icon{width:39px;height:39px;display:grid;place-items:center;border-radius:10px;background:var(--soft-blue);color:var(--primary)}
.side-card h3{font-size:14px;margin:14px 0 8px}.side-card p,.side-card li{font-size:11px;line-height:1.65;color:var(--muted)}
.side-card ul{padding-left:17px;margin:10px 0 0}.visibility{display:flex;align-items:center;gap:8px;font-size:11px;font-weight:700;margin-top:16px}.visibility i{width:8px;height:8px;border-radius:50%;background:#2ba879}
.notice{padding:12px 15px;border-radius:10px;margin-bottom:15px;font-size:12px}.notice.error{background:#fff1f1;color:#b83242;border:1px solid #f0c4c4}.notice.success{background:#effaf3;color:#287b49;border:1px solid #c9e9d4}
.state-message{min-height:160px;display:flex;align-items:center;justify-content:center;gap:10px;color:var(--muted);font-size:13px}
@media(max-width:900px){.profile-layout{grid-template-columns:1fr}.side-column{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.page-heading{align-items:flex-start;flex-direction:column}.profile-panel{padding:17px}.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}.side-column{grid-template-columns:1fr}.identity{align-items:flex-start}.logo-box{width:65px;height:65px;flex-basis:65px}}
</style>
