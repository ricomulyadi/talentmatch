<script setup>
import { ref, computed, onMounted } from 'vue';

const applications = ref([]);
const loading = ref(true);
const updatingId = ref(null);
const errorMessage = ref('');
const successMessage = ref('');
const searchQuery = ref('');
const statusFilter = ref('all');
const jobFilter = ref('all');
const selectedApplication = ref(null);

const downloadResume = (applicationId) => {
    window.location.href = `/recruiter/applications/${applicationId}/resume`;
};
const statuses = [
    { value: 'pending', label: 'Pending' },
    { value: 'reviewed', label: 'Reviewed' },
    { value: 'interview', label: 'Interview' },
    { value: 'accepted', label: 'Accepted' },
    { value: 'rejected', label: 'Rejected' },
];

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

async function request(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.method && options.method !== 'GET'
                ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() }
                : {}),
            ...options.headers,
        },
    });

    const result = await response.json().catch(() => ({}));
    if (!response.ok) {
        const validationErrors = result.errors ? Object.values(result.errors).flat().join(' ') : '';
        throw new Error(validationErrors || result.message || 'A server error occurred.');
    }
    return result;
}

async function loadApplications() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const result = await request('/recruiter/applications');
        applications.value = Array.isArray(result.data) ? result.data : [];
    } catch (error) {
        errorMessage.value = error.message || 'Failed to load applications.';
    } finally {
        loading.value = false;
    }
}

const jobs = computed(() => {
    const map = new Map();
    applications.value.forEach(application => {
        const job = application.job_posting || application.jobPosting;
        if (job?.id) map.set(job.id, job);
    });
    return [...map.values()];
});

const countByStatus = status =>
    applications.value.filter(item => item.status === status).length;

const stats = computed(() => [
    { label: 'Total Applicants', value: applications.value.length, icon: '♙', tone: 'blue' },
    { label: 'Pending Review', value: countByStatus('pending'), icon: '◷', tone: 'orange' },
    { label: 'Interview', value: countByStatus('interview'), icon: '◎', tone: 'purple' },
    { label: 'Accepted', value: countByStatus('accepted'), icon: '✓', tone: 'green' },
]);

const filteredApplications = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return applications.value.filter(application => {
        const talent = application.talent || {};
        const job = application.job_posting || application.jobPosting || {};
        const matchesQuery = !query ||
            talent.name?.toLowerCase().includes(query) ||
            talent.email?.toLowerCase().includes(query) ||
            job.title?.toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'all' || application.status === statusFilter.value;
        const matchesJob = jobFilter.value === 'all' || String(job.id) === String(jobFilter.value);

        return matchesQuery && matchesStatus && matchesJob;
    });
});

function formatDate(value) {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return new Intl.DateTimeFormat('en-GB', {
        day: 'numeric', month: 'short', year: 'numeric',
    }).format(date);
}

function initials(name) {
    return (name || 'Talent').trim().split(/\s+/).slice(0, 2)
        .map(part => part.charAt(0).toUpperCase()).join('');
}

function statusLabel(status) {
    return statuses.find(item => item.value === status)?.label || status || 'Unknown';
}

async function updateStatus(application, status) {
    if (application.status === status) return;

    updatingId.value = application.id;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        const result = await request(`/recruiter/applications/${application.id}/status`, {
            method: 'PATCH',
            body: JSON.stringify({ status }),
        });

        application.status = result.data?.status || status;
        successMessage.value = result.message || 'Application status updated.';
        if (selectedApplication.value?.id === application.id) {
            selectedApplication.value.status = application.status;
        }
    } catch (error) {
        errorMessage.value = error.message || 'Could not update application status.';
    } finally {
        updatingId.value = null;
    }
}

function openDetails(application) {
    selectedApplication.value = application;
}

function closeDetails() {
    selectedApplication.value = null;
}

onMounted(loadApplications);
</script>

<template>
    <div class="recruiter-applications">
        <header class="page-heading">
            <div>
                <span class="eyebrow">COMPANY WORKSPACE</span>
                <h1>Applications</h1>
                <p>Review candidates, manage your hiring pipeline, and keep every application moving.</p>
            </div>
            <button class="refresh-button" :disabled="loading" @click="loadApplications">
                <span>↻</span> Refresh
            </button>
        </header>

        <div v-if="successMessage" class="alert success-alert">{{ successMessage }}</div>
        <div v-if="errorMessage" class="alert error-alert">{{ errorMessage }}</div>

        <section class="stats-grid">
            <article v-for="stat in stats" :key="stat.label" class="stat-card">
                <div class="stat-icon" :class="stat.tone">{{ stat.icon }}</div>
                <div><span>{{ stat.label }}</span><strong>{{ stat.value }}</strong></div>
            </article>
        </section>

        <section class="applications-section">
            <div class="section-heading">
                <div>
                    <h2>Candidate Applications</h2>
                    <p>All candidates who applied to your job postings.</p>
                </div>
                <span class="result-count">{{ filteredApplications.length }} applicant(s)</span>
            </div>

            <div class="toolbar">
                <label class="search-box">
                    <span>⌕</span>
                    <input v-model="searchQuery" type="search" placeholder="Search candidate or job title..." />
                </label>
                <select v-model="jobFilter" aria-label="Filter by job">
                    <option value="all">All Positions</option>
                    <option v-for="job in jobs" :key="job.id" :value="String(job.id)">{{ job.title }}</option>
                </select>
                <select v-model="statusFilter" aria-label="Filter by status">
                    <option value="all">All Status</option>
                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>
            </div>

            <div v-if="loading" class="state-box">
                <div class="loader"></div>
                <p>Loading candidate applications...</p>
            </div>

            <div v-else-if="filteredApplications.length" class="candidate-list">
                <article v-for="application in filteredApplications" :key="application.id" class="candidate-card">
                    <div class="candidate-avatar">
                        <img v-if="application.talent?.avatar" :src="`/storage/${application.talent.avatar}`" alt="Candidate avatar" />
                        <span v-else>{{ initials(application.talent?.name) }}</span>
                    </div>

                    <div class="candidate-info">
                        <div class="candidate-title-row">
                            <h3>{{ application.talent?.name || 'Talent account' }}</h3>
                            <span class="status-pill" :class="`status-${application.status}`">{{ statusLabel(application.status) }}</span>
                        </div>
                        <p class="candidate-email">{{ application.talent?.email || 'Email unavailable' }}</p>
                        <div class="candidate-meta">
                            <span>▤ {{ (application.job_posting || application.jobPosting)?.title || 'Position unavailable' }}</span>
                            <span>Applied {{ formatDate(application.created_at) }}</span>
                        </div>
                    </div>

                    <div class="candidate-actions">
                        <button class="details-button" @click="openDetails(application)">View profile</button>
                        <select
                            :value="application.status"
                            :disabled="updatingId === application.id"
                            aria-label="Update application status"
                            @change="updateStatus(application, $event.target.value)"
                        >
                            <option v-for="status in statuses" :key="status.value" :value="status.value">
                                {{ status.label }}
                            </option>
                        </select>
                    </div>
                </article>
            </div>

            <div v-else class="empty-state">
                <div class="empty-icon">♙</div>
                <h3>{{ applications.length ? 'No candidates found' : 'No applications yet' }}</h3>
                <p>{{ applications.length
                    ? 'Try adjusting your search or filters.'
                    : 'When candidates apply to your job postings, their applications will appear here.' }}</p>
            </div>
        </section>

        <div v-if="selectedApplication" class="modal-overlay" @click.self="closeDetails">
            <section class="details-modal" role="dialog" aria-modal="true" aria-labelledby="candidate-detail-title">
                <header class="modal-header">
                    <div class="candidate-modal-heading">
                        <div class="candidate-avatar large">
                            <img v-if="selectedApplication.talent?.avatar" :src="`/storage/${selectedApplication.talent.avatar}`" alt="Candidate avatar" />
                            <span v-else>{{ initials(selectedApplication.talent?.name) }}</span>
                        </div>
                        <div>
                            <span class="eyebrow">CANDIDATE PROFILE</span>
                            <h2 id="candidate-detail-title">{{ selectedApplication.talent?.name || 'Talent account' }}</h2>
                            <p>{{ selectedApplication.talent?.email || 'Email unavailable' }}</p>
                        </div>
                    </div>
                    <button class="close-button" aria-label="Close details" @click="closeDetails">×</button>
                </header>

                <div class="detail-grid">
                    <div class="detail-item">
                        <span>Applied Position</span>
                        <strong>{{ (selectedApplication.job_posting || selectedApplication.jobPosting)?.title || '-' }}</strong>
                    </div>
                    <div class="detail-item">
                        <span>Application Date</span>
                        <strong>{{ formatDate(selectedApplication.created_at) }}</strong>
                    </div>
                    <div class="detail-item">
                        <span>Phone</span>
                        <strong>{{ selectedApplication.talent?.phone || 'Not provided' }}</strong>
                    </div>
                    <div class="detail-item">
                        <span>Current Status</span>
                        <strong><span class="status-pill" :class="`status-${selectedApplication.status}`">{{ statusLabel(selectedApplication.status) }}</span></strong>
                    </div>
                </div>

                <div class="detail-block">
                    <h3>Cover letter</h3>
                    <p class="cover-letter">{{ selectedApplication.cover_letter || 'No cover letter was submitted.' }}</p>
                </div>

                <div class="detail-block resume-row">
                    <div>
                        <h3>Resume / CV</h3>
                        <p>{{ selectedApplication.resume_path ? 'A resume was attached to this application.' : 'No resume was attached.' }}</p>
                    </div>

                    <button
                        v-if="selectedApplication.resume_path"
                        type="button"
                        class="download-cv-button"
                        @click="downloadResume(selectedApplication.id)"
                    >
                        <svg
                            class="download-cv-icon"
                            xmlns="http://www.w3.org/2000/svg"
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.9"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <path d="M14 2v6h6" />
                            <path d="M12 11v7" />
                            <path d="m9 15 3 3 3-3" />
                        </svg>
                        <span>Download CV</span>
                    </button>

                    <span v-else class="file-indicator unavailable">No file</span>
                </div>

                <div class="modal-status-control">
                    <label for="detail-status">Update application status</label>
                    <select
                        id="detail-status"
                        :value="selectedApplication.status"
                        :disabled="updatingId === selectedApplication.id"
                        @change="updateStatus(selectedApplication, $event.target.value)"
                    >
                        <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                </div>

                <footer class="modal-actions">
                    <button class="primary-button" @click="closeDetails">Done</button>
                </footer>
            </section>
        </div>
    </div>
</template>

<style scoped>
.recruiter-applications { --ra-primary:#1760B8; --ra-text:#172B4D; --ra-muted:#8793A5; --ra-border:#E9EDF3; --ra-surface:#fff; width:100%; color:var(--ra-text); }
.page-heading { display:flex; align-items:center; justify-content:space-between; gap:20px; margin-bottom:28px; }
.eyebrow { color:var(--ra-primary); font-size:10px; font-weight:800; letter-spacing:1.5px; }
.page-heading h1 { margin:8px 0; font-size:27px; font-weight:750; }
.page-heading p,.section-heading p { margin:0; color:var(--ra-muted); font-size:13px; line-height:1.6; }
.refresh-button,.details-button,.primary-button { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:10px 14px; border:1px solid var(--ra-border); border-radius:9px; background:var(--ra-surface); color:var(--ra-text); font-size:11px; font-weight:700; cursor:pointer; transition:.2s; }
.refresh-button:hover,.details-button:hover { border-color:var(--ra-primary); color:var(--ra-primary); transform:translateY(-1px); }
.refresh-button:disabled { opacity:.55; cursor:wait; }
.stats-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:15px; margin-bottom:35px; }
.stat-card { display:flex; align-items:center; gap:14px; padding:20px; border:1px solid var(--ra-border); border-radius:13px; background:var(--ra-surface); }
.stat-icon { display:grid; place-items:center; width:42px; height:42px; flex-shrink:0; border-radius:11px; font-size:19px; font-weight:700; }
.stat-icon.blue { background:#EAF2FF; color:#1760B8; } .stat-icon.orange { background:#FFF1E4; color:#D58A36; } .stat-icon.purple { background:#F0EBFF; color:#8057CF; } .stat-icon.green { background:#E7F8EF; color:#25A56A; }
.stat-card div:last-child { display:grid; gap:5px; } .stat-card span { color:var(--ra-muted); font-size:11px; } .stat-card strong { font-size:24px; }
.section-heading { display:flex; align-items:center; justify-content:space-between; gap:15px; margin-bottom:18px; }
.section-heading h2 { margin:0 0 7px; font-size:18px; } .result-count { color:var(--ra-muted); font-size:11px; }
.toolbar { display:flex; gap:10px; margin-bottom:18px; }
.search-box { display:flex; align-items:center; gap:10px; flex:1; min-width:0; padding:0 14px; border:1px solid var(--ra-border); border-radius:9px; background:var(--ra-surface); color:var(--ra-muted); }
.search-box input { width:100%; padding:12px 0; border:0; outline:0; background:transparent; color:var(--ra-text); font-size:12px; }
.toolbar select,.candidate-actions select,.modal-status-control select { min-width:135px; padding:11px; border:1px solid var(--ra-border); border-radius:8px; background:var(--ra-surface); color:var(--ra-text); font-size:11px; }
.candidate-list { display:grid; gap:12px; }
.candidate-card { display:flex; align-items:center; gap:14px; padding:17px; border:1px solid var(--ra-border); border-radius:13px; background:var(--ra-surface); transition:.2s; animation:card-in .3s ease both; }
.candidate-card:hover { border-color:#C9DDF8; box-shadow:0 5px 18px #172B4D0A; }
.candidate-avatar { display:grid; place-items:center; width:45px; height:45px; flex-shrink:0; overflow:hidden; border-radius:13px; background:#EAF2FF; color:var(--ra-primary); font-size:13px; font-weight:800; }
.candidate-avatar img { width:100%; height:100%; object-fit:cover; } .candidate-avatar.large { width:54px; height:54px; }
.candidate-info { flex:1; min-width:0; }
.candidate-title-row { display:flex; align-items:center; flex-wrap:wrap; gap:10px; } .candidate-title-row h3 { margin:0; font-size:14px; }
.candidate-email { margin:5px 0 9px; color:var(--ra-muted); font-size:11px; }
.candidate-meta { display:flex; flex-wrap:wrap; gap:13px; color:var(--ra-muted); font-size:10px; }
.status-pill { display:inline-flex; padding:5px 9px; border-radius:20px; font-size:10px; font-weight:750; white-space:nowrap; }
.status-pending { background:#FFF1E4; color:#A36A27; } .status-reviewed { background:#EAF2FF; color:#1760B8; } .status-interview { background:#F0EBFF; color:#8057CF; } .status-accepted { background:#E7F8EF; color:#168451; } .status-rejected { background:#FFF0F1; color:#B83242; }
.candidate-actions { display:flex; align-items:center; gap:8px; flex-shrink:0; } .candidate-actions select { max-width:130px; }
.state-box,.empty-state { display:grid; justify-items:center; padding:55px 20px; border:1px dashed var(--ra-border); border-radius:13px; background:var(--ra-surface); text-align:center; }
.state-box p,.empty-state p { max-width:390px; color:var(--ra-muted); font-size:12px; line-height:1.7; }
.loader { width:28px; height:28px; border:3px solid #DCE8F7; border-top-color:var(--ra-primary); border-radius:50%; animation:spin .8s linear infinite; }
.empty-icon { display:grid; place-items:center; width:52px; height:52px; border-radius:14px; background:#EAF2FF; color:var(--ra-primary); font-size:25px; }
.empty-state h3 { margin:15px 0 0; font-size:16px; } .empty-state p { margin:8px 0 0; }
.alert { padding:12px 15px; margin-bottom:16px; border-radius:9px; font-size:12px; line-height:1.5; }
.success-alert { color:#167347; background:#E7F8EF; } .error-alert { color:#B83242; background:#FFF0F1; }
.modal-overlay { position:fixed; inset:0; z-index:100; display:grid; place-items:center; padding:20px; overflow-y:auto; background:#10182799; }
.details-modal { width:100%; max-width:600px; padding:26px; border-radius:16px; background:#fff; color:#172B4D; box-shadow:0 20px 70px #0003; animation:modal-in .2s ease; }
.modal-header { display:flex; justify-content:space-between; gap:15px; margin-bottom:22px; }
.candidate-modal-heading { display:flex; align-items:center; gap:13px; min-width:0; }
.modal-header h2 { margin:6px 0; font-size:20px; } .modal-header p { margin:0; color:#8793A5; font-size:11px; }
.close-button { width:34px; height:34px; flex-shrink:0; border:0; border-radius:8px; background:#F0F3F8; color:#526078; font-size:23px; cursor:pointer; }
.detail-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; padding:16px; border:1px solid #E9EDF3; border-radius:11px; background:#FAFBFD; }
.detail-item { display:grid; gap:6px; min-width:0; } .detail-item > span { color:#8793A5; font-size:10px; } .detail-item strong { font-size:12px; overflow-wrap:anywhere; }
.detail-block { padding:17px 0; border-bottom:1px solid #E9EDF3; } .detail-block h3 { margin:0 0 8px; font-size:13px; } .detail-block p { margin:0; color:#718096; font-size:12px; line-height:1.7; }
.cover-letter { white-space:pre-wrap; } .resume-row { display:flex; align-items:center; justify-content:space-between; gap:12px; }
.file-indicator { padding:7px 10px; border-radius:7px; background:#EAF2FF; color:#1760B8; font-size:10px; font-weight:800; }
.file-indicator.unavailable { background:#F1F3F6; color:#8793A5; }
.download-cv-button { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:9px 13px; border:0; border-radius:8px; background:#1760B8; color:#fff; font-size:11px; font-weight:750; cursor:pointer; white-space:nowrap; transition:background .2s, transform .2s; }
.download-cv-button:hover { background:#124B91; transform:translateY(-1px); }
.download-cv-button span { font-size:11px; line-height:1; }
.download-cv-icon { flex-shrink:0; opacity:.96; }
.modal-status-control { display:grid; gap:8px; margin-top:17px; } .modal-status-control label { font-size:11px; font-weight:750; } .modal-status-control select { width:100%; }
.modal-actions { display:flex; justify-content:flex-end; padding-top:18px; } .primary-button { border:0; background:#1760B8; color:#fff; } .primary-button:hover { background:#104E99; }
@keyframes spin { to { transform:rotate(360deg); } } @keyframes card-in { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:translateY(0); } } @keyframes modal-in { from { opacity:0; transform:translateY(8px) scale(.99); } to { opacity:1; transform:translateY(0) scale(1); } }
@media (max-width:1000px) { .stats-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } .candidate-card { align-items:flex-start; flex-wrap:wrap; } .candidate-actions { width:100%; padding-left:59px; } }
@media (max-width:600px) { .page-heading { align-items:flex-start; flex-direction:column; } .page-heading h1 { font-size:23px; } .stats-grid { gap:9px; } .stat-card { padding:13px; gap:9px; } .stat-icon { width:34px; height:34px; font-size:15px; } .stat-card strong { font-size:20px; } .stat-card span { font-size:10px; } .toolbar { flex-direction:column; } .toolbar select { width:100%; } .candidate-card { padding:14px; } .candidate-actions { padding-left:0; flex-wrap:wrap; } .candidate-actions select { flex:1; max-width:none; } .details-modal { padding:19px; } .detail-grid { grid-template-columns:1fr; } }
@media (prefers-reduced-motion:reduce) { *,*::before,*::after { animation-duration:.01ms !important; transition-duration:.01ms !important; } }
</style>
