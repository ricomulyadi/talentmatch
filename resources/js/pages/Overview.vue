
<script setup>
import { ref, onMounted } from 'vue';

const emit = defineEmits(['navigate']);

const loading = ref(true);
const error = ref('');

const stats = ref({
    smart_match_score: null,
    applications: 0,
    connections: 0,
    profile_views: null,
});

const opportunities = ref([]);

async function loadOverview() {
    loading.value = true;
    error.value = '';

    try {
        const response = await fetch('/talent/overview', {
            method: 'GET',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Gagal mengambil data Overview.'
            );
        }

        stats.value = result.stats;
        opportunities.value = result.opportunities || [];

    } catch (err) {
        console.error('Overview error:', err);
        error.value = err.message || 'Terjadi kesalahan saat mengambil data.';
    } finally {
        loading.value = false;
    }
}

function formatWorkMode(value) {
    const modes = {
        remote: 'Remote',
        onsite: 'On-site',
        hybrid: 'Hybrid',
    };

    return modes[value] || value || 'Not specified';
}

function formatJobType(value) {
    if (!value) return 'Not specified';

    return value
        .replace('-', ' ')
        .replace(/\b\w/g, letter => letter.toUpperCase());
}

onMounted(() => {
    loadOverview();
});
</script>

<template>
    <div class="overview-page">

        <!-- WELCOME BANNER -->
        <section class="welcome-banner">
            <div>
                <span class="welcome-label">YOUR TALENT JOURNEY</span>

                <h1>
                    Discover your next
                    <span>opportunity.</span>
                </h1>

                <p>
                    Find the right people, opportunities, and connections
                    to grow your potential.
                </p>

                <button
                    class="banner-button"
                    type="button"
                    @click="emit('navigate', 'smart-match')"
                >
                    Explore Talent
                    <AppIcon
                        name="arrow-up-right"
                        :size="15"
                        class="button-arrow"
                    />
                </button>
            </div>

            <div class="welcome-decoration">
                <div class="decoration-circle">
                    <AppIcon name="sparkles" :size="58" />
                </div>
            </div>
        </section>

        <!-- OVERVIEW STATS -->
        <div class="section-heading">
            <div>
                <h2>Your Overview</h2>
                <p>Here's a snapshot of your activity.</p>
            </div>
        </div>

        <div v-if="loading" class="overview-loading">
            Loading your activity...
        </div>

        <div v-else class="stats-grid">

            <!-- SMART MATCH -->
            <div class="stat-card">
                <div class="stat-top">
                    <span>Smart Match Score</span>
                    <span class="stat-icon blue">
                        <AppIcon name="sparkles" :size="19" />
                    </span>
                </div>

                <h3>
                    {{
                        stats.smart_match_score !== null
                            ? stats.smart_match_score + '%'
                            : '—'
                    }}
                </h3>

                <small>
                    {{
                        stats.smart_match_score !== null
                            ? 'Your best active job match'
                            : 'No active job match yet'
                    }}
                </small>
            </div>

            <!-- APPLICATIONS -->
            <div class="stat-card">
                <div class="stat-top">
                    <span>Applications</span>
                    <span class="stat-icon purple">
                        <AppIcon name="briefcase-business" :size="19" />
                    </span>
                </div>

                <h3>{{ stats.applications }}</h3>
                <small>Total applications</small>
            </div>

            <!-- CONNECTIONS -->
            <div class="stat-card">
                <div class="stat-top">
                    <span>Connections</span>
                    <span class="stat-icon green">
                        <AppIcon name="users" :size="19" />
                    </span>
                </div>

                <h3>{{ stats.connections }}</h3>
                <small>Accepted connections</small>
            </div>

            <!-- PROFILE VIEWS -->
            <div class="stat-card">
                <div class="stat-top">
                    <span>Profile Views</span>
                    <span class="stat-icon orange">
                        <AppIcon name="eye" :size="19" />
                    </span>
                </div>

                <h3>
                    {{
                        stats.profile_views !== null
                            ? stats.profile_views
                            : '—'
                    }}
                </h3>

                <small>
                    {{
                        stats.profile_views !== null
                            ? 'People viewed your profile'
                            : 'Tracking not available yet'
                    }}
                </small>
            </div>

        </div>

        <div v-if="error" class="overview-error">
            {{ error }}
            <button type="button" @click="loadOverview">
                Try again
            </button>
        </div>

        <!-- RECOMMENDED OPPORTUNITIES -->
        <section class="content-section">

            <div class="section-heading">
                <div>
                    <h2>Recommended Opportunities</h2>
                    <p>Opportunities that may fit your interests.</p>
                </div>

                <button
                    class="text-button"
                    type="button"
                    @click="emit('navigate', 'opportunities')"
                >
                    View all
                    <AppIcon name="arrow-up-right" :size="14" />
                </button>
            </div>

            <div v-if="loading" class="empty-opportunities">
                Loading recommended opportunities...
            </div>

            <div
                v-else-if="opportunities.length === 0"
                class="empty-opportunities"
            >
                <div class="empty-icon">
                    <AppIcon name="sparkles" :size="24" />
                </div>

                <h3>Your next opportunity starts here</h3>

                <p>
                    No matching active opportunities are available yet.
                    Complete your profile and add relevant skills to
                    receive better recommendations.
                </p>

                <button
                    class="outline-button"
                    type="button"
                    @click="emit('navigate', 'profile')"
                >
                    Complete Profile
                </button>
            </div>

            <div v-else class="recommended-list">

                <article
                    v-for="job in opportunities"
                    :key="job.job_id"
                    class="recommended-card"
                >
                    <div class="recommended-info">
                        <h3>{{ job.title }}</h3>
                        <p>{{ job.company_name }}</p>

                        <div class="recommended-meta">
                            <span>
                                <AppIcon name="map-pin" :size="14" />
                                {{ job.location || 'Location not specified' }}
                            </span>

                            <span>
                                <AppIcon name="briefcase" :size="14" />
                                {{ formatJobType(job.job_type) }}
                            </span>

                            <span>
                                <AppIcon name="monitor" :size="14" />
                                {{ formatWorkMode(job.work_mode) }}
                            </span>
                        </div>
                    </div>

                    <div class="recommended-score">
                        <strong>{{ job.match_score }}%</strong>
                        <small>Match</small>
                    </div>
                </article>

            </div>

        </section>

    </div>
</template>

<style>
.banner-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 20px;
    border: none;
    border-radius: 9px;
    background: #FFFFFF;
    color: #1760B8;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: transform 0.25s ease, box-shadow 0.25s ease,
        background 0.25s ease;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
}

.banner-button:hover {
    transform: translateY(-3px);
    background: #EAF2FF;
    box-shadow: 0 8px 18px rgba(0, 0, 0, 0.15);
}

.banner-button:active {
    transform: translateY(-1px) scale(0.97);
}

.banner-button:focus-visible {
    outline: 3px solid #A9D0FF;
    outline-offset: 4px;
}

.button-arrow {
    display: inline-block;
    transition: transform 0.25s ease;
}

.banner-button:hover .button-arrow {
    transform: translateX(5px);
}

.overview-loading {
    padding: 30px;
    color: #8793A1;
    text-align: center;
}

.overview-error {
    margin: 16px 0;
    padding: 14px 18px;
    border-radius: 10px;
    background: #FFF0F0;
    color: #B42318;
    font-size: 13px;
}

.overview-error button {
    margin-left: 12px;
    color: #1760B8;
    font-weight: 700;
    cursor: pointer;
}

.recommended-list {
    display: grid;
    gap: 14px;
}

.recommended-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 22px;
    border: 1px solid #E8EAF0;
    border-radius: 14px;
    background: #FFFFFF;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.recommended-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(23, 43, 77, 0.07);
}

.recommended-info h3 {
    margin: 0 0 6px;
    color: #172B4D;
    font-size: 16px;
    font-weight: 700;
}

.recommended-info > p {
    margin: 0 0 12px;
    color: #8793A1;
    font-size: 13px;
}

.recommended-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
}

.recommended-meta span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: #8793A1;
    font-size: 12px;
}

.recommended-score {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex-shrink: 0;
    color: #1760B8;
}

.recommended-score strong {
    font-size: 22px;
    font-weight: 700;
}

.recommended-score small {
    color: #8793A1;
    font-size: 11px;
}

@media (max-width: 600px) {
    .recommended-card {
        align-items: flex-start;
        padding: 16px;
    }

    .recommended-meta {
        flex-direction: column;
        gap: 8px;
    }
}
</style>
