<script setup>
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    currentUser: {
        type: Object,
        default: () => ({})
    }
});

const recruiterName = computed(() => {
    return props.currentUser?.name?.split(' ')[0] || 'Recruiter';
});

const loading = ref(true);
const loadError = ref('');
const stats = ref([]);
const applications = ref([]);
const opportunities = ref([]);

const avatarColors = [
    'avatar-blue',
    'avatar-purple',
    'avatar-orange',
    'avatar-green'
];

function initials(name) {
    return (name || 'Talent')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(part => part.charAt(0).toUpperCase())
        .join('');
}

function formatDate(value) {
    if (!value) return '-';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit'
    }).format(date);
}

async function loadOverview() {
    loading.value = true;
    loadError.value = '';

    try {
        const response = await fetch('/recruiter/overview', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Gagal memuat data overview.');
        }

        stats.value = [
            {
                label: 'Active Jobs',
                value: result.stats.active_jobs,
                change: 'Lowongan berstatus aktif',
                icon: 'briefcase-business',
                color: 'blue'
            },
            {
                label: 'Total Applicants',
                value: result.stats.total_applicants,
                change: 'Total lamaran masuk',
                icon: 'users',
                color: 'purple'
            },
            {
                label: 'Interviews',
                value: result.stats.interviews,
                change: 'Lamaran tahap interview',
                icon: 'calendar-check',
                color: 'orange'
            },
            {
                label: 'Matched Candidates',
                value: result.stats.matched_candidates,
                change: 'Lamaran dengan skor match',
                icon: 'sparkles',
                color: 'green'
            }
        ];

        applications.value = (result.recent_applications || []).map((item, index) => ({
            ...item,
            initials: initials(item.name),
            color: avatarColors[index % avatarColors.length],
            date: formatDate(item.created_at)
        }));

        opportunities.value = result.opportunities || [];
    } catch (error) {
        loadError.value = error.message || 'Terjadi kesalahan saat memuat overview.';
        console.error('Recruiter overview error:', error);
    } finally {
        loading.value = false;
    }
}

onMounted(loadOverview);
</script>

<template>
    <div class="recruiter-overview">

        <section class="welcome-section">
            <div>
                <div class="welcome-label">RECRUITER WORKSPACE</div>
                <h1>Welcome back, {{ recruiterName }}! 👋</h1>
                <p>Here's what's happening with your recruitment today.</p>
            </div>
            <div class="company-label">
                <AppIcon name="building-2" :size="17" />
                Company Workspace
            </div>
        </section>

        <div v-if="loading" class="overview-state">
            <AppIcon name="loader-circle" :size="20" />
            <span>Loading recruitment overview...</span>
        </div>

        <div v-else-if="loadError" class="overview-state error-state">
            <AppIcon name="alert-circle" :size="20" />
            <span>{{ loadError }}</span>
            <button class="retry-button" @click="loadOverview">Try Again</button>
        </div>

        <template v-else>
            <section class="stats-grid">
                <div v-for="stat in stats" :key="stat.label" class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon" :class="stat.color">
                            <AppIcon :name="stat.icon" :size="21" />
                        </div>
                    </div>
                    <div class="stat-value">{{ stat.value }}</div>
                    <div class="stat-label">{{ stat.label }}</div>
                    <div class="stat-change">{{ stat.change }}</div>
                </div>
            </section>

            <section class="overview-content">
                <div class="content-card applications-card">
                    <div class="section-heading">
                        <div>
                            <h2>Recent Applications</h2>
                            <p>Latest candidates who applied to your jobs.</p>
                        </div>
                        <span class="list-count">{{ applications.length }} latest</span>
                    </div>

                    <div v-if="applications.length" class="application-list">
                        <div
                            v-for="person in applications"
                            :key="person.id"
                            class="application-item"
                        >
                            <div class="candidate-avatar" :class="person.color">
                                {{ person.initials }}
                            </div>
                            <div class="candidate-info">
                                <strong>{{ person.name }}</strong>
                                <span>{{ person.position }}</span>
                                <small>{{ person.date }}</small>
                            </div>
                            <span
                                class="application-status"
                                :class="person.status_class"
                            >
                                {{ person.status_label }}
                            </span>
                        </div>
                    </div>
                    <div v-else class="empty-state">
                        <AppIcon name="inbox" :size="25" />
                        <strong>No applications yet</strong>
                        <span>New applications will appear here.</span>
                    </div>
                </div>

                <div class="content-card opportunities-card">
                    <div class="section-heading">
                        <div>
                            <h2>My Opportunities</h2>
                            <p>Your latest job postings.</p>
                        </div>
                        <span class="list-count">{{ opportunities.length }} jobs</span>
                    </div>

                    <div v-if="opportunities.length" class="opportunity-list">
                        <div
                            v-for="job in opportunities"
                            :key="job.id"
                            class="opportunity-item"
                        >
                            <div class="job-icon">
                                <AppIcon name="briefcase-business" :size="20" />
                            </div>
                            <div class="job-info">
                                <strong>{{ job.title }}</strong>
                                <span>{{ job.job_type }} · {{ job.status_label }}</span>
                            </div>
                            <div class="job-applicants">
                                <strong>{{ job.applicants }}</strong>
                                <span>Applicants</span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="empty-state">
                        <AppIcon name="briefcase-business" :size="25" />
                        <strong>No opportunities yet</strong>
                        <span>Your posted jobs will appear here.</span>
                    </div>
                </div>
            </section>

            <section class="quick-actions">
                <div>
                    <h2>Ready to find your next talent?</h2>
                    <p>Discover qualified candidates and build your dream team.</p>
                </div>
                <div class="quick-action-note">
                    <AppIcon name="sparkles" :size="19" />
                    <span>Explore your recruitment workspace</span>
                </div>
            </section>
        </template>
    </div>
</template>

<style scoped>
.recruiter-overview {
    width: 100%;
    color: var(--text);
}

.company-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 13px;
    border: 1px solid var(--border);
    border-radius: 10px;
    color: var(--primary);
    background: var(--surface);
    font-size: 11px;
    font-weight: 700;
}

.overview-state {
    min-height: 180px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    color: var(--muted);
    font-size: 13px;
}

.error-state {
    flex-wrap: wrap;
    color: #B83242;
}

.retry-button {
    border: 0;
    border-radius: 7px;
    padding: 8px 12px;
    background: var(--primary);
    color: white;
    cursor: pointer;
    font-size: 11px;
    font-weight: 700;
}

.list-count {
    color: var(--muted);
    font-size: 10px;
    white-space: nowrap;
}

.empty-state {
    min-height: 170px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    color: var(--muted);
    text-align: center;
    font-size: 11px;
}

.empty-state strong {
    color: var(--text);
    font-size: 12px;
}

.quick-action-note {
    display: flex;
    align-items: center;
    gap: 9px;
    color: var(--primary);
    font-size: 12px;
    font-weight: 700;
}

.welcome-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 30px;
}

.welcome-label {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
    color: var(--primary);
    margin-bottom: 9px;
}

.welcome-section h1 {
    font-size: 26px;
    font-weight: 750;
    margin: 0 0 7px;
    letter-spacing: -.7px;
}

.welcome-section p,
.section-heading p,
.quick-actions p {
    color: var(--muted);
    font-size: 13px;
    margin: 0;
}

.create-job-button,
.discover-button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 12px 17px;
    border: none;
    border-radius: 9px;
    background: var(--primary);
    color: white;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s ease;
}

.create-job-button:hover,
.discover-button:hover {
    transform: translateY(-2px);
    filter: brightness(1.08);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card,
.content-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 13px;
}

.stat-card {
    padding: 19px;
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-icon,
.job-icon {
    width: 41px;
    height: 41px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
}

.stat-icon.blue {
    background: #EAF2FF;
    color: #1760B8;
}

.stat-icon.purple {
    background: #F1EAFE;
    color: #8958D6;
}

.stat-icon.orange {
    background: #FFF1E4;
    color: #E58B37;
}

.stat-icon.green {
    background: #E8F7ED;
    color: #3B9B61;
}

.more-icon {
    color: var(--muted);
}

.stat-value {
    font-size: 27px;
    font-weight: 750;
    margin-top: 17px;
}

.stat-label {
    font-size: 12px;
    font-weight: 650;
    margin-top: 3px;
}

.stat-change {
    color: var(--muted);
    font-size: 10px;
    margin-top: 9px;
}

.overview-content {
    display: grid;
    grid-template-columns: 1.15fr .85fr;
    gap: 20px;
}

.content-card {
    padding: 21px;
    min-width: 0;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 20px;
}

.section-heading h2,
.quick-actions h2 {
    font-size: 15px;
    font-weight: 750;
    margin: 0 0 6px;
}

.section-heading p {
    font-size: 11px;
}

.text-button {
    display: flex;
    align-items: center;
    gap: 5px;
    color: var(--primary);
    background: transparent;
    border: none;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.application-list,
.opportunity-list {
    display: flex;
    flex-direction: column;
}

.application-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 0;
    border-top: 1px solid var(--border);
}

.candidate-avatar {
    flex-shrink: 0;
    width: 39px;
    height: 39px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 750;
}

.avatar-blue {
    background: #EAF2FF;
    color: #1760B8;
}

.avatar-purple {
    background: #F1EAFE;
    color: #8958D6;
}

.avatar-orange {
    background: #FFF1E4;
    color: #E58B37;
}

.avatar-green {
    background: #E8F7ED;
    color: #3B9B61;
}

.candidate-info,
.job-info {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 3px;
    min-width: 0;
}

.candidate-info strong,
.job-info strong {
    font-size: 12px;
}

.candidate-info span,
.job-info span,
.candidate-info small {
    font-size: 10px;
    color: var(--muted);
}

.application-status {
    font-size: 9px;
    font-weight: 700;
    padding: 6px 9px;
    border-radius: 20px;
    white-space: nowrap;
}

.application-status.new {
    background: #EAF2FF;
    color: #1760B8;
}

.application-status.shortlisted {
    background: #E8F7ED;
    color: #328A51;
}

.application-status.reviewing {
    background: #FFF1E4;
    color: #C47B32;
}

.opportunity-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 0;
    border-top: 1px solid var(--border);
}

.job-icon {
    flex-shrink: 0;
    background: var(--soft-blue);
    color: var(--primary);
}

.job-applicants {
    display: flex;
    flex-direction: column;
    text-align: right;
    gap: 3px;
}

.job-applicants strong {
    font-size: 13px;
}

.job-applicants span {
    font-size: 9px;
    color: var(--muted);
}

.quick-actions {
    margin-top: 22px;
    background: var(--soft-blue);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.quick-actions h2 {
    color: var(--text);
}

.quick-actions p {
    color: var(--muted);
}

@media (max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .welcome-section {
        align-items: flex-start;
        flex-direction: column;
    }

    .welcome-section h1 {
        font-size: 22px;
    }

    .overview-content {
        grid-template-columns: 1fr;
    }

    .quick-actions {
        align-items: flex-start;
        flex-direction: column;
    }

    .stats-grid {
        gap: 10px;
    }

    .stat-card {
        padding: 14px;
    }

    .application-item {
        gap: 8px;
    }
}

@media (max-width: 400px) {
    .application-status {
        font-size: 8px;
        padding: 5px 6px;
    }
}
</style>
