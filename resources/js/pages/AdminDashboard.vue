<script setup>
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps({ section: { type: String, default: 'overview' } });
const emit = defineEmits(['navigate']);
const stats = ref({ users: 0, talents: 0, recruiters: 0, companies: 0, jobs: 0, active_jobs: 0, applications: 0, interviews: 0 });
const recentUsers = ref([]);
const recentJobs = ref([]);
const rows = ref([]);
const pagination = ref(null);
const loading = ref(false);
const error = ref('');
const search = ref('');
const roleFilter = ref('');
const statusFilter = ref('');
const busyJobId = ref(null);

const title = computed(() => ({
    overview: 'Admin Overview',
    'admin-users': 'User Management',
    'admin-companies': 'Company Management',
    'admin-jobs': 'Job Management',
    'admin-applications': 'Application Monitoring'
}[props.section] || 'Admin Overview'));

function csrfHeaders() {
    return {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
    };
}

async function request(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: { ...csrfHeaders(), ...(options.headers || {}) }
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || data.success === false) throw new Error(data.message || `Request failed (${response.status})`);
    return data;
}

async function loadOverview() {
    loading.value = true; error.value = '';
    try {
        const data = await request('/admin/overview');
        stats.value = data.stats || stats.value;
        recentUsers.value = data.recent_users || [];
        recentJobs.value = data.recent_jobs || [];
    } catch (e) { error.value = e.message; }
    finally { loading.value = false; }
}

async function loadList(page = 1) {
    if (props.section === 'overview') return;
    loading.value = true; error.value = '';
    try {
        const endpoints = {
            'admin-users': '/admin/users',
            'admin-companies': '/admin/companies',
            'admin-jobs': '/admin/jobs',
            'admin-applications': '/admin/applications'
        };
        const params = new URLSearchParams({ page: String(page) });
        if (search.value.trim()) params.set('search', search.value.trim());
        if (props.section === 'admin-users' && roleFilter.value) params.set('role', roleFilter.value);
        if ((props.section === 'admin-jobs' || props.section === 'admin-applications') && statusFilter.value) params.set('status', statusFilter.value);
        const data = await request(`${endpoints[props.section]}?${params}`);
        rows.value = data.data?.data || [];
        pagination.value = data.data || null;
    } catch (e) { error.value = e.message; }
    finally { loading.value = false; }
}

async function refresh() {
    if (props.section === 'overview') await loadOverview();
    else await loadList();
}

let searchTimer;
watch(() => props.section, () => { search.value = ''; roleFilter.value = ''; statusFilter.value = ''; refresh(); }, { immediate: true });
watch([search, roleFilter, statusFilter], () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadList(), 300);
});

async function updateJobStatus(job) {
    const next = job.status === 'open' ? 'closed' : 'open';
    if (!confirm(`Change "${job.title}" status to ${next}?`)) return;
    busyJobId.value = job.id;
    error.value = '';
    try {
        await request(`/admin/jobs/${job.id}/status`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: next })
        });
        await loadList(pagination.value?.current_page || 1);
    } catch (e) { error.value = e.message; }
    finally { busyJobId.value = null; }
}

function formatDate(value) {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}
function roleLabel(role) {
    return ({ talent: 'Talent', company: 'Recruiter', admin: 'Admin' })[role] || role;
}
</script>

<template>
<div class="admin-workspace">
    <header class="admin-heading">
        <div>
            <span class="eyebrow">TALENTMATCH ADMINISTRATION</span>
            <h1>{{ title }}</h1>
            <p>Monitor platform activity and manage TalentMatch data.</p>
        </div>
        <button class="refresh-btn" @click="refresh" :disabled="loading">
            <AppIcon name="refresh-cw" :size="16"/> Refresh
        </button>
    </header>

    <div v-if="error" class="admin-alert">{{ error }}</div>

    <template v-if="section === 'overview'">
        <div class="stats-grid">
            <article class="stat-card"><span class="stat-icon blue"><AppIcon name="users" :size="20"/></span><small>Total Users</small><strong>{{ stats.users }}</strong><p>{{ stats.talents }} talent · {{ stats.recruiters }} recruiter</p></article>
            <article class="stat-card"><span class="stat-icon purple"><AppIcon name="building-2" :size="20"/></span><small>Companies</small><strong>{{ stats.companies }}</strong><p>Registered organizations</p></article>
            <article class="stat-card"><span class="stat-icon orange"><AppIcon name="briefcase-business" :size="20"/></span><small>Job Postings</small><strong>{{ stats.jobs }}</strong><p>{{ stats.active_jobs }} currently open</p></article>
            <article class="stat-card"><span class="stat-icon green"><AppIcon name="clipboard-list" :size="20"/></span><small>Applications</small><strong>{{ stats.applications }}</strong><p>{{ stats.interviews }} at interview stage</p></article>
        </div>
        <div class="admin-columns">
            <section class="admin-panel">
                <div class="panel-heading"><div><h2>Recent Users</h2><p>Latest accounts registered on the platform.</p></div><button class="link-btn" @click="emit('navigate','admin-users')">View all <AppIcon name="arrow-right" :size="14"/></button></div>
                <div v-if="recentUsers.length" class="table-wrap"><table><thead><tr><th>User</th><th>Role</th><th>Joined</th></tr></thead><tbody><tr v-for="user in recentUsers" :key="user.id"><td><b>{{ user.name }}</b><small>{{ user.email }}</small></td><td><span class="role-pill">{{ roleLabel(user.role) }}</span></td><td>{{ formatDate(user.created_at) }}</td></tr></tbody></table></div>
                <div v-else class="empty-state">No user records available.</div>
            </section>
            <section class="admin-panel">
                <div class="panel-heading"><div><h2>Latest Job Posts</h2><p>Recently published opportunities.</p></div><button class="link-btn" @click="emit('navigate','admin-jobs')">View all <AppIcon name="arrow-right" :size="14"/></button></div>
                <div v-if="recentJobs.length" class="compact-list"><div v-for="job in recentJobs" :key="job.id" class="compact-row"><span class="list-icon"><AppIcon name="briefcase-business" :size="17"/></span><div><b>{{ job.title }}</b><small>{{ job.company?.name || 'Company' }} · {{ job.location }}</small></div><span :class="['status-pill',job.status]">{{ job.status }}</span></div></div>
                <div v-else class="empty-state">No job postings available.</div>
            </section>
        </div>
    </template>

    <template v-else>
        <section class="admin-panel list-panel">
            <div class="toolbar">
                <label class="search-box"><AppIcon name="search" :size="17"/><input v-model="search" placeholder="Search records..."></label>
                <select v-if="section === 'admin-users'" v-model="roleFilter"><option value="">All roles</option><option value="talent">Talent</option><option value="company">Recruiter</option><option value="admin">Admin</option></select>
                <select v-if="section === 'admin-jobs' || section === 'admin-applications'" v-model="statusFilter">
                    <option value="">All statuses</option>
                    <template v-if="section === 'admin-jobs'"><option value="open">Open</option><option value="closed">Closed</option></template>
                    <template v-else><option v-for="s in ['pending','reviewed','interview','accepted','rejected']" :value="s">{{ s }}</option></template>
                </select>
            </div>
            <div v-if="loading" class="empty-state"><AppIcon name="loader-circle" /> Loading records...</div>
            <div v-else-if="!rows.length" class="empty-state">No records found.</div>
            <div v-else class="table-wrap">
                <table v-if="section === 'admin-users'"><thead><tr><th>User</th><th>Email</th><th>Role</th><th>Registered</th></tr></thead><tbody><tr v-for="u in rows" :key="u.id"><td><b>{{ u.name }}</b><small>@{{ u.username || '—' }}</small></td><td>{{ u.email }}</td><td><span class="role-pill">{{ roleLabel(u.role) }}</span></td><td>{{ formatDate(u.created_at) }}</td></tr></tbody></table>
                <table v-else-if="section === 'admin-companies'"><thead><tr><th>Company</th><th>Industry</th><th>Location</th><th>Recruiter</th><th>Jobs</th></tr></thead><tbody><tr v-for="c in rows" :key="c.id"><td><b>{{ c.name }}</b><small>{{ c.website || 'No website' }}</small></td><td>{{ c.industry || '—' }}</td><td>{{ c.location || '—' }}</td><td>{{ c.owner?.name || '—' }}</td><td>{{ c.job_postings_count }}</td></tr></tbody></table>
                <table v-else-if="section === 'admin-jobs'"><thead><tr><th>Position</th><th>Company</th><th>Location</th><th>Applications</th><th>Status</th><th>Action</th></tr></thead><tbody><tr v-for="j in rows" :key="j.id"><td><b>{{ j.title }}</b><small>Job #{{ j.id }}</small></td><td>{{ j.company?.name || '—' }}</td><td>{{ j.location }}</td><td>{{ j.applications_count }}</td><td><span :class="['status-pill',j.status]">{{ j.status }}</span></td><td><button class="action-btn" :disabled="busyJobId === j.id" @click="updateJobStatus(j)">{{ j.status === 'open' ? 'Close' : 'Reopen' }}</button></td></tr></tbody></table>
                <table v-else><thead><tr><th>Talent</th><th>Position</th><th>Company</th><th>Status</th><th>Applied</th></tr></thead><tbody><tr v-for="a in rows" :key="a.id"><td><b>{{ a.talent?.name || '—' }}</b><small>{{ a.talent?.email || '' }}</small></td><td>{{ a.job_posting?.title || '—' }}</td><td>{{ a.job_posting?.company?.name || '—' }}</td><td><span :class="['status-pill',a.status]">{{ a.status }}</span></td><td>{{ formatDate(a.created_at) }}</td></tr></tbody></table>
            </div>
            <footer v-if="pagination && pagination.last_page > 1" class="pagination"><span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span><div><button :disabled="!pagination.prev_page_url" @click="loadList(pagination.current_page - 1)">Previous</button><button :disabled="!pagination.next_page_url" @click="loadList(pagination.current_page + 1)">Next</button></div></footer>
        </section>
    </template>
    <div v-if="loading && section === 'overview'" class="loading-line">Refreshing dashboard data...</div>
</div>
</template>

<style scoped>
.admin-workspace{width:100%;color:var(--text);padding:2px 0 28px}
.admin-heading{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:25px}
.eyebrow{display:block;color:var(--primary);font-size:10px;font-weight:850;letter-spacing:1.6px;margin-bottom:9px}
.admin-heading h1{font-size:27px;margin:0 0 7px;font-weight:760}
.admin-heading p{font-size:13px;color:var(--muted);margin:0}
.refresh-btn,.action-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text);padding:10px 13px;font-size:11px;font-weight:700;cursor:pointer}
.refresh-btn:disabled,.action-btn:disabled{opacity:.55;cursor:wait}
.stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:22px}
.stat-card,.admin-panel{background:var(--surface);border:1px solid var(--border);border-radius:15px}
.stat-card{padding:18px;display:flex;flex-direction:column;align-items:flex-start;gap:8px}
.stat-icon,.list-icon{width:38px;height:38px;display:grid;place-items:center;border-radius:11px;margin-bottom:5px}
.stat-icon.blue{background:#eaf2ff;color:#1760b8}.stat-icon.purple{background:#f1ebff;color:#8054c8}.stat-icon.orange{background:#fff1e3;color:#d88735}.stat-icon.green{background:#e7f7ef;color:#2c9b69}
.stat-card small{font-size:11px;color:var(--muted)}.stat-card strong{font-size:27px;color:var(--text);font-weight:800}.stat-card p{font-size:10px;color:var(--muted);margin:0}
.admin-columns{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.admin-panel{padding:19px;min-width:0}.panel-heading{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:14px}
.panel-heading h2{font-size:15px;margin:0 0 5px}.panel-heading p{font-size:10px;color:var(--muted);margin:0}
.link-btn{display:flex;align-items:center;gap:5px;border:0;background:none;color:var(--primary);font-size:11px;font-weight:750;cursor:pointer}
.table-wrap{width:100%;overflow-x:auto}table{width:100%;border-collapse:collapse;text-align:left;font-size:11px}th{color:var(--muted);font-size:9px;text-transform:uppercase;letter-spacing:.6px;font-weight:800;padding:10px 8px;border-bottom:1px solid var(--border)}td{padding:12px 8px;border-bottom:1px solid var(--border);color:var(--text);white-space:nowrap}td b{display:block;font-size:11px}td small{display:block;color:var(--muted);font-size:9px;margin-top:4px}
.role-pill,.status-pill{display:inline-flex;padding:5px 8px;border-radius:20px;background:var(--soft-blue);color:var(--primary);font-size:9px;font-weight:750;text-transform:capitalize}.status-pill.open,.status-pill.accepted{background:#e8f7ef;color:#278657}.status-pill.closed,.status-pill.rejected{background:#fff0f0;color:#b94a54}.status-pill.pending{background:#fff5e5;color:#a16a19}
.compact-list{display:grid}.compact-row{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border)}.compact-row .list-icon{flex:0 0 34px;width:34px;height:34px;background:var(--soft-blue);color:var(--primary);margin:0}.compact-row div{flex:1;min-width:0}.compact-row b{display:block;font-size:11px}.compact-row small{display:block;color:var(--muted);font-size:9px;margin-top:4px}
.toolbar{display:flex;gap:10px;margin-bottom:16px}.search-box{display:flex;align-items:center;gap:8px;flex:1;min-width:180px;border:1px solid var(--border);border-radius:9px;padding:0 11px;color:var(--muted)}.search-box input{width:100%;border:0;outline:0;background:transparent;color:var(--text);padding:11px 0;font-size:11px}.toolbar select{border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text);padding:0 12px;font-size:11px}
.action-btn{padding:7px 10px;color:var(--primary)}.empty-state{min-height:130px;display:flex;align-items:center;justify-content:center;gap:9px;color:var(--muted);font-size:12px}.pagination{display:flex;justify-content:space-between;align-items:center;gap:10px;padding-top:15px;color:var(--muted);font-size:10px}.pagination div{display:flex;gap:7px}.pagination button{border:1px solid var(--border);border-radius:8px;padding:7px 10px;background:var(--surface);color:var(--text);font-size:10px;cursor:pointer}.pagination button:disabled{opacity:.4;cursor:not-allowed}.admin-alert{padding:12px 14px;background:#fff0f0;color:#b13c48;border:1px solid #efc6ca;border-radius:9px;font-size:12px;margin-bottom:16px}.loading-line{font-size:10px;color:var(--muted);margin-top:10px}
@media(max-width:1050px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.admin-columns{grid-template-columns:1fr}}
@media(max-width:600px){.admin-heading{align-items:flex-start;flex-direction:column}.stats-grid{grid-template-columns:1fr 1fr;gap:9px}.stat-card{padding:13px}.stat-card strong{font-size:22px}.admin-panel{padding:13px}.toolbar{flex-direction:column}.toolbar select{min-height:38px}}
</style>
