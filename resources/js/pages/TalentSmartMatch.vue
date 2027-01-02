<script setup>
import { ref, computed, onMounted } from 'vue';

const searchQuery = ref('');
const selectedCategory = ref('All');
const selectedCompany = ref(null);
const expandedExplanationId = ref(null);
const companies = ref([]);
const loading = ref(true);
const errorMessage = ref('');
const connectingId = ref(null);

const categories = computed(() => [
    'All',
    ...new Set(companies.value.map(company => company.industry).filter(Boolean))
]);

const filteredCompanies = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return companies.value.filter(company => {
        const matchesSearch =
            company.name.toLowerCase().includes(query) ||
            company.industry.toLowerCase().includes(query) ||
            company.location.toLowerCase().includes(query) ||
            company.skills.some(skill => skill.toLowerCase().includes(query));

        const matchesCategory =
            selectedCategory.value === 'All' ||
            company.industry === selectedCategory.value;

        return matchesSearch && matchesCategory;
    });
});

function getInitials(name) {
    return (name || 'Company')
        .split(/\s+/)
        .slice(0, 2)
        .map(word => word.charAt(0).toUpperCase())
        .join('');
}

function getCompanyColor(id) {
    const colors = ['#1760B8', '#258F9B', '#8065D9', '#D47D9B', '#C58A50', '#4D9B79'];
    return colors[(Number(id) - 1) % colors.length] || colors[0];
}

function mapCompany(item) {
    const job = item.recommended_job || {};

    return {
        id: item.job_posting_id || job.id || item.company_id,
        companyId: item.company_id,
        jobTitle: item.job_title || job.title || 'Judul lowongan belum tersedia',
        jobLocation: item.job_location || job.location || item.location || 'Location not specified',
        jobType: item.job_type || job.job_type || 'Not specified',
        workMode: item.work_mode || job.work_mode || 'Not specified',
        salaryMin: item.salary_min ?? null,
        salaryMax: item.salary_max ?? null,
        deadline: item.deadline || null,
        name: item.company_name || 'Company',
        industry: item.industry || 'Other',
        location: item.location || 'Location not specified',
        match: Number(item.match_score || 0),
        matchLabel: item.match_label || 'Potential Match',
        initials: getInitials(item.company_name),
        color: getCompanyColor(item.company_id),
        description: item.description || 'No company description available.',
        website: item.website || '-',
        skills: Array.isArray(item.required_skills) ? item.required_skills : [],
        matchedSkills: Array.isArray(item.matched_skills) ? item.matched_skills : [],
        missingSkills: Array.isArray(item.missing_skills) ? item.missing_skills : [],
        hasActiveJobs: Boolean(item.has_active_jobs),
        activeJobsCount: Number(item.active_jobs_count || 0),
        recommendedJob: job,
        components: item.components || {},
        explanation: item.match_explanation || {
            summary: 'Penjelasan kecocokan belum tersedia.',
            reasons: [],
            matched_skills: [],
            missing_skills: [],
            improvement_tips: []
        },
        connectionStatus: item.connection_status || null,
        connected: item.connection_status === 'pending' || item.connection_status === 'accepted'
    };
}

async function fetchCompanies() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch('/talent/smart-match', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Gagal mengambil rekomendasi perusahaan.');
        }

        companies.value = (result.data || []).map(mapCompany);
    } catch (error) {
        console.error('Smart Match error:', error);
        errorMessage.value = error.message || 'Tidak dapat memuat rekomendasi perusahaan.';
    } finally {
        loading.value = false;
    }
}

function toggleExplanation(companyId) {
    expandedExplanationId.value =
        expandedExplanationId.value === companyId ? null : companyId;
}

function closeProfile() {
    selectedCompany.value = null;
}

async function connectCompany(company) {
    if (connectingId.value === company.id) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    if (!csrfToken) {
        errorMessage.value = 'CSRF token tidak ditemukan. Muat ulang halaman.';
        return;
    }

    const isConnected = company.connected;
    connectingId.value = company.id;

    try {
        const response = await fetch(`/talent/companies/${company.companyId}/connect`, {
            method: isConnected ? 'DELETE' : 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            }
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Permintaan koneksi gagal.');
        }

        company.connected = !isConnected;
        company.connectionStatus = isConnected ? null : 'pending';
    } catch (error) {
        console.error('Connect company error:', error);
        errorMessage.value = error.message || 'Gagal mengubah status koneksi.';
    } finally {
        connectingId.value = null;
    }
}

onMounted(fetchCompanies);
</script>

<template>
    <div class="talent-smart-match">
        <div class="page-intro">
            <h1>Smart Match</h1>
            <p>Discover companies that share your skills, interests, and professional goals.</p>
        </div>

        <section class="discovery-banner">
            <div class="banner-icon"><AppIcon name="sparkles" /></div>
            <div class="banner-content">
                <span class="banner-label">YOUR COMPANY MATCH DISCOVERY</span>
                <h2>{{ filteredCompanies.length }} job opportunities found for you</h2>
                <p>Recommendations are based on your skills, interests, and professional compatibility.</p>
            </div>
        </section>

        <div class="search-container">
            <AppIcon name="search" />
            <input
                v-model="searchQuery"
                type="text"
                placeholder="Search job title, company, or skill..."
            >
        </div>

        <div class="category-filter">
            <button
                v-for="category in categories"
                :key="category"
                :class="{ active: selectedCategory === category }"
                @click="selectedCategory = category"
            >
                {{ category }}
            </button>
        </div>

        <section class="recommended-section">
            <div class="section-heading">
                <div>
                    <h2>Recommended Jobs</h2>
                    <p>Job opportunities matched to your profile.</p>
                </div>
                <span class="result-count">{{ filteredCompanies.length }} Results</span>
            </div>

            <div v-if="loading" class="empty-state">
                <h3>Finding your best matches...</h3>
                <p>Please wait while we analyze your compatibility.</p>
            </div>

            <div v-else-if="errorMessage" class="empty-state">
                <h3>Something went wrong</h3>
                <p>{{ errorMessage }}</p>
                <button @click="fetchCompanies">Try Again</button>
            </div>

            <div v-else-if="filteredCompanies.length" class="company-grid">
                <article
                    v-for="company in filteredCompanies"
                    :key="company.id"
                    class="company-card"
                >
                    <div class="card-top">
                        <span class="recommended-label">
                            <AppIcon name="sparkles" /> RECOMMENDED
                        </span>
                        <div class="match-badge">
                            <strong>{{ company.match }}%</strong>
                            <span>MATCH</span>
                        </div>
                    </div>

                    <div class="company-main">
                        <div class="company-avatar" :style="{ background: company.color }">
                            {{ company.initials }}
                        </div>
                        <div class="company-identity">
                            <h3>{{ company.jobTitle }}</h3>
                            <strong class="company-industry">{{ company.name }} · {{ company.industry }}</strong>
                        </div>
                    </div>

                    <div class="company-meta">
                        <span><AppIcon name="map-pin" /> {{ company.jobLocation }}</span>
                        <span>
                            <AppIcon name="briefcase-business" />
                            {{ company.jobType }} · {{ company.workMode }}
                        </span>
                    </div>

                    <div v-if="company.skills.length" class="company-skills">
                        <span v-for="skill in company.skills" :key="skill">{{ skill }}</span>
                    </div>

                    <p class="company-description">{{ company.description }}</p>

                    <div class="card-explanation">
                        <button
                            class="why-match-button"
                            type="button"
                            @click="toggleExplanation(company.id)"
                        >
                            <AppIcon name="lightbulb" />
                            {{ expandedExplanationId === company.id ? 'Hide explanation' : 'Why this match?' }}
                            <AppIcon :name="expandedExplanationId === company.id ? 'chevron-up' : 'chevron-down'" />
                        </button>

                        <div v-if="expandedExplanationId === company.id" class="explanation-panel">
                            <p class="explanation-summary">{{ company.explanation.summary }}</p>

                            <div v-if="company.explanation.reasons?.length" class="explanation-group">
                                <h4><AppIcon name="check-circle" /> Why it matches</h4>
                                <ul>
                                    <li v-for="(reason, index) in company.explanation.reasons" :key="index">
                                        {{ reason }}
                                    </li>
                                </ul>
                            </div>

                            <div v-if="company.matchedSkills.length" class="explanation-group">
                                <h4><AppIcon name="check" /> Matched skills</h4>
                                <div class="explanation-tags">
                                    <span v-for="skill in company.matchedSkills" :key="skill" class="matched-tag">
                                        {{ skill }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="company.missingSkills.length" class="explanation-group">
                                <h4><AppIcon name="trending-up" /> Skills to develop</h4>
                                <div class="explanation-tags">
                                    <span v-for="skill in company.missingSkills" :key="skill" class="missing-tag">
                                        {{ skill }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="company.explanation.improvement_tips?.length" class="explanation-group">
                                <h4><AppIcon name="target" /> Improvement tips</h4>
                                <ul>
                                    <li v-for="(tip, index) in company.explanation.improvement_tips" :key="index">
                                        {{ tip }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="company-actions">
                        <button class="view-button" @click="selectedCompany = company">
                            View Details
                        </button>
                        <button
                            class="connect-button"
                            :class="{ connected: company.connected }"
                            :disabled="connectingId === company.id"
                            @click="connectCompany(company)"
                        >
                            <AppIcon :name="company.connected ? 'check' : 'user-plus'" />
                            {{ connectingId === company.id ? 'Please wait...' : (company.connected ? 'Connected' : 'Connect') }}
                        </button>
                    </div>
                </article>
            </div>

            <div v-else class="empty-state">
                <AppIcon name="search-x" />
                <h3>No matching jobs found</h3>
                <p>Try another keyword or category.</p>
                <button @click="searchQuery = ''; selectedCategory = 'All'">Clear Filters</button>
            </div>
        </section>

        <div v-if="selectedCompany" class="profile-overlay" @click.self="closeProfile">
            <div class="company-modal">
                <button class="close-modal" @click="closeProfile">
                    <AppIcon name="x" />
                </button>

                <div class="modal-avatar" :style="{ background: selectedCompany.color }">
                    {{ selectedCompany.initials }}
                </div>
                <h2>{{ selectedCompany.jobTitle }}</h2>
                <strong class="modal-industry">{{ selectedCompany.name }} · {{ selectedCompany.industry }}</strong>
                <div class="modal-match">
                    <AppIcon name="sparkles" /> {{ selectedCompany.match }}% Match
                </div>

                <div class="modal-info">
                    <div><AppIcon name="map-pin" /> {{ selectedCompany.jobLocation }}</div>
                    <div><AppIcon name="briefcase-business" /> {{ selectedCompany.jobType }} · {{ selectedCompany.workMode }}</div>
                    <div><AppIcon name="globe" /> {{ selectedCompany.website }}</div>
                </div>

                <div class="modal-about">
                    <h3>About Company</h3>
                    <p>{{ selectedCompany.description }}</p>
                </div>

                <div v-if="selectedCompany.recommendedJob" class="modal-about">
                    <h3>Recommended Position</h3>
                    <p>
                        <strong>{{ selectedCompany.recommendedJob.title }}</strong><br>
                        {{ selectedCompany.recommendedJob.work_mode || 'Work mode not specified' }}
                        · {{ selectedCompany.recommendedJob.job_type || 'Job type not specified' }}
                    </p>
                </div>

                <div class="modal-about">
                    <h3>Why this match?</h3>
                    <p>{{ selectedCompany.explanation.summary }}</p>
                    <ul class="modal-reasons">
                        <li v-for="(reason, index) in selectedCompany.explanation.reasons" :key="index">
                            {{ reason }}
                        </li>
                    </ul>
                </div>

                <div v-if="selectedCompany.matchedSkills.length" class="modal-about">
                    <h3>Matched Skills</h3>
                    <div class="company-skills">
                        <span v-for="skill in selectedCompany.matchedSkills" :key="skill">{{ skill }}</span>
                    </div>
                </div>

                <div v-if="selectedCompany.missingSkills.length" class="modal-about">
                    <h3>Skills to Develop</h3>
                    <div class="company-skills">
                        <span v-for="skill in selectedCompany.missingSkills" :key="skill">{{ skill }}</span>
                    </div>
                </div>

                <div v-if="selectedCompany.explanation.improvement_tips?.length" class="modal-about">
                    <h3>Improvement Tips</h3>
                    <ul class="modal-reasons">
                        <li v-for="(tip, index) in selectedCompany.explanation.improvement_tips" :key="index">
                            {{ tip }}
                        </li>
                    </ul>
                </div>

                <button
                    class="modal-connect"
                    :disabled="connectingId === selectedCompany.id"
                    @click="connectCompany(selectedCompany)"
                >
                    <AppIcon :name="selectedCompany.connected ? 'check' : 'user-plus'" />
                    {{ selectedCompany.connected ? 'Connected' : 'Connect with Company' }}
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.talent-smart-match { width: 100%; color: var(--text); }
.page-intro { margin-bottom: 25px; }
.page-intro h1 { margin: 0 0 7px; font-size: 25px; font-weight: 750; letter-spacing: -.5px; }
.page-intro p, .section-heading p { margin: 0; color: var(--muted); font-size: 13px; line-height: 1.6; }
.discovery-banner { display: flex; align-items: center; gap: 25px; padding: 30px 34px; margin-bottom: 26px; min-height: 155px; border-radius: 20px; background: #1760B8; color: white; }
.banner-icon { display: grid; place-items: center; flex-shrink: 0; width: 70px; height: 70px; border-radius: 18px; background: rgba(255,255,255,.16); font-size: 27px; }
.banner-label { display: block; margin-bottom: 12px; color: #D9E9FF; font-size: 11px; font-weight: 800; letter-spacing: 1.6px; }
.banner-content h2 { margin: 0 0 10px; color: white; font-size: 25px; font-weight: 650; }
.banner-content p { margin: 0; color: #E6F0FF; font-size: 13px; line-height: 1.6; }
.search-container { display: flex; align-items: center; gap: 13px; height: 54px; padding: 0 18px; margin-bottom: 20px; border: 1px solid var(--border); border-radius: 13px; background: var(--surface); color: var(--muted); }
.search-container input { width: 100%; border: none; outline: none; background: transparent; color: var(--text); font: inherit; font-size: 13px; }
.category-filter { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 45px; }
.category-filter button { min-height: 42px; padding: 0 17px; border: 1px solid var(--border); border-radius: 11px; background: var(--surface); color: var(--muted); font: inherit; font-size: 12px; cursor: pointer; }
.category-filter button.active { border-color: var(--primary); background: var(--soft-blue); color: var(--primary); font-weight: 700; }
.section-heading { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 23px; }
.section-heading h2 { margin: 0 0 7px; font-size: 20px; font-weight: 650; }
.result-count { color: var(--muted); font-size: 12px; }
.company-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
.company-card { min-width: 0; padding: 25px; border: 1px solid var(--border); border-radius: 18px; background: var(--surface); transition: .2s ease; }
.company-card:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(20,40,80,.06); }
.card-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 65px; margin-bottom: 27px; }
.recommended-label { display: flex; align-items: center; gap: 7px; color: var(--primary); font-size: 11px; font-weight: 800; letter-spacing: .8px; }
.match-badge { display: flex; flex-direction: column; align-items: center; justify-content: center; min-width: 78px; min-height: 78px; border-radius: 13px; background: var(--soft-blue); color: var(--primary); }
.match-badge strong { font-size: 23px; line-height: 1.3; }
.match-badge span { font-size: 10px; font-weight: 800; letter-spacing: 1px; }
.company-main { display: flex; align-items: center; gap: 18px; margin-bottom: 24px; }
.company-avatar { display: grid; place-items: center; flex-shrink: 0; width: 77px; height: 77px; border-radius: 18px; color: white; font-size: 23px; font-weight: 800; }
.company-identity h3 { margin: 0 0 8px; font-size: 17px; font-weight: 650; }
.company-industry { color: var(--primary); font-size: 13px; }
.company-meta { display: flex; flex-wrap: wrap; gap: 13px; margin-bottom: 20px; color: var(--muted); font-size: 11px; }
.company-meta span { display: flex; align-items: center; gap: 6px; }
.company-skills, .explanation-tags { display: flex; flex-wrap: wrap; gap: 9px; }
.company-skills span, .explanation-tags span { padding: 9px 12px; border-radius: 8px; background: var(--soft-blue); color: var(--primary); font-size: 11px; font-weight: 550; }
.company-description { margin: 19px 0 0; color: var(--muted); font-size: 12px; line-height: 1.7; }
.card-explanation { margin-top: 18px; border-top: 1px solid var(--border); }
.why-match-button { display: flex; align-items: center; gap: 8px; width: 100%; padding: 15px 0; border: 0; background: transparent; color: var(--primary); font: inherit; font-size: 12px; font-weight: 700; text-align: left; cursor: pointer; }
.why-match-button > :last-child { margin-left: auto; }
.explanation-panel { padding: 15px; border: 1px solid var(--border); border-radius: 12px; background: var(--bg); }
.explanation-summary { margin: 0 0 15px; color: var(--text); font-size: 12px; line-height: 1.7; }
.explanation-group { margin-top: 14px; }
.explanation-group h4 { display: flex; align-items: center; gap: 7px; margin: 0 0 9px; font-size: 11px; }
.explanation-group ul, .modal-reasons { margin: 0; padding-left: 18px; color: var(--muted); font-size: 11px; line-height: 1.8; }
.explanation-group li + li, .modal-reasons li + li { margin-top: 5px; }
.matched-tag { background: #E8F7EF !important; color: #168653 !important; }
.missing-tag { background: #FFF1E8 !important; color: #B8662C !important; }
.company-actions { display: flex; gap: 10px; margin-top: 22px; padding-top: 20px; border-top: 1px solid var(--border); }
.company-actions button { display: flex; align-items: center; justify-content: center; gap: 7px; min-height: 42px; padding: 0 14px; border-radius: 9px; font: inherit; font-size: 12px; font-weight: 650; cursor: pointer; }
.view-button { flex: 1; border: 1px solid var(--border); background: transparent; color: var(--text); }
.connect-button, .modal-connect { border: 1px solid var(--primary); background: var(--primary); color: white; }
.connect-button.connected { border-color: transparent; background: var(--soft-blue); color: var(--primary); }
button:disabled { opacity: .6; cursor: not-allowed; }
.empty-state { padding: 65px 20px; text-align: center; color: var(--muted); }
.empty-state h3 { margin: 15px 0 7px; color: var(--text); }
.empty-state p { font-size: 13px; }
.empty-state button { margin-top: 12px; padding: 10px 17px; border: 0; border-radius: 9px; background: var(--primary); color: white; cursor: pointer; }
.profile-overlay { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 24px; overflow-y: auto; background: rgba(15,25,45,.58); backdrop-filter: blur(5px); }
.company-modal { position: relative; width: 100%; max-width: 540px; max-height: calc(100vh - 48px); overflow-y: auto; padding: 30px; border: 1px solid rgba(255,255,255,.5); border-radius: 24px; background: var(--surface); color: var(--text); box-shadow: 0 25px 80px rgba(15,25,45,.2); }
.close-modal { display: grid; place-items: center; width: 38px; height: 38px; margin: 0 0 12px auto; border: 0; border-radius: 12px; background: var(--soft-blue); color: var(--primary); cursor: pointer; }
.modal-avatar { display: grid; place-items: center; width: 78px; height: 78px; margin: 0 auto 15px; border-radius: 20px; color: white; font-size: 24px; font-weight: 800; }
.company-modal h2 { margin: 0 0 8px; text-align: center; font-size: 22px; }
.modal-industry { display: block; text-align: center; }
.modal-match { display: flex; justify-content: center; align-items: center; gap: 8px; width: fit-content; margin: 18px auto; padding: 10px 15px; border-radius: 11px; background: var(--soft-blue); color: var(--primary); font-weight: 700; }
.modal-info { display: grid; gap: 12px; padding: 18px; border-radius: 14px; background: var(--soft-blue); color: var(--primary); font-size: 12px; }
.modal-info div { display: flex; align-items: center; gap: 10px; overflow-wrap: anywhere; }
.modal-about { margin-top: 22px; }
.modal-about h3 { margin: 0 0 10px; font-size: 14px; }
.modal-about p { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.8; }
.modal-connect { display: flex; justify-content: center; align-items: center; gap: 9px; width: 100%; min-height: 46px; margin-top: 24px; border: 0; border-radius: 11px; font: inherit; font-size: 13px; font-weight: 650; cursor: pointer; }
@media (max-width: 1050px) { .company-grid { grid-template-columns: repeat(2,minmax(0,1fr)); } }
@media (max-width: 700px) { .discovery-banner { align-items: flex-start; gap: 15px; padding: 23px 18px; } .banner-icon { width: 48px; height: 48px; font-size: 20px; } .banner-content h2 { font-size: 19px; } .company-grid { grid-template-columns: 1fr; } .section-heading { align-items: flex-start; flex-direction: column; } }
@media (max-width: 400px) { .company-actions { flex-direction: column; } .company-actions button { width: 100%; } .company-modal { padding: 22px 18px; } }

/* Job-first compact Smart Match cards */
.company-card { padding: 18px; border-radius: 16px; }
.card-top { margin-bottom: 14px; }
.match-badge { min-width: 62px; min-height: 62px; padding: 8px; border-radius: 12px; }
.company-main { gap: 12px; margin-bottom: 12px; }
.company-avatar { width: 46px; height: 46px; min-width: 46px; border-radius: 12px; font-size: 15px; }
.company-identity h3 { margin: 0 0 5px; font-size: 17px; line-height: 1.35; }
.company-industry { font-size: 11px; }
.company-meta { margin: 10px 0 12px; font-size: 11px; }
.company-description { margin: 10px 0; font-size: 11px; line-height: 1.5; }
.company-actions { margin-top: 12px; }
@media (max-width: 640px) {
    .company-card { padding: 15px; }
    .company-grid { grid-template-columns: minmax(0, 1fr); }
}
</style>
