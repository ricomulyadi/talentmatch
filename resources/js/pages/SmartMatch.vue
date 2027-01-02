<script setup>
import { ref, computed, onMounted } from 'vue';

const talents = ref([]);
const jobs = ref([]);
const loading = ref(true);
const errorMessage = ref('');
const infoMessage = ref('');
const searchQuery = ref('');
const selectedJob = ref('all');
const selectedCategory = ref('All');
const selectedTalent = ref(null);
const busyTalentId = ref(null);
const toast = ref('');

const categories = computed(() => [
    'All',
    ...new Set(talents.value.map(t => t.headline || t.current_position).filter(Boolean))
]);

const filteredTalents = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return talents.value.filter(talent => {
        const skillNames = (talent.skills || []).map(skill => skill.name);
        const searchable = [
            talent.name, talent.username, talent.headline,
            talent.current_position, talent.location, talent.bio,
            ...skillNames
        ].filter(Boolean).join(' ').toLowerCase();

        const matchesSearch = !q || searchable.includes(q);
        const matchesCategory = selectedCategory.value === 'All'
            || (talent.headline || talent.current_position) === selectedCategory.value;
        const matchesJob = selectedJob.value === 'all'
            || String(talent.match?.job_id) === String(selectedJob.value);

        return matchesSearch && matchesCategory && matchesJob;
    });
});

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function initials(name = '') {
    return name.trim().split(/\s+/).slice(0, 2)
        .map(part => part[0] || '').join('').toUpperCase() || 'TM';
}

function avatarUrl(path) {
    if (!path) return '';
    if (/^https?:\/\//i.test(path) || path.startsWith('/')) return path;
    return `/storage/${path}`;
}

function showToast(message) {
    toast.value = message;
    window.clearTimeout(showToast.timer);
    showToast.timer = window.setTimeout(() => toast.value = '', 3000);
}

async function loadRecommendations() {
    loading.value = true;
    errorMessage.value = '';
    infoMessage.value = '';

    try {
        const response = await fetch('/recruiter/smart-match', {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Unable to load candidate recommendations.');

        talents.value = Array.isArray(result.data) ? result.data : [];
        jobs.value = Array.isArray(result.jobs) ? result.jobs : [];
        infoMessage.value = result.message || '';
    } catch (error) {
        errorMessage.value = error.message || 'Something went wrong.';
    } finally {
        loading.value = false;
    }
}

async function connectTalent(talent) {
    if (busyTalentId.value) return;
    busyTalentId.value = talent.id;

    try {
        const response = await fetch(`/recruiter/explore-talents/${talent.id}/connect`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({})
        });

        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Connection request failed.');

        talent.connection_status = result.status || 'pending';
        showToast(result.message || 'Connection request sent.');
    } catch (error) {
        showToast(error.message || 'Connection request failed.');
    } finally {
        busyTalentId.value = null;
    }
}

async function viewProfile(talent) {
    selectedTalent.value = talent;
}

onMounted(loadRecommendations);
</script>

<template>
    <div class="recruiter-match-page">
        <header class="match-hero">
            <div>
                <span class="eyebrow">TALENT DISCOVERY · COMPANY</span>
                <h1>Find the people<br><span>behind the potential.</span></h1>
                <p>Discover candidates whose skills and experience align with your active opportunities.</p>
            </div>
            <div class="hero-icon"><AppIcon name="sparkles" :size="36" /></div>
        </header>

        <section class="match-stats">
            <div><small>ACTIVE OPPORTUNITIES</small><strong>{{ jobs.length }}</strong><span>Published by your company</span></div>
            <div><small>RECOMMENDED TALENTS</small><strong>{{ loading ? '—' : talents.length }}</strong><span>Candidate profiles evaluated</span></div>
            <div><small>SHOWING RESULTS</small><strong>{{ loading ? '—' : filteredTalents.length }}</strong><span>Based on selected filters</span></div>
        </section>

        <section class="match-tools">
            <div class="tools-heading">
                <div><span class="eyebrow">SMART MATCH</span><h2>Recommended candidates</h2><p>Ranked using skill compatibility and experience fit.</p></div>
                <button class="refresh-button" @click="loadRecommendations" :disabled="loading">
                    <AppIcon name="refresh-cw" :size="15" /> Refresh
                </button>
            </div>

            <div class="filters">
                <label class="search-field">
                    <AppIcon name="search" :size="17" />
                    <input v-model="searchQuery" placeholder="Search candidate, role, or skill..." />
                </label>
                <label class="job-select">
                    <AppIcon name="briefcase-business" :size="16" />
                    <select v-model="selectedJob">
                        <option value="all">All active opportunities</option>
                        <option v-for="job in jobs" :key="job.id" :value="String(job.id)">{{ job.title }}</option>
                    </select>
                </label>
                <label class="job-select">
                    <AppIcon name="users" :size="16" />
                    <select v-model="selectedCategory">
                        <option v-for="category in categories" :key="category" :value="category">
                            {{ category === 'All' ? 'All professions' : category }}
                        </option>
                    </select>
                </label>
            </div>
        </section>

        <div v-if="loading" class="loading-state">
            <div v-for="n in 4" :key="n" class="loading-card"><div></div><span></span><span></span></div>
        </div>

        <div v-else-if="errorMessage" class="empty-state">
            <AppIcon name="cloud-off" :size="30" />
            <h3>Could not load Smart Match</h3>
            <p>{{ errorMessage }}</p>
            <button class="primary-button" @click="loadRecommendations">Try again</button>
        </div>

        <div v-else-if="!jobs.length" class="empty-state">
            <AppIcon name="briefcase-business" :size="30" />
            <h3>No active opportunities yet</h3>
            <p>{{ infoMessage || 'Publish an active opportunity first. TalentMatch will then recommend candidates based on its requirements.' }}</p>
        </div>

        <div v-else-if="filteredTalents.length" class="candidate-grid">
            <article v-for="talent in filteredTalents" :key="talent.id" class="candidate-card">
                <div class="candidate-top">
                    <span class="match-label"><AppIcon name="sparkles" :size="13" /> MATCHED CANDIDATE</span>
                    <div class="score"><strong>{{ talent.match.score }}%</strong><small>MATCH</small></div>
                </div>

                <div class="candidate-person">
                    <img v-if="avatarUrl(talent.avatar)" :src="avatarUrl(talent.avatar)" :alt="talent.name" />
                    <div v-else class="candidate-avatar">{{ initials(talent.name) }}</div>
                    <div class="candidate-name">
                        <h3>{{ talent.name }}</h3>
                        <small>@{{ talent.username || 'talent' }}</small>
                        <p>{{ talent.headline || talent.current_position || 'TalentMatch member' }}</p>
                    </div>
                </div>

                <div class="candidate-meta">
                    <span v-if="talent.location"><AppIcon name="map-pin" :size="14" />{{ talent.location }}</span>
                    <span><AppIcon name="briefcase-business" :size="14" />{{ talent.experience_years }} years experience</span>
                </div>

                <div class="matched-job"><small>BEST MATCH FOR</small><strong>{{ talent.match.job_title }}</strong></div>

                <div class="score-breakdown">
                    <div><span>Skill compatibility</span><strong>{{ talent.match.skill_score }}%</strong></div>
                    <div class="score-track"><i :style="{ width: talent.match.skill_score + '%' }"></i></div>
                    <div><span>Experience fit</span><strong>{{ talent.match.experience_score }}%</strong></div>
                    <div class="score-track"><i :style="{ width: talent.match.experience_score + '%' }"></i></div>
                </div>

                <div class="skill-tags">
                    <span v-for="skill in talent.match.matched_skills.slice(0, 4)" :key="skill" class="matched">{{ skill }}</span>
                    <span v-for="skill in talent.match.missing_skills.slice(0, 2)" :key="skill" class="missing">{{ skill }}</span>
                    <span v-if="!talent.match.required_skills.length" class="muted-tag">No linked skill requirements</span>
                </div>

                <p class="match-reason"><AppIcon name="info" :size="14" />{{ talent.match.reason }}</p>

                <div class="candidate-actions">
                    <button class="outline-button" @click="viewProfile(talent)">View profile</button>
                    <button class="primary-button" :disabled="busyTalentId === talent.id || talent.connection_status === 'accepted'" @click="connectTalent(talent)">
                        <AppIcon name="user-plus" :size="14" />
                        {{ talent.connection_status === 'accepted' ? 'Connected' : busyTalentId === talent.id ? 'Sending…' : talent.connection_status === 'pending' ? 'Pending' : 'Connect' }}
                    </button>
                </div>
            </article>
        </div>

        <div v-else class="empty-state">
            <AppIcon name="search" :size="30" />
            <h3>No candidates found</h3>
            <p>Try changing your search or filters.</p>
            <button class="outline-button" @click="searchQuery = ''; selectedCategory = 'All'; selectedJob = 'all'">Reset filters</button>
        </div>

        <Transition name="modal">
            <div v-if="selectedTalent" class="profile-overlay" @click.self="selectedTalent = null">
                <section class="profile-modal">
                    <button class="close-button" @click="selectedTalent = null"><AppIcon name="x" :size="18" /></button>
                    <div class="modal-banner"></div>
                    <div class="modal-body">
                        <div class="modal-avatar">
                            <img v-if="avatarUrl(selectedTalent.avatar)" :src="avatarUrl(selectedTalent.avatar)" :alt="selectedTalent.name" />
                            <span v-else>{{ initials(selectedTalent.name) }}</span>
                        </div>
                        <h2>{{ selectedTalent.name }}</h2>
                        <p class="modal-headline">{{ selectedTalent.headline || selectedTalent.current_position }}</p>
                        <div class="modal-meta"><span v-if="selectedTalent.location">{{ selectedTalent.location }}</span><span>{{ selectedTalent.experience_years }} years experience</span></div>
                        <section><h3>About</h3><p>{{ selectedTalent.bio || 'No profile summary added yet.' }}</p></section>
                        <section v-if="selectedTalent.education || selectedTalent.university"><h3>Education</h3><p>{{ selectedTalent.education }} {{ selectedTalent.university ? '· ' + selectedTalent.university : '' }}</p></section>
                        <section><h3>Skills</h3><div class="skill-tags"><span v-for="skill in selectedTalent.skills" :key="skill.id">{{ skill.name }}<small v-if="skill.level"> · {{ skill.level }}</small></span></div></section>
                        <a v-if="selectedTalent.portfolio_url" :href="selectedTalent.portfolio_url" target="_blank" rel="noopener noreferrer" class="portfolio-link">View portfolio <AppIcon name="external-link" :size="14" /></a>
                    </div>
                </section>
            </div>
        </Transition>

        <Transition name="toast"><div v-if="toast" class="toast-message">{{ toast }}</div></Transition>
    </div>
</template>

<style scoped>
.recruiter-match-page{color:var(--text);padding-bottom:30px}
.match-hero{display:flex;align-items:center;justify-content:space-between;min-height:190px;padding:28px 34px;border:1px solid var(--border);border-radius:17px;background:linear-gradient(115deg,#eef4ff,#f4f1ff)}
.eyebrow{color:#1760b8;font-size:9px;font-weight:800;letter-spacing:1.4px}
.match-hero h1{margin:12px 0 9px;color:#172b4d;font-size:clamp(26px,3vw,36px);line-height:1.15;letter-spacing:-1px}
.match-hero h1 span{color:#1760b8}
.match-hero p{max-width:510px;margin:0;color:#64748b;font-size:11px;line-height:1.8}
.hero-icon{display:grid;place-items:center;width:76px;height:76px;margin-right:20px;border:8px solid #ffffffa6;border-radius:23px;background:#1760b8;color:white;box-shadow:0 12px 28px #1760b82a}
.match-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:1px;margin-top:15px;overflow:hidden;border:1px solid var(--border);border-radius:12px;background:var(--border)}
.match-stats>div{display:grid;gap:4px;padding:15px 18px;background:var(--surface)}
.match-stats small{color:var(--muted);font-size:8px;font-weight:800;letter-spacing:.8px}
.match-stats strong{font-size:22px}
.match-stats span{color:var(--muted);font-size:9px}
.match-tools{margin-top:28px}
.tools-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:12px}
.tools-heading h2{margin:6px 0 4px;font-size:20px}
.tools-heading p{margin:0;color:var(--muted);font-size:10px}
.refresh-button{display:flex;align-items:center;gap:7px;padding:9px 12px;border:1px solid var(--border);border-radius:8px;background:var(--surface);color:var(--text);font-size:10px;font-weight:700;cursor:pointer}
.filters{display:grid;grid-template-columns:1.5fr 1fr 1fr;gap:10px;margin-top:16px}
.search-field,.job-select{display:flex;align-items:center;gap:9px;min-width:0;height:43px;padding:0 12px;border:1px solid var(--border);border-radius:8px;background:var(--surface);color:var(--muted)}
.search-field input,.job-select select{width:100%;min-width:0;border:0;outline:0;background:transparent;color:var(--text);font:inherit;font-size:10px}
.candidate-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px;margin-top:17px}
.candidate-card{padding:17px;border:1px solid var(--border);border-radius:12px;background:var(--surface);transition:.2s}
.candidate-card:hover{transform:translateY(-2px);border-color:#1760b84d;box-shadow:0 10px 25px #172b4d0c}
.candidate-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.match-label{display:flex;align-items:center;gap:5px;color:#1760b8;font-size:8px;font-weight:800;letter-spacing:.8px}
.score{display:grid;justify-items:end;padding:6px 9px;border-radius:8px;background:#eaf2ff;color:#1760b8}
.score strong{font-size:17px}.score small{font-size:7px;font-weight:800;letter-spacing:1px}
.candidate-person{display:flex;align-items:center;gap:12px}
.candidate-person img,.candidate-avatar{display:grid;place-items:center;width:52px;height:52px;flex-shrink:0;overflow:hidden;border-radius:13px;object-fit:cover}
.candidate-avatar{background:linear-gradient(145deg,#1760b8,#8067d8);color:#fff;font-size:15px;font-weight:800}
.candidate-name{min-width:0}.candidate-name h3{margin:0 0 3px;font-size:13px}.candidate-name small{color:var(--muted);font-size:9px}.candidate-name p{margin:5px 0 0;color:var(--primary);font-size:10px;font-weight:650}
.candidate-meta{display:flex;flex-wrap:wrap;gap:13px;margin-top:13px;color:var(--muted);font-size:9px}
.candidate-meta span{display:flex;align-items:center;gap:5px}
.matched-job{display:grid;gap:4px;margin-top:15px;padding:10px 11px;border-radius:8px;background:var(--bg)}
.matched-job small{color:var(--muted);font-size:7px;font-weight:800;letter-spacing:.8px}.matched-job strong{font-size:10px}
.score-breakdown{display:grid;grid-template-columns:1fr auto;gap:6px 12px;margin-top:14px;color:var(--muted);font-size:9px}
.score-breakdown strong{color:var(--text);font-size:9px}
.score-track{grid-column:1/-1;height:5px;overflow:hidden;border-radius:8px;background:var(--bg);margin-bottom:3px}
.score-track i{display:block;height:100%;border-radius:8px;background:linear-gradient(90deg,#1760b8,#6d8fe0)}
.skill-tags{display:flex;flex-wrap:wrap;gap:5px;margin-top:14px}
.skill-tags span{padding:6px 8px;border:1px solid var(--border);border-radius:6px;background:var(--bg);color:var(--text);font-size:8px}
.skill-tags .matched{border-color:#b9e3ce;background:#edf8f2;color:#25875d}
.skill-tags .missing{border-color:#f0dfbd;background:#fff8eb;color:#a16b1e}
.skill-tags .muted-tag{color:var(--muted)}
.skill-tags small{color:var(--primary);font-size:7px}
.match-reason{display:flex;align-items:flex-start;gap:7px;margin:13px 0 0;color:var(--muted);font-size:9px;line-height:1.6}
.match-reason :deep(svg){flex-shrink:0;color:var(--primary)}
.candidate-actions{display:flex;gap:8px;margin-top:15px;padding-top:13px;border-top:1px solid var(--border)}
.outline-button,.primary-button{display:flex;align-items:center;justify-content:center;gap:6px;min-height:34px;padding:0 12px;border:1px solid var(--border);border-radius:7px;background:var(--surface);color:var(--text);font-size:9px;font-weight:750;cursor:pointer}
.candidate-actions button{flex:1}
.primary-button{border-color:#1760b8;background:#1760b8;color:white}
.primary-button:disabled{opacity:.65;cursor:default}
.empty-state{display:grid;justify-items:center;margin-top:17px;padding:50px 20px;border:1px dashed var(--border);border-radius:12px;background:var(--surface);text-align:center;color:var(--muted)}
.empty-state :deep(svg){color:var(--primary)}
.empty-state h3{margin:12px 0 5px;color:var(--text);font-size:14px}
.empty-state p{max-width:440px;font-size:10px;line-height:1.7}
.loading-state{display:grid;grid-template-columns:repeat(2,1fr);gap:15px;margin-top:17px}
.loading-card{display:grid;gap:12px;padding:18px;border:1px solid var(--border);border-radius:12px;background:var(--surface)}
.loading-card div,.loading-card span{height:12px;border-radius:8px;background:var(--bg)}.loading-card div{height:48px;width:48px}.loading-card span:last-child{width:65%}
.profile-overlay{position:fixed;z-index:1000;inset:0;display:grid;place-items:center;padding:18px;background:#10182880;backdrop-filter:blur(4px)}
.profile-modal{position:relative;width:min(100%,540px);max-height:90vh;overflow:auto;border:1px solid var(--border);border-radius:16px;background:var(--surface)}
.close-button{position:absolute;z-index:2;right:12px;top:12px;display:grid;place-items:center;width:32px;height:32px;border:0;border-radius:9px;background:#ffffffeb;color:#344054;cursor:pointer}
.modal-banner{height:100px;background:linear-gradient(115deg,#eaf2ff,#f1edff)}
.modal-body{padding:0 23px 23px}
.modal-avatar{display:grid;place-items:center;width:72px;height:72px;margin-top:-36px;overflow:hidden;border:4px solid var(--surface);border-radius:18px;background:linear-gradient(145deg,#1760b8,#8067d8);color:white;font-size:19px;font-weight:800}
.modal-avatar img{width:100%;height:100%;object-fit:cover}
.modal-body h2{margin:12px 0 4px;font-size:19px}.modal-headline{margin:0;color:var(--primary);font-size:11px;font-weight:650}
.modal-meta{display:flex;gap:13px;margin-top:10px;color:var(--muted);font-size:9px}
.modal-body section{margin-top:19px;padding-top:14px;border-top:1px solid var(--border)}
.modal-body section h3{margin:0 0 8px;font-size:11px}.modal-body section p{margin:0;color:var(--muted);font-size:10px;line-height:1.7}
.portfolio-link{display:inline-flex;align-items:center;gap:6px;margin-top:16px;color:var(--primary);font-size:10px;font-weight:700;text-decoration:none}
.toast-message{position:fixed;z-index:1100;right:22px;bottom:22px;padding:12px 15px;border:1px solid var(--border);border-radius:9px;background:var(--surface);box-shadow:0 10px 30px #172b4d1c;color:var(--text);font-size:10px}
.modal-enter-active,.modal-leave-active,.toast-enter-active,.toast-leave-active{transition:.2s}.modal-enter-from,.modal-leave-to,.toast-enter-from,.toast-leave-to{opacity:0}
@media(max-width:850px){.candidate-grid{grid-template-columns:1fr}.filters{grid-template-columns:1fr 1fr}.search-field{grid-column:1/-1}}
@media(max-width:560px){.match-hero{padding:22px 18px}.hero-icon{margin-right:0;width:55px;height:55px}.match-stats{grid-template-columns:1fr}.match-stats>div{padding:12px 15px}.filters{grid-template-columns:1fr}.search-field{grid-column:auto}.tools-heading{align-items:flex-start}.loading-state{grid-template-columns:1fr}}
</style>
