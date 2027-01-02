<script setup>
import { ref, computed, onMounted } from 'vue';

const applications = ref([]);
const loading = ref(true);
const errorMessage = ref('');
const searchQuery = ref('');
const statusFilter = ref('all');
const selectedApplication = ref(null);

const downloadResume = (applicationId) => {
    window.location.href = `/talent/applications/${applicationId}/resume`;
};

const statuses = [
    { value: 'pending', label: 'Pending', description: 'Your application is waiting to be reviewed.' },
    { value: 'reviewed', label: 'Reviewed', description: 'The company has reviewed your application.' },
    { value: 'interview', label: 'Interview', description: 'You have moved to the interview stage.' },
    { value: 'accepted', label: 'Accepted', description: 'Congratulations! Your application was accepted.' },
    { value: 'rejected', label: 'Rejected', description: 'The company decided not to proceed with this application.' },
];

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

async function loadApplications() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch('/talent/applications', {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(result.message || 'Failed to load your applications.');
        }

        applications.value = Array.isArray(result.data) ? result.data : [];
    } catch (error) {
        errorMessage.value = error.message || 'Something went wrong while loading applications.';
    } finally {
        loading.value = false;
    }
}

const countByStatus = (status) =>
    applications.value.filter(item => item.status === status).length;

const stats = computed(() => [
    { label: 'Total Applications', value: applications.value.length, icon: '▤', tone: 'blue' },
    { label: 'In Review', value: countByStatus('pending') + countByStatus('reviewed'), icon: '◷', tone: 'orange' },
    { label: 'Interview', value: countByStatus('interview'), icon: '◎', tone: 'purple' },
    { label: 'Accepted', value: countByStatus('accepted'), icon: '✓', tone: 'green' },
]);

const filteredApplications = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return applications.value.filter(item => {
        const job = item.job_posting || item.jobPosting || {};
        const company = job.company || {};
        const matchesQuery = !query ||
            job.title?.toLowerCase().includes(query) ||
            company.name?.toLowerCase().includes(query);

        const matchesStatus = statusFilter.value === 'all' ||
            item.status === statusFilter.value;

        return matchesQuery && matchesStatus;
    });
});

function statusLabel(status) {
    return statuses.find(item => item.value === status)?.label || status || 'Unknown';
}

function formatDate(value) {
    if (!value) return 'Date unavailable';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Date unavailable';

    return new Intl.DateTimeFormat('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

function companyInitials(name) {
    return (name || 'Company')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(part => part.charAt(0).toUpperCase())
        .join('');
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
    <div class="applications-page">
        <header class="page-heading">
            <div>
                <span class="eyebrow">TALENT WORKSPACE</span>
                <h1>My Applications</h1>
                <p>Keep track of the opportunities you've applied for and follow every update.</p>
            </div>
            <button class="refresh-button" :disabled="loading" @click="loadApplications">
                <span>↻</span> Refresh
            </button>
        </header>

        <div v-if="errorMessage" class="alert error-alert">
            {{ errorMessage }}
            <button @click="loadApplications">Try again</button>
        </div>

        <section class="stats-grid">
            <article v-for="stat in stats" :key="stat.label" class="stat-card">
                <div class="stat-icon" :class="stat.tone">{{ stat.icon }}</div>
                <div>
                    <span>{{ stat.label }}</span>
                    <strong>{{ stat.value }}</strong>
                </div>
            </article>
        </section>

        <section class="applications-section">
            <div class="section-heading">
                <div>
                    <h2>Application History</h2>
                    <p>Review the status of each job application.</p>
                </div>
                <span class="result-count">{{ filteredApplications.length }} result(s)</span>
            </div>

            <div class="toolbar">
                <label class="search-box">
                    <span>⌕</span>
                    <input v-model="searchQuery" type="search" placeholder="Search job title or company..." />
                </label>
                <select v-model="statusFilter" aria-label="Filter applications by status">
                    <option value="all">All Status</option>
                    <option v-for="status in statuses" :key="status.value" :value="status.value">
                        {{ status.label }}
                    </option>
                </select>
            </div>

            <div v-if="loading" class="state-box">
                <div class="loader"></div>
                <p>Loading your applications...</p>
            </div>

            <div v-else-if="filteredApplications.length" class="application-list">
                <article v-for="application in filteredApplications" :key="application.id" class="application-card">
                    <div class="company-mark">
                        <img
                            v-if="application.job_posting?.company?.logo || application.jobPosting?.company?.logo"
                            :src="`/storage/${application.job_posting?.company?.logo || application.jobPosting?.company?.logo}`"
                            alt="Company logo"
                        />
                        <span v-else>{{ companyInitials((application.job_posting || application.jobPosting)?.company?.name) }}</span>
                    </div>

                    <div class="application-info">
                        <div class="title-row">
                            <h3>{{ (application.job_posting || application.jobPosting)?.title || 'Untitled position' }}</h3>
                            <span class="status-pill" :class="`status-${application.status}`">
                                {{ statusLabel(application.status) }}
                            </span>
                        </div>
                        <p class="company-name">
                            {{ (application.job_posting || application.jobPosting)?.company?.name || 'Company not available' }}
                        </p>
                        <div class="meta-row">
                            <span>⌖ {{ (application.job_posting || application.jobPosting)?.location || 'Location not specified' }}</span>
                            <span>Applied {{ formatDate(application.created_at) }}</span>
                        </div>
                        <div class="progress-track" :class="`progress-${application.status}`">
                            <span
                                v-for="(step, index) in ['pending', 'reviewed', 'interview', 'accepted']"
                                :key="step"
                                class="progress-step"
                                :class="{ completed: ['pending', 'reviewed', 'interview', 'accepted'].indexOf(application.status) >= index && application.status !== 'rejected' }"
                            ></span>
                        </div>
                        <small class="progress-caption">
                            {{ application.status === 'rejected' ? 'Application closed' : statusLabel(application.status) + ' stage' }}
                        </small>
                    </div>

                    <button class="details-button" @click="openDetails(application)">View details <span>→</span></button>
                </article>
            </div>

            <div v-else class="empty-state">
                <div class="empty-icon">▤</div>
                <h3>{{ applications.length ? 'No applications found' : 'Your next opportunity starts here' }}</h3>
                <p>
                    {{ applications.length
                        ? 'Try changing your search keyword or status filter.'
                        : "You haven't applied to any opportunities yet. Explore open positions and send your first application." }}
                </p>
            </div>
        </section>

        <div v-if="selectedApplication" class="modal-overlay" @click.self="closeDetails">
            <section class="details-modal" role="dialog" aria-modal="true" aria-labelledby="application-detail-title">
                <header class="modal-header">
                    <div>
                        <span class="eyebrow">APPLICATION DETAILS</span>
                        <h2 id="application-detail-title">{{ (selectedApplication.job_posting || selectedApplication.jobPosting)?.title || 'Application' }}</h2>
                        <p>{{ (selectedApplication.job_posting || selectedApplication.jobPosting)?.company?.name || 'Company not available' }}</p>
                    </div>
                    <button class="close-button" aria-label="Close details" @click="closeDetails">×</button>
                </header>

                <div class="detail-status-row">
                    <span class="status-pill" :class="`status-${selectedApplication.status}`">
                        {{ statusLabel(selectedApplication.status) }}
                    </span>
                    <span>Applied {{ formatDate(selectedApplication.created_at) }}</span>
                </div>

                <div class="detail-block">
                    <h3>Application progress</h3>
                    <p>{{ statuses.find(item => item.value === selectedApplication.status)?.description || 'Status information is unavailable.' }}</p>
                </div>

                <div class="detail-block">
                    <h3>Cover letter</h3>
                    <p class="cover-letter">{{ selectedApplication.cover_letter || 'No cover letter was submitted.' }}</p>
                </div>

                <div class="detail-block resume-info">
                    <div>
                        <h3>Resume / CV</h3>
                        <p>{{ selectedApplication.resume_path ? 'A resume was attached to this application.' : 'No resume was attached.' }}</p>
                    </div>
                    <span v-if="selectedApplication.resume_path" class="file-indicator">PDF / DOC</span>
                </div>

                <footer class="modal-actions">
                    <button class="primary-button" @click="closeDetails">Close</button>
                </footer>
            </section>
        </div>
    </div>
</template>

<style scoped>
.applications-page {
    --ap-primary: #1760B8;
    --ap-text: #172B4D;
    --ap-muted: #8793A5;
    --ap-border: #E9EDF3;
    --ap-surface: #FFFFFF;
    width: 100%;
    color: var(--ap-text);
}
.page-heading { display:flex; align-items:center; justify-content:space-between; gap:20px; margin-bottom:28px; }
.eyebrow { color:var(--ap-primary); font-size:10px; font-weight:800; letter-spacing:1.5px; }
.page-heading h1 { margin:8px 0; font-size:27px; font-weight:750; }
.page-heading p,.section-heading p { margin:0; color:var(--ap-muted); font-size:13px; line-height:1.6; }
.refresh-button,.details-button,.primary-button { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:11px 15px; border:1px solid var(--ap-border); border-radius:9px; background:var(--ap-surface); color:var(--ap-text); font-size:12px; font-weight:700; cursor:pointer; transition:.2s; }
.refresh-button:hover,.details-button:hover { border-color:var(--ap-primary); color:var(--ap-primary); transform:translateY(-1px); }
.refresh-button:disabled { opacity:.55; cursor:wait; }
.stats-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:15px; margin-bottom:35px; }
.stat-card { display:flex; align-items:center; gap:14px; padding:20px; border:1px solid var(--ap-border); border-radius:13px; background:var(--ap-surface); }
.stat-icon { display:grid; place-items:center; width:42px; height:42px; flex-shrink:0; border-radius:11px; font-size:19px; font-weight:700; }
.stat-icon.blue { background:#EAF2FF; color:#1760B8; } .stat-icon.orange { background:#FFF1E4; color:#D58A36; } .stat-icon.purple { background:#F0EBFF; color:#8057CF; } .stat-icon.green { background:#E7F8EF; color:#25A56A; }
.stat-card div:last-child { display:grid; gap:5px; } .stat-card span { color:var(--ap-muted); font-size:11px; } .stat-card strong { font-size:24px; }
.applications-section { margin-top:15px; }
.section-heading { display:flex; align-items:center; justify-content:space-between; gap:15px; margin-bottom:18px; }
.section-heading h2 { margin:0 0 7px; font-size:18px; }
.result-count { color:var(--ap-muted); font-size:11px; }
.toolbar { display:flex; gap:12px; margin-bottom:18px; }
.search-box { display:flex; align-items:center; gap:10px; flex:1; min-width:0; padding:0 14px; border:1px solid var(--ap-border); border-radius:9px; background:var(--ap-surface); color:var(--ap-muted); }
.search-box input { width:100%; padding:12px 0; border:0; outline:0; background:transparent; color:var(--ap-text); font-size:12px; }
.toolbar select { min-width:155px; padding:12px; border:1px solid var(--ap-border); border-radius:9px; background:var(--ap-surface); color:var(--ap-text); font-size:12px; }
.application-list { display:grid; gap:13px; }
.application-card { display:flex; align-items:flex-start; gap:15px; padding:20px; border:1px solid var(--ap-border); border-radius:13px; background:var(--ap-surface); transition:.2s; animation:card-in .35s ease both; }
.application-card:hover { border-color:#C9DDF8; box-shadow:0 5px 18px #172B4D0A; transform:translateY(-1px); }
.company-mark { display:grid; place-items:center; width:46px; height:46px; flex-shrink:0; overflow:hidden; border-radius:12px; background:#EAF2FF; color:var(--ap-primary); font-size:13px; font-weight:800; }
.company-mark img { width:100%; height:100%; object-fit:cover; }
.application-info { flex:1; min-width:0; }
.title-row { display:flex; align-items:center; flex-wrap:wrap; gap:10px; }
.title-row h3 { margin:0; font-size:15px; }
.company-name { margin:6px 0 10px; color:var(--ap-muted); font-size:12px; }
.meta-row { display:flex; flex-wrap:wrap; gap:14px; color:var(--ap-muted); font-size:10px; }
.status-pill { display:inline-flex; align-items:center; padding:5px 9px; border-radius:20px; font-size:10px; font-weight:750; white-space:nowrap; }
.status-pending { background:#FFF1E4; color:#A36A27; } .status-reviewed { background:#EAF2FF; color:#1760B8; } .status-interview { background:#F0EBFF; color:#8057CF; } .status-accepted { background:#E7F8EF; color:#168451; } .status-rejected { background:#FFF0F1; color:#B83242; }
.progress-track { display:flex; gap:5px; margin-top:15px; }
.progress-step { height:4px; flex:1; border-radius:8px; background:#E9EDF3; }
.progress-step.completed { background:#1760B8; }
.progress-rejected .progress-step { background:#E9EDF3; }
.progress-caption { display:block; margin-top:6px; color:var(--ap-muted); font-size:9px; }
.details-button { flex-shrink:0; padding:9px 11px; }
.state-box,.empty-state { display:grid; justify-items:center; padding:55px 20px; border:1px dashed var(--ap-border); border-radius:13px; background:var(--ap-surface); text-align:center; }
.state-box p,.empty-state p { max-width:390px; color:var(--ap-muted); font-size:12px; line-height:1.7; }
.loader { width:28px; height:28px; border:3px solid #DCE8F7; border-top-color:var(--ap-primary); border-radius:50%; animation:spin .8s linear infinite; }
.empty-icon { display:grid; place-items:center; width:52px; height:52px; border-radius:14px; background:#EAF2FF; color:var(--ap-primary); font-size:25px; }
.empty-state h3 { margin:15px 0 0; font-size:16px; } .empty-state p { margin:8px 0 0; }
.alert { padding:12px 15px; margin-bottom:16px; border-radius:9px; font-size:12px; }
.error-alert { color:#B83242; background:#FFF0F1; } .error-alert button { margin-left:10px; border:0; background:transparent; color:inherit; font-weight:800; cursor:pointer; }
.modal-overlay { position:fixed; inset:0; z-index:100; display:grid; place-items:center; padding:20px; overflow-y:auto; background:#10182799; }
.details-modal { width:100%; max-width:570px; padding:26px; border-radius:16px; background:#fff; color:#172B4D; box-shadow:0 20px 70px #0003; animation:modal-in .2s ease; }
.modal-header { display:flex; justify-content:space-between; gap:15px; margin-bottom:20px; }
.modal-header h2 { margin:7px 0; font-size:21px; } .modal-header p { margin:0; color:#8793A5; font-size:12px; }
.close-button { width:34px; height:34px; border:0; border-radius:8px; background:#F0F3F8; color:#526078; font-size:23px; cursor:pointer; }
.detail-status-row { display:flex; align-items:center; gap:12px; padding:14px 0; border-top:1px solid #E9EDF3; border-bottom:1px solid #E9EDF3; color:#8793A5; font-size:11px; }
.detail-block { padding:17px 0; border-bottom:1px solid #E9EDF3; } .detail-block h3 { margin:0 0 8px; font-size:13px; } .detail-block p { margin:0; color:#718096; font-size:12px; line-height:1.7; }
.cover-letter { white-space:pre-wrap; }
.resume-info { display:flex; align-items:center; justify-content:space-between; gap:12px; }
.file-indicator { padding:7px 10px; border-radius:7px; background:#EAF2FF; color:#1760B8; font-size:10px; font-weight:800; white-space:nowrap; }
.modal-actions { display:flex; justify-content:flex-end; padding-top:18px; }
.primary-button { border:0; background:#1760B8; color:#fff; } .primary-button:hover { background:#104E99; }
@keyframes spin { to { transform:rotate(360deg); } }
@keyframes card-in { from { opacity:0; transform:translateY(7px); } to { opacity:1; transform:translateY(0); } }
@keyframes modal-in { from { opacity:0; transform:translateY(8px) scale(.99); } to { opacity:1; transform:translateY(0) scale(1); } }
@media (max-width:1000px) { .stats-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media (max-width:600px) { .page-heading { align-items:flex-start; flex-direction:column; } .page-heading h1 { font-size:23px; } .stats-grid { gap:9px; } .stat-card { padding:13px; gap:9px; } .stat-icon { width:34px; height:34px; font-size:15px; } .stat-card strong { font-size:20px; } .stat-card span { font-size:10px; } .toolbar { flex-direction:column; } .toolbar select { width:100%; } .application-card { flex-wrap:wrap; padding:15px; } .application-info { flex-basis:calc(100% - 62px); } .details-button { margin-left:61px; } .details-modal { padding:20px; } }
@media (prefers-reduced-motion:reduce) { *,*::before,*::after { animation-duration:.01ms !important; transition-duration:.01ms !important; } }
</style>
