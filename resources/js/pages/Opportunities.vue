<script setup>
import { ref, computed, onMounted } from 'vue';

const axios = window.axios;
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
if (csrfToken) axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const searchQuery = ref('');
const selectedType = ref('All');
const selectedLocation = ref('All');
const selectedWorkMode = ref('All');
const selectedOpportunity = ref(null);
const opportunityList = ref(null);
const opportunities = ref([]);
const appliedIds = ref([]);
const loading = ref(true);
const submitting = ref(false);
const pageError = ref('');
const formError = ref('');
const successMessage = ref('');
const coverLetter = ref('');
const resumeFile = ref(null);

const types = [
    { label: 'All opportunities', value: 'All' },
    { label: 'Full-time', value: 'full-time' },
    { label: 'Part-time', value: 'part-time' },
    { label: 'Internship', value: 'internship' },
    { label: 'Freelance', value: 'freelance' },
    { label: 'Contract', value: 'contract' },
];
const workModes = ['All', 'remote', 'hybrid', 'onsite'];

const locations = computed(() => {
    const values = opportunities.value.map(job => job.location).filter(Boolean);
    return ['All', ...new Set(values)];
});

function normalizeJob(job) {
    const company = job.company || {};
    const skills = [
        ...(Array.isArray(job.skills) ? job.skills.map(skill => skill.name) : []),
        ...(Array.isArray(job.custom_skills) ? job.custom_skills : []),
    ].filter(Boolean);
    const requirements = Array.isArray(job.requirements)
        ? job.requirements
        : String(job.requirements || '').split(/\r?\n|•/).map(value => value.replace(/^[-*]\s*/, '').trim()).filter(Boolean);
    const salaryMin = Number(job.salary_min || 0);
    const salaryMax = Number(job.salary_max || 0);
    let salary = 'Compensation not specified';
    if (salaryMin && salaryMax) salary = `${formatCurrency(salaryMin)} – ${formatCurrency(salaryMax)}`;
    else if (salaryMin) salary = `From ${formatCurrency(salaryMin)}`;
    else if (salaryMax) salary = `Up to ${formatCurrency(salaryMax)}`;

    return {
        ...job,
        companyName: company.name || 'Company',
        companyLogo: company.logo || null,
        initials: (company.name || 'TM').split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase(),
        typeLabel: labelize(job.job_type),
        workModeLabel: labelize(job.work_mode),
        salaryLabel: salary,
        requirementsList: requirements,
        skills,
        deadlineLabel: job.deadline ? formatDate(job.deadline) : 'Not specified',
        postedLabel: job.created_at ? timeAgo(job.created_at) : 'Recently posted',
        locationLabel: job.location || 'Location not specified',
    };
}

function formatCurrency(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
    }).format(value);
}
function formatDate(value) {
    const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
    return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('en-US', {
        day: 'numeric', month: 'long', year: 'numeric',
    }).format(date);
}
function timeAgo(value) {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return 'Recently posted';
    const days = Math.max(0, Math.floor((Date.now() - date.getTime()) / 86400000));
    if (days === 0) return 'Posted today';
    if (days === 1) return 'Posted yesterday';
    if (days < 7) return `Posted ${days} days ago`;
    return `Posted ${Math.floor(days / 7)} week${Math.floor(days / 7) > 1 ? 's' : ''} ago`;
}
function labelize(value) {
    if (!value) return 'Not specified';
    if (value.toLowerCase() === 'onsite') return 'On-site';
    return value.replace(/-/g, ' ').replace(/\b\w/g, char => char.toUpperCase());
}

async function loadOpportunities() {
    loading.value = true;
    pageError.value = '';
    try {
        const [jobsResponse, applicationsResponse] = await Promise.all([
            axios.get('/talent/opportunities'),
            axios.get('/talent/applications'),
        ]);
        opportunities.value = (jobsResponse.data?.data || []).map(normalizeJob);
        appliedIds.value = (applicationsResponse.data?.data || [])
            .map(application => Number(application.job_posting_id));
    } catch (error) {
        pageError.value = error.response?.data?.message || 'Unable to load opportunities. Please refresh the page.';
    } finally {
        loading.value = false;
    }
}

const filteredOpportunities = computed(() => {
    const query = searchQuery.value.toLowerCase().trim();
    return opportunities.value.filter(job => {
        const searchable = [job.title, job.companyName, job.description, job.location, ...(job.skills || [])]
            .join(' ').toLowerCase();
        const matchesSearch = !query || searchable.includes(query);
        const matchesType = selectedType.value === 'All' || job.job_type === selectedType.value;
        const matchesLocation = selectedLocation.value === 'All' || job.location === selectedLocation.value;
        const matchesMode = selectedWorkMode.value === 'All' || job.work_mode === selectedWorkMode.value;
        return matchesSearch && matchesType && matchesLocation && matchesMode;
    });
});

const featuredOpportunities = computed(() => filteredOpportunities.value.slice(0, 2));
const hasFilters = computed(() => searchQuery.value || selectedType.value !== 'All' || selectedLocation.value !== 'All' || selectedWorkMode.value !== 'All');

function openDetails(job) {
    selectedOpportunity.value = job;
    coverLetter.value = '';
    resumeFile.value = null;
    formError.value = '';
    successMessage.value = '';
}
function closeDetails() {
    if (submitting.value) return;
    selectedOpportunity.value = null;
}
function onResumeChange(event) {
    resumeFile.value = event.target.files?.[0] || null;
    formError.value = '';
}
async function applyOpportunity() {
    if (!selectedOpportunity.value || submitting.value) return;
    submitting.value = true;
    formError.value = '';
    successMessage.value = '';
    try {
        const formData = new FormData();
        if (coverLetter.value.trim()) formData.append('cover_letter', coverLetter.value.trim());
        if (resumeFile.value) formData.append('resume', resumeFile.value);
        const response = await axios.post(
            `/talent/jobs/${selectedOpportunity.value.id}/apply`,
            formData,
            {},
        );
        appliedIds.value.push(Number(selectedOpportunity.value.id));
        successMessage.value = response.data?.message || 'Your application has been submitted.';
    } catch (error) {
        formError.value = error.response?.data?.message
            || Object.values(error.response?.data?.errors || {}).flat()[0]
            || 'Your application could not be submitted. Please try again.';
    } finally {
        submitting.value = false;
    }
}
function scrollToOpportunities() {
    // Start scrolling immediately; the list section exists even while data loads.
    const target = opportunityList.value || document.querySelector('.filter-shell');
    target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function resetFilters() {
    searchQuery.value = '';
    selectedType.value = 'All';
    selectedLocation.value = 'All';
    selectedWorkMode.value = 'All';
}

onMounted(loadOpportunities);
</script>

<template>
    <div class="opportunities-page">
        <header class="opportunities-header enter-up">
            <div>
                <span class="eyebrow">YOUR NEXT CHAPTER</span>
                <h1>Find work that <span>moves you forward.</span></h1>
                <p>Explore opportunities, meet ambitious teams, and turn your potential into progress.</p>
            </div>
            <div class="header-art" aria-hidden="true">
                <div class="art-orbit orbit-one"></div>
                <div class="art-orbit orbit-two"></div>
                <div class="art-center"><AppIcon name="briefcase-business" :size="34" /></div>
                <span class="art-spark spark-one">✦</span><span class="art-spark spark-two">✧</span>
            </div>
        </header>

        <section class="opportunity-banner enter-up delay-1">
            <div class="banner-glow"></div>
            <div class="banner-content">
                <span class="banner-kicker"><span class="live-dot"></span> THE NEXT STEP STARTS HERE</span>
                <h2>Your skills deserve<br>the <em>right opportunity.</em></h2>
                <p>Find a role that fits your goals, interests, and the future you want to build.</p>
                <button class="banner-button" type="button" @click="scrollToOpportunities">
                    Explore opportunities <AppIcon name="arrow-up-right" :size="15" />
                </button>
            </div>
            <div class="banner-visual" aria-hidden="true">
                <div class="visual-ring ring-a"></div><div class="visual-ring ring-b"></div>
                <div class="visual-card card-main"><AppIcon name="target" :size="27" /><span>Find your match</span></div>
                <div class="visual-card card-float"><AppIcon name="sparkles" :size="18" /></div>
                <div class="visual-dot dot-a"></div><div class="visual-dot dot-b"></div>
            </div>
        </section>

        <section class="filter-shell enter-up delay-2">
            <div class="filter-topline">
                <div><span class="section-kicker">DISCOVER</span><h2>Explore possibilities</h2></div>
                <span class="result-pill"><span class="live-dot"></span>{{ filteredOpportunities.length }} opportunities</span>
            </div>
            <div class="type-tabs" role="group" aria-label="Filter by job type">
                <button v-for="type in types" :key="type.value" :class="{ active: selectedType === type.value }" @click="selectedType = type.value">
                    {{ type.label }}
                </button>
            </div>
            <div class="filter-controls">
                <label class="search-box">
                    <AppIcon name="search" :size="18" />
                    <input v-model="searchQuery" type="search" placeholder="Search roles, companies, or skills...">
                    <button v-if="searchQuery" class="clear-search" aria-label="Clear search" @click="searchQuery = ''">×</button>
                </label>
                <label class="select-control"><span>Location</span><select v-model="selectedLocation"><option v-for="location in locations" :key="location" :value="location">{{ location === 'All' ? 'All locations' : location }}</option></select></label>
                <label class="select-control"><span>Work mode</span><select v-model="selectedWorkMode"><option v-for="mode in workModes" :key="mode" :value="mode">{{ mode === 'All' ? 'Any mode' : labelize(mode) }}</option></select></label>
                <button v-if="hasFilters" class="reset-button" @click="resetFilters"><AppIcon name="rotate-ccw" :size="14" /> Reset</button>
            </div>
        </section>

        <div v-if="pageError" class="state-panel error-panel"><AppIcon name="alert-circle" :size="22" /><h3>Something went wrong</h3><p>{{ pageError }}</p><button @click="loadOpportunities">Try again</button></div>

        <template v-else>
            <section v-if="loading" class="loading-grid" aria-label="Loading opportunities">
                <div v-for="n in 3" :key="n" class="skeleton-card"><div class="skeleton-line short"></div><div class="skeleton-line title"></div><div class="skeleton-line medium"></div><div class="skeleton-line"></div></div>
            </section>

            <template v-else>
                <section v-if="featuredOpportunities.length" class="featured-section enter-up">
                    <div class="section-heading"><div><span class="section-kicker">A GOOD PLACE TO START</span><h2>Explore the latest roles</h2><p>Fresh opportunities waiting for the right person.</p></div><span class="heading-decoration">✳</span></div>
                    <div class="featured-grid">
                        <article v-for="(job, index) in featuredOpportunities" :key="job.id" class="featured-card" :style="{ '--card-index': index }" @click="openDetails(job)">
                            <div class="featured-top"><span class="featured-icon"><AppIcon name="sparkles" :size="15" /></span><span class="type-chip">{{ job.typeLabel }}</span></div>
                            <div class="company-row">
                                <img v-if="job.companyLogo" :src="`/storage/${job.companyLogo}`" :alt="job.companyName" class="company-logo-image">
                                <div v-else class="company-monogram">{{ job.initials }}</div>
                                <div class="company-title"><h3>{{ job.title }}</h3><p>{{ job.companyName }}</p></div>
                            </div>
                            <p class="featured-description">{{ job.description }}</p>
                            <div class="job-meta"><span><AppIcon name="map-pin" :size="14" />{{ job.locationLabel }}</span><span><AppIcon name="clock-3" :size="14" />{{ job.workModeLabel }}</span></div>
                            <div class="featured-bottom"><strong>{{ job.salaryLabel }}</strong><button aria-label="View opportunity"><AppIcon name="arrow-up-right" :size="17" /></button></div>
                        </article>
                    </div>
                </section>

                <section ref="opportunityList" class="all-opportunities">
                    <div class="section-heading list-heading"><div><span class="section-kicker">FIND YOUR FIT</span><h2>All opportunities</h2><p>Take a closer look at what teams are building.</p></div><span class="total-count">{{ filteredOpportunities.length }} <small>found</small></span></div>
                    <TransitionGroup v-if="filteredOpportunities.length" name="list" tag="div" class="opportunity-list">
                        <article v-for="job in filteredOpportunities" :key="job.id" class="opportunity-card" @click="openDetails(job)">
                            <div class="company-monogram list-monogram">{{ job.initials }}</div>
                            <div class="opportunity-card-info">
                                <div class="opportunity-card-title"><h3>{{ job.title }}</h3><span v-if="appliedIds.includes(Number(job.id))" class="applied-chip"><AppIcon name="check" :size="11" /> Applied</span></div>
                                <p class="opportunity-company">{{ job.companyName }}</p>
                                <div class="opportunity-tags"><span>{{ job.typeLabel }}</span><span>{{ job.locationLabel }}</span><span>{{ job.workModeLabel }}</span><span v-for="skill in job.skills.slice(0, 2)" :key="skill">{{ skill }}</span></div>
                                <p class="opportunity-description">{{ job.description }}</p>
                                <span class="posted-label"><AppIcon name="clock-3" :size="12" /> {{ job.postedLabel }}</span>
                            </div>
                            <div class="opportunity-card-side"><strong>{{ job.salaryLabel }}</strong><button @click.stop="openDetails(job)">View details <AppIcon name="arrow-up-right" :size="14" /></button></div>
                        </article>
                    </TransitionGroup>
                    <div v-else class="empty-state"><div class="empty-icon"><AppIcon name="search-x" :size="27" /></div><h3>No opportunities found</h3><p>Try another keyword or adjust your filters to see more results.</p><button @click="resetFilters">Clear all filters</button></div>
                </section>
            </template>
        </template>

        <Transition name="modal">
            <div v-if="selectedOpportunity" class="opportunity-modal-overlay" @click.self="closeDetails" @keydown.esc="closeDetails">
                <section class="opportunity-modal" role="dialog" aria-modal="true" :aria-label="selectedOpportunity.title">
                    <button class="modal-close" aria-label="Close details" @click="closeDetails"><AppIcon name="x" :size="17" /></button>
                    <div class="modal-heading-row"><div class="company-monogram modal-monogram">{{ selectedOpportunity.initials }}</div><span class="type-chip">{{ selectedOpportunity.typeLabel }}</span></div>
                    <span class="section-kicker">OPPORTUNITY DETAILS</span>
                    <h2>{{ selectedOpportunity.title }}</h2><p class="modal-company-name">{{ selectedOpportunity.companyName }}</p>
                    <div class="modal-meta"><span><AppIcon name="map-pin" :size="15" />{{ selectedOpportunity.locationLabel }}</span><span><AppIcon name="monitor" :size="15" />{{ selectedOpportunity.workModeLabel }}</span><span><AppIcon name="calendar-days" :size="15" />{{ selectedOpportunity.deadlineLabel }}</span></div>
                    <div class="modal-section"><h3>About this opportunity</h3><p>{{ selectedOpportunity.description }}</p></div>
                    <div v-if="selectedOpportunity.requirementsList.length" class="modal-section"><h3>What we're looking for</h3><ul><li v-for="requirement in selectedOpportunity.requirementsList" :key="requirement">{{ requirement }}</li></ul></div>
                    <div v-if="selectedOpportunity.skills.length" class="modal-section"><h3>Skills</h3><div class="skill-chips"><span v-for="skill in selectedOpportunity.skills" :key="skill">{{ skill }}</span></div></div>
                    <div class="compensation-box"><span>Compensation</span><strong>{{ selectedOpportunity.salaryLabel }}</strong></div>

                    <div v-if="appliedIds.includes(Number(selectedOpportunity.id))" class="already-applied"><AppIcon name="check-circle-2" :size="19" /><div><strong>Application submitted</strong><span>Your application has been recorded.</span></div></div>
                    <form v-else class="apply-form" @submit.prevent="applyOpportunity">
                        <div class="form-heading"><h3>Ready to apply?</h3><p>Add a short note and attach your CV (optional).</p></div>
                        <label class="form-field"><span>Cover letter <small>Optional</small></span><textarea v-model="coverLetter" rows="4" maxlength="5000" placeholder="Tell the company why you're a good fit..."></textarea><small class="character-count">{{ coverLetter.length }}/5000</small></label>
                        <label class="upload-field"><input type="file" accept=".pdf,.doc,.docx" @change="onResumeChange"><span class="upload-icon"><AppIcon name="file-up" :size="19" /></span><span class="upload-copy"><strong>{{ resumeFile ? resumeFile.name : 'Attach your CV' }}</strong><small>{{ resumeFile ? 'File selected · click to replace' : 'PDF, DOC, or DOCX · max 5 MB · optional' }}</small></span><AppIcon name="paperclip" :size="17" /></label>
                        <p v-if="formError" class="form-message error-message">{{ formError }}</p>
                        <p v-if="successMessage" class="form-message success-message">{{ successMessage }}</p>
                        <button class="apply-button" type="submit" :disabled="submitting"><span v-if="submitting" class="button-spinner"></span>{{ submitting ? 'Submitting application...' : 'Submit application' }}<AppIcon v-if="!submitting" name="arrow-up-right" :size="16" /></button>
                    </form>
                </section>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.opportunities-page{--tm-blue:#1760b8;--tm-navy:#172b4d;--tm-soft:#eaf2ff;--tm-muted:#718096;color:var(--text);padding-bottom:28px}
.enter-up{animation:enterUp .65s cubic-bezier(.2,.7,.2,1) both}.delay-1{animation-delay:.08s}.delay-2{animation-delay:.16s}
@keyframes enterUp{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
.opportunities-header{display:flex;align-items:center;justify-content:space-between;gap:24px;margin:2px 0 25px}.eyebrow,.section-kicker{display:inline-block;color:var(--tm-blue);font-size:9px;font-weight:850;letter-spacing:1.7px}.opportunities-header h1{max-width:650px;margin:10px 0 9px;font-size:clamp(26px,3vw,36px);line-height:1.15;letter-spacing:-1.5px}.opportunities-header h1 span{color:var(--tm-blue)}.opportunities-header p{max-width:540px;margin:0;color:var(--muted);font-size:12px;line-height:1.8}
.header-art{position:relative;display:grid;place-items:center;width:112px;height:112px;flex:none}.art-center{z-index:2;display:grid;place-items:center;width:58px;height:58px;border-radius:19px;background:linear-gradient(145deg,#2d7bd1,#1453a2);color:#fff;box-shadow:0 12px 30px #1760b83b;animation:float 4s ease-in-out infinite}.art-orbit{position:absolute;border:1px solid #1760b82b;border-radius:50%;animation:orbitPulse 4s ease-in-out infinite}.orbit-one{inset:4px}.orbit-two{inset:17px;animation-delay:1s}.art-spark{position:absolute;color:#f0b84b;font-size:20px}.spark-one{top:4px;right:8px;animation:twinkle 2.5s infinite}.spark-two{bottom:7px;left:8px;animation:twinkle 2.5s 1s infinite}@keyframes float{50%{transform:translateY(-7px) rotate(3deg)}}@keyframes orbitPulse{50%{transform:scale(1.06);opacity:.55}}@keyframes twinkle{50%{opacity:.35;transform:scale(.7) rotate(25deg)}}
.opportunity-banner{position:relative;isolation:isolate;display:flex;justify-content:space-between;min-height:245px;overflow:hidden;padding:30px 36px;border-radius:20px;background:linear-gradient(112deg,#123f7c 0%,#1760b8 54%,#287bd0 100%);color:#fff;box-shadow:0 16px 36px #1760b820}.banner-glow{position:absolute;z-index:-1;width:330px;height:330px;right:13%;top:-190px;border-radius:50%;background:#80baff35;filter:blur(8px)}.banner-content{z-index:2;max-width:490px}.banner-kicker{display:flex;align-items:center;gap:9px;color:#c8e0ff;font-size:9px;font-weight:800;letter-spacing:1.5px}.live-dot{display:inline-block;width:7px;height:7px;border-radius:50%;background:#48d6a0;box-shadow:0 0 0 4px #48d6a025}.banner-content h2{margin:14px 0 9px;font-size:clamp(23px,3vw,31px);line-height:1.2;letter-spacing:-.7px}.banner-content h2 em{color:#a9d1ff;font-style:normal}.banner-content p{max-width:390px;margin:0;color:#d5e6fb;font-size:11px;line-height:1.8}.banner-button{display:flex;align-items:center;gap:12px;margin-top:20px;padding:11px 15px;border:0;border-radius:9px;background:#fff;color:#1556a2;font-size:10px;font-weight:800;cursor:pointer;transition:transform .2s,box-shadow .2s}.banner-button:hover{transform:translateY(-3px);box-shadow:0 8px 20px #061d3e35}.banner-visual{position:absolute;inset:0 0 0 auto;width:43%;display:grid;place-items:center;opacity:.95}.visual-ring{position:absolute;width:210px;height:210px;border:1px solid #ffffff24;border-radius:50%}.ring-b{width:155px;height:155px;border-style:dashed;animation:spin 24s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}.visual-card{position:absolute;display:flex;align-items:center;gap:10px;border:1px solid #ffffff35;border-radius:13px;background:#ffffff18;backdrop-filter:blur(10px);box-shadow:0 12px 28px #082d5b35}.card-main{padding:17px 19px;font-size:12px;font-weight:750;transform:rotate(-6deg);animation:float 5s ease-in-out infinite}.card-main svg{color:#b8dcff}.card-float{top:27%;right:15%;padding:11px;color:#ffe39b;transform:rotate(10deg);animation:float 4s 1s ease-in-out infinite}.visual-dot{position:absolute;width:9px;height:9px;border-radius:50%;background:#f6ce70}.dot-a{top:23%;left:20%}.dot-b{bottom:20%;right:24%;width:6px;height:6px;background:#9be4d1}
.filter-shell{margin-top:24px;padding:20px;border:1px solid var(--border);border-radius:16px;background:var(--surface);box-shadow:0 7px 24px #102a4d08}.filter-topline{display:flex;align-items:center;justify-content:space-between;gap:12px}.filter-topline h2{margin:5px 0 0;font-size:17px;letter-spacing:-.4px}.result-pill{display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:30px;background:var(--bg);color:var(--muted);font-size:9px;font-weight:700}.result-pill .live-dot{width:6px;height:6px}.type-tabs{display:flex;flex-wrap:wrap;gap:7px;margin:18px 0 15px}.type-tabs button{padding:8px 12px;border:1px solid var(--border);border-radius:8px;background:var(--bg);color:var(--muted);font-size:9px;font-weight:650;cursor:pointer;transition:all .2s}.type-tabs button:hover{border-color:#8ab6ed;color:var(--tm-blue);transform:translateY(-1px)}.type-tabs button.active{border-color:var(--tm-blue);background:var(--tm-soft);color:var(--tm-blue);box-shadow:inset 0 0 0 1px #1760b810}.filter-controls{display:grid;grid-template-columns:minmax(200px,1.7fr) minmax(130px,.8fr) minmax(130px,.8fr) auto;gap:10px}.search-box{display:flex;align-items:center;gap:10px;min-width:0;height:42px;padding:0 12px;border:1px solid var(--border);border-radius:9px;background:var(--bg);color:var(--muted);transition:border-color .2s,box-shadow .2s}.search-box:focus-within{border-color:var(--tm-blue);box-shadow:0 0 0 3px #1760b817}.search-box input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:var(--text);font:inherit;font-size:10px}.search-box input::placeholder{color:var(--muted)}.clear-search{border:0;background:none;color:var(--muted);font-size:19px;cursor:pointer}.select-control{display:grid;gap:4px;padding:5px 10px;border:1px solid var(--border);border-radius:9px;background:var(--bg)}.select-control span{color:var(--muted);font-size:8px;font-weight:700}.select-control select{width:100%;border:0;outline:0;background:transparent;color:var(--text);font:inherit;font-size:10px}.reset-button{display:flex;align-items:center;justify-content:center;gap:6px;padding:0 11px;border:0;border-radius:9px;background:var(--tm-soft);color:var(--tm-blue);font-size:9px;font-weight:750;cursor:pointer}
.featured-section,.all-opportunities{margin-top:34px}.all-opportunities{scroll-margin-top:24px}.section-heading{display:flex;align-items:end;justify-content:space-between;gap:12px;margin-bottom:15px}.section-heading h2{margin:5px 0;font-size:18px;letter-spacing:-.5px}.section-heading p{margin:0;color:var(--muted);font-size:10px}.heading-decoration{color:#f0b84b;font-size:28px;animation:twinkle 3s infinite}.featured-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.featured-card{position:relative;overflow:hidden;padding:18px;border:1px solid var(--border);border-radius:15px;background:var(--surface);cursor:pointer;animation:enterUp .55s both;animation-delay:calc(var(--card-index)*.1s);transition:transform .25s,border-color .25s,box-shadow .25s}.featured-card:before{position:absolute;content:'';width:130px;height:130px;right:-70px;top:-75px;border-radius:50%;background:#1760b80b;transition:transform .35s}.featured-card:hover{transform:translateY(-5px);border-color:#8bb8ec;box-shadow:0 14px 30px #163e6e12}.featured-card:hover:before{transform:scale(1.8)}.featured-top{position:relative;display:flex;align-items:center;justify-content:space-between}.featured-icon{display:grid;place-items:center;width:30px;height:30px;border-radius:9px;background:var(--tm-soft);color:var(--tm-blue)}.type-chip{padding:6px 9px;border-radius:7px;background:var(--tm-soft);color:var(--tm-blue);font-size:8px;font-weight:800}.company-row{display:flex;align-items:center;gap:11px;margin-top:17px}.company-monogram{display:grid;place-items:center;width:43px;height:43px;flex:none;border:1px solid #1760b81a;border-radius:13px;background:linear-gradient(145deg,#eaf2ff,#d8e8fc);color:#1759a5;font-size:12px;font-weight:850}.company-logo-image{width:43px;height:43px;flex:none;border:1px solid var(--border);border-radius:13px;object-fit:cover}.company-title{min-width:0}.company-title h3{overflow:hidden;margin:0 0 4px;font-size:12px;text-overflow:ellipsis;white-space:nowrap}.company-title p,.opportunity-company{margin:0;color:var(--muted);font-size:10px}.featured-description{display:block;overflow:visible;min-height:0;margin:14px 0;color:var(--muted);font-size:10px;line-height:1.7;white-space:normal;overflow-wrap:anywhere}.job-meta{display:flex;flex-wrap:wrap;gap:13px;color:var(--muted);font-size:9px}.job-meta span,.posted-label{display:flex;align-items:center;gap:5px}.featured-bottom{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:17px;padding-top:13px;border-top:1px solid var(--border)}.featured-bottom strong{font-size:10px}.featured-bottom button{display:grid;place-items:center;width:30px;height:30px;border:0;border-radius:9px;background:var(--tm-blue);color:#fff;cursor:pointer;transition:transform .2s}.featured-card:hover .featured-bottom button{transform:rotate(45deg)}
.list-heading{margin-bottom:15px}.total-count{color:var(--tm-blue);font-size:20px;font-weight:850}.total-count small{color:var(--muted);font-size:9px;font-weight:600}.opportunity-list{display:grid;gap:11px}.opportunity-card{display:flex;align-items:flex-start;gap:14px;padding:16px;border:1px solid var(--border);border-radius:13px;background:var(--surface);cursor:pointer;transition:transform .22s,border-color .22s,box-shadow .22s}.opportunity-card:hover{transform:translateY(-3px);border-color:#8bb8ec;box-shadow:0 10px 24px #163e6e0d}.list-monogram{width:46px;height:46px;border-radius:12px}.opportunity-card-info{flex:1;min-width:0}.opportunity-card-title{display:flex;align-items:center;flex-wrap:wrap;gap:8px}.opportunity-card-title h3{margin:0;font-size:12px}.applied-chip{display:flex;align-items:center;gap:4px;padding:4px 7px;border-radius:20px;background:#e5f7ee;color:#168653;font-size:8px;font-weight:800}.opportunity-company{margin-top:4px}.opportunity-tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}.opportunity-tags span,.skill-chips span{padding:5px 7px;border-radius:6px;background:var(--bg);color:var(--muted);font-size:8px}.opportunity-description{display:block;overflow:visible;margin:10px 0 7px;color:var(--muted);font-size:10px;line-height:1.6;white-space:normal;overflow-wrap:anywhere}.posted-label{color:var(--muted);font-size:8px}.opportunity-card-side{display:grid;justify-items:end;gap:13px;min-width:145px;text-align:right}.opportunity-card-side strong{font-size:10px;line-height:1.5}.opportunity-card-side button{display:flex;align-items:center;gap:7px;padding:9px 11px;border:0;border-radius:8px;background:var(--tm-blue);color:#fff;font-size:9px;font-weight:750;cursor:pointer;transition:background .2s,transform .2s}.opportunity-card-side button:hover{background:#124b91;transform:translateY(-2px)}
.empty-state,.state-panel{display:grid;justify-items:center;padding:48px 20px;border:1px dashed var(--border);border-radius:15px;background:var(--surface);text-align:center}.empty-icon{display:grid;place-items:center;width:54px;height:54px;border-radius:17px;background:var(--tm-soft);color:var(--tm-blue)}.empty-state h3,.state-panel h3{margin:13px 0 5px;font-size:14px}.empty-state p,.state-panel p{max-width:360px;color:var(--muted);font-size:10px;line-height:1.7}.empty-state button,.state-panel button{padding:9px 13px;border:0;border-radius:8px;background:var(--tm-blue);color:#fff;font-size:10px;font-weight:750;cursor:pointer}.error-panel{margin-top:22px;color:#c24141}.loading-grid{display:grid;gap:11px;margin-top:25px}.skeleton-card{padding:18px;border:1px solid var(--border);border-radius:13px;background:var(--surface)}.skeleton-line{height:10px;width:65%;margin-top:12px;border-radius:8px;background:linear-gradient(90deg,var(--bg),var(--border),var(--bg));background-size:200% 100%;animation:shimmer 1.4s infinite}.skeleton-line.short{width:18%;margin-top:0}.skeleton-line.title{width:42%;height:15px}.skeleton-line.medium{width:80%}@keyframes shimmer{to{background-position:-200% 0}}
.opportunity-modal-overlay{position:fixed;z-index:1000;inset:0;display:grid;place-items:center;padding:20px;background:#101827a8;backdrop-filter:blur(7px);overflow-y:auto}.opportunity-modal{position:relative;width:100%;max-width:590px;max-height:92vh;overflow-y:auto;padding:28px;border:1px solid var(--border);border-radius:19px;background:var(--surface);color:var(--text);box-shadow:0 25px 80px #0004}.modal-close{position:absolute;top:17px;right:17px;display:grid;place-items:center;width:34px;height:34px;border:1px solid var(--border);border-radius:10px;background:var(--bg);color:var(--muted);cursor:pointer;transition:transform .2s}.modal-close:hover{transform:rotate(90deg)}.modal-heading-row{display:flex;align-items:center;gap:10px;margin-bottom:17px}.modal-monogram{width:49px;height:49px}.opportunity-modal>.section-kicker{margin-top:2px}.opportunity-modal h2{max-width:470px;margin:8px 0 5px;font-size:23px;line-height:1.25;letter-spacing:-.6px}.modal-company-name{margin:0;color:var(--muted);font-size:11px}.modal-meta{display:flex;flex-wrap:wrap;gap:13px;margin-top:17px;padding-bottom:17px;border-bottom:1px solid var(--border);color:var(--muted);font-size:9px}.modal-meta span{display:flex;align-items:center;gap:5px}.modal-section{margin-top:19px}.modal-section h3,.form-heading h3{margin:0 0 8px;font-size:12px}.modal-section p,.modal-section li{color:var(--muted);font-size:10px;line-height:1.8}.modal-section p{margin:0}.modal-section ul{display:grid;gap:4px;margin:0;padding-left:17px}.skill-chips{display:flex;flex-wrap:wrap;gap:6px}.compensation-box{display:grid;gap:5px;margin-top:20px;padding:13px 15px;border-radius:11px;background:var(--bg)}.compensation-box span{color:var(--muted);font-size:9px}.compensation-box strong{font-size:12px}.apply-form{margin-top:21px;padding-top:18px;border-top:1px solid var(--border)}.form-heading p{margin:0 0 14px;color:var(--muted);font-size:9px}.form-field{display:grid;gap:7px}.form-field>span{font-size:10px;font-weight:750}.form-field>span small{margin-left:5px;color:var(--muted);font-weight:500}.form-field textarea{width:100%;resize:vertical;padding:11px;border:1px solid var(--border);border-radius:9px;outline:none;background:var(--bg);color:var(--text);font:inherit;font-size:10px;line-height:1.6}.form-field textarea:focus{border-color:var(--tm-blue);box-shadow:0 0 0 3px #1760b817}.character-count{display:block;text-align:right;color:var(--muted);font-size:8px}.upload-field{display:flex;align-items:center;gap:10px;margin-top:13px;padding:12px;border:1px dashed var(--border);border-radius:10px;background:var(--bg);cursor:pointer;transition:border-color .2s}.upload-field:hover{border-color:var(--tm-blue)}.upload-field input{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}.upload-icon{display:grid;place-items:center;width:35px;height:35px;border-radius:9px;background:var(--tm-soft);color:var(--tm-blue)}.upload-copy{display:grid;flex:1;gap:4px;min-width:0}.upload-copy strong{overflow:hidden;font-size:9px;text-overflow:ellipsis;white-space:nowrap}.upload-copy small{color:var(--muted);font-size:8px}.upload-field>svg{color:var(--muted)}.apply-button{display:flex;align-items:center;justify-content:center;gap:9px;width:100%;height:43px;margin-top:15px;border:0;border-radius:9px;background:linear-gradient(100deg,#1760b8,#287bd0);color:#fff;font-size:10px;font-weight:800;cursor:pointer;box-shadow:0 7px 17px #1760b82a;transition:transform .2s,box-shadow .2s}.apply-button:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 10px 22px #1760b83d}.apply-button:disabled{opacity:.7;cursor:wait}.button-spinner{width:14px;height:14px;border:2px solid #ffffff66;border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite}.form-message{margin:10px 0 0;font-size:9px;line-height:1.5}.error-message{color:#d04444}.success-message{color:#168653}.already-applied{display:flex;align-items:center;gap:11px;margin-top:20px;padding:14px;border:1px solid #b9e8cf;border-radius:10px;background:#eaf8f0;color:#168653}.already-applied div{display:grid;gap:3px}.already-applied strong{font-size:10px}.already-applied span{font-size:9px}
.list-enter-active,.list-leave-active{transition:all .25s ease}.list-enter-from,.list-leave-to{opacity:0;transform:translateY(10px)}.modal-enter-active,.modal-leave-active{transition:opacity .22s ease}.modal-enter-active .opportunity-modal,.modal-leave-active .opportunity-modal{transition:transform .22s ease,opacity .22s ease}.modal-enter-from,.modal-leave-to{opacity:0}.modal-enter-from .opportunity-modal,.modal-leave-to .opportunity-modal{opacity:0;transform:translateY(15px) scale(.98)}
@media(max-width:850px){.filter-controls{grid-template-columns:1fr 1fr}.search-box{grid-column:1/-1}.reset-button{min-height:39px}.opportunity-card{flex-wrap:wrap}.opportunity-card-side{display:flex;align-items:center;justify-content:space-between;width:100%;min-width:0;padding-top:12px;border-top:1px solid var(--border);text-align:left}}
@media(max-width:620px){.opportunities-header{align-items:flex-start}.opportunities-header h1{font-size:25px}.header-art{width:72px;height:72px}.art-center{width:43px;height:43px;border-radius:14px}.art-center svg{width:25px}.opportunity-banner{min-height:250px;padding:24px 21px}.banner-visual{right:-28%;width:75%;opacity:.45}.banner-content{max-width:85%}.banner-content h2{font-size:23px}.filter-shell{padding:15px}.filter-topline{align-items:flex-start}.type-tabs{gap:6px}.type-tabs button{padding:8px 9px;font-size:8px}.filter-controls{grid-template-columns:1fr 1fr}.search-box{grid-column:1/-1}.featured-grid{grid-template-columns:1fr}.section-heading h2{font-size:16px}.opportunity-card{gap:10px;padding:13px}.list-monogram{width:40px;height:40px}.opportunity-card-info{flex-basis:calc(100% - 52px)}.opportunity-card-title h3{font-size:11px}.opportunity-card-side strong{max-width:65%;font-size:9px}.opportunity-modal{padding:22px 18px;border-radius:15px}.opportunity-modal h2{font-size:20px}.modal-meta{gap:9px}}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
</style>
