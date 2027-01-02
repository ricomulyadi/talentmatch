<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { messagingStore, startConversation, selectConversation } from '../stores/messagingStore';

const talents = ref([]);
const loading = ref(true);
const errorMessage = ref('');
const searchQuery = ref('');
const selectedCategory = ref('All');
const selectedLocation = ref('All');
const selectedTalent = ref(null);
const detailLoading = ref(false);
const busyTalentId = ref(null);
const toast = ref('');

let searchTimer = null;
let toastTimer = null;

const totalTalents = computed(() => talents.value.length);
const categories = computed(() => [
    'All',
    ...new Set(talents.value
        .map(t => t.headline || t.current_position)
        .filter(Boolean))
]);
const locations = computed(() => [
    'All',
    ...new Set(talents.value.map(t => t.location).filter(Boolean))
]);

const filteredTalents = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return talents.value.filter(talent => {
        const searchable = [
            talent.name,
            talent.username,
            talent.headline,
            talent.current_position,
            talent.location,
            talent.bio,
            ...(talent.skills || []).map(skill => skill.name)
        ].filter(Boolean).join(' ').toLowerCase();

        const matchesSearch = !q || searchable.includes(q);
        const matchesCategory = selectedCategory.value === 'All'
            || (talent.headline || talent.current_position) === selectedCategory.value;
        const matchesLocation = selectedLocation.value === 'All'
            || talent.location === selectedLocation.value;

        return matchesSearch && matchesCategory && matchesLocation;
    });
});

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function showToast(message) {
    toast.value = message;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.value = '', 3000);
}

function initials(name = '') {
    return name.trim().split(/\s+/).slice(0, 2).map(part => part[0] || '').join('').toUpperCase() || 'TM';
}

function avatarUrl(path) {
    if (!path) return '';
    if (/^https?:\/\//i.test(path) || path.startsWith('/')) return path;
    return `/storage/${path}`;
}

function skillNames(talent) {
    return (talent.skills || []).map(skill => skill.name).filter(Boolean);
}

async function loadTalents() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch('/recruiter/explore-talents', {
            method: 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });

        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Failed to load talent profiles.');

        talents.value = Array.isArray(result.data) ? result.data : [];
    } catch (error) {
        errorMessage.value = error.message || 'Something went wrong while loading profiles.';
    } finally {
        loading.value = false;
    }
}

async function viewProfile(talent) {
    selectedTalent.value = { ...talent };
    detailLoading.value = true;

    try {
        const response = await fetch(`/recruiter/explore-talents/${talent.id}`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Could not load profile details.');
        selectedTalent.value = result.data;
    } catch (error) {
        showToast(error.message || 'Could not load profile details.');
    } finally {
        detailLoading.value = false;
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
        if (!response.ok) throw new Error(result.message || 'Could not send connection request.');

        updateConnectionStatus(talent.id, result.status || 'pending');
        if (selectedTalent.value?.id === talent.id) {
            selectedTalent.value.connection_status = result.status || 'pending';
        }
        showToast(result.message || 'Connection request sent.');
    } catch (error) {
        showToast(error.message || 'Connection request failed.');
    } finally {
        busyTalentId.value = null;
    }
}

async function cancelConnection(talent) {
    if (busyTalentId.value) return;
    busyTalentId.value = talent.id;

    try {
        const response = await fetch(`/recruiter/explore-talents/${talent.id}/connect`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Could not withdraw request.');

        updateConnectionStatus(talent.id, null);
        if (selectedTalent.value?.id === talent.id) {
            selectedTalent.value.connection_status = null;
        }
        showToast(result.message || 'Request withdrawn.');
    } catch (error) {
        showToast(error.message || 'Could not withdraw request.');
    } finally {
        busyTalentId.value = null;
    }
}

async function startChat(talent) {
    if (busyTalentId.value) return;

    // API Explore Talent sudah mengirim ID dari tabel users
    const partnerId = talent.id;

    if (!partnerId) {
        showToast('Talent user ID tidak ditemukan.');
        return;
    }

    busyTalentId.value = talent.id;

    try {
        const conversationId = await startConversation(partnerId);

        await selectConversation(conversationId);

        messagingStore.floatingOpen = true;
        selectedTalent.value = null;

    } catch (error) {
        showToast(error.message || 'Could not start conversation.');
        console.error('Start conversation failed:', error);
    } finally {
        busyTalentId.value = null;
    }
}
function updateConnectionStatus(id, status) {
    const item = talents.value.find(t => t.id === id);
    if (item) item.connection_status = status;
}

function resetFilters() {
    searchQuery.value = '';
    selectedCategory.value = 'All';
    selectedLocation.value = 'All';
}

function onKeydown(event) {
    if (event.key === 'Escape') selectedTalent.value = null;
}

onMounted(() => {
    loadTalents();
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    clearTimeout(searchTimer);
    clearTimeout(toastTimer);
});
</script>

<template>
    <div class="explore-page">
        <header class="explore-hero">
            <div class="hero-copy">
                <span class="eyebrow"><span class="eyebrow-dot"></span> TALENT DIRECTORY</span>
                <h1>Discover people.<br><span>Build something great.</span></h1>
                <p>Temukan talenta potensial, kenali keahlian mereka, dan mulai koneksi profesional berikutnya.</p>
            </div>
            <div class="hero-visual" aria-hidden="true">
                <div class="hero-orbit orbit-one"></div>
                <div class="hero-orbit orbit-two"></div>
                <div class="hero-bubble bubble-a"><AppIcon name="palette" :size="19" /></div>
                <div class="hero-bubble bubble-b"><AppIcon name="code-2" :size="19" /></div>
                <div class="hero-bubble bubble-c"><AppIcon name="chart-no-axes-combined" :size="19" /></div>
                <div class="hero-center"><AppIcon name="users-round" :size="37" /></div>
            </div>
        </header>

        <section class="directory-overview">
            <div class="overview-copy">
                <span class="overview-label">COMMUNITY</span>
                <strong>{{ loading ? '—' : totalTalents }}</strong>
                <span>Talent profiles</span>
            </div>
            <div class="overview-divider"></div>
            <div class="overview-copy">
                <span class="overview-label">DISCOVERY</span>
                <strong>{{ loading ? '—' : filteredTalents.length }}</strong>
                <span>Matching your filters</span>
            </div>
            <div class="overview-note"><AppIcon name="sparkles" :size="17" /> Real profiles from TalentMatch</div>
        </section>

        <section class="discovery-toolbar">
            <div class="toolbar-heading">
                <div>
                    <span class="section-kicker">DISCOVER</span>
                    <h2>Explore talent</h2>
                    <p>Search by name, role, location, or skills.</p>
                </div>
                <button class="reset-button" @click="resetFilters">
                    <AppIcon name="rotate-ccw" :size="14" /> Reset
                </button>
            </div>

            <div class="filter-row">
                <label class="search-box">
                    <AppIcon name="search" :size="18" />
                    <input v-model="searchQuery" type="search" placeholder="Try “UI Designer”, “Vue”, or a name..." />
                    <button v-if="searchQuery" class="clear-button" aria-label="Clear search" @click="searchQuery = ''">×</button>
                </label>
                <label class="select-box">
                    <AppIcon name="briefcase-business" :size="16" />
                    <select v-model="selectedCategory" aria-label="Filter by profession">
                        <option value="All">All professions</option>
                        <option v-for="category in categories.slice(1)" :key="category" :value="category">{{ category }}</option>
                    </select>
                </label>
                <label class="select-box">
                    <AppIcon name="map-pin" :size="16" />
                    <select v-model="selectedLocation" aria-label="Filter by location">
                        <option value="All">All locations</option>
                        <option v-for="location in locations.slice(1)" :key="location" :value="location">{{ location }}</option>
                    </select>
                </label>
            </div>
            <div class="active-filter-line">
                <span>{{ filteredTalents.length }} {{ filteredTalents.length === 1 ? 'profile' : 'profiles' }} found</span>
                <span class="live-indicator"><i></i> Live directory</span>
            </div>
        </section>

        <section class="results-section">
            <div v-if="loading" class="talent-grid">
                <article v-for="n in 6" :key="n" class="talent-card skeleton-card">
                    <div class="skeleton-cover"></div>
                    <div class="skeleton-avatar"></div>
                    <div class="skeleton-line wide"></div>
                    <div class="skeleton-line medium"></div>
                    <div class="skeleton-line short"></div>
                    <div class="skeleton-bottom"></div>
                </article>
            </div>

            <div v-else-if="errorMessage" class="state-panel">
                <div class="state-icon"><AppIcon name="cloud-off" :size="25" /></div>
                <h3>Couldn't load the talent directory</h3>
                <p>{{ errorMessage }}</p>
                <button class="primary-button" @click="loadTalents"><AppIcon name="refresh-cw" :size="15" /> Try again</button>
            </div>

            <div v-else-if="filteredTalents.length" class="talent-grid">
                <article v-for="talent in filteredTalents" :key="talent.id" class="talent-card">
                    <div class="card-cover">
                        <div class="cover-pattern"></div>
                        <span class="profile-label"><AppIcon name="badge-check" :size="13" /> TALENT PROFILE</span>
                    </div>

                    <div class="card-main">
                        <div class="person-row">
                            <div class="avatar-wrap">
                                <img v-if="avatarUrl(talent.avatar)" :src="avatarUrl(talent.avatar)" :alt="talent.name" class="person-avatar" />
                                <div v-else class="person-avatar avatar-fallback">{{ initials(talent.name) }}</div>
                            </div>
                            <span class="profile-status" :class="{ pending: talent.connection_status === 'pending', connected: talent.connection_status === 'accepted' }">
                                <i></i>{{ talent.connection_status === 'accepted' ? 'Connected' : talent.connection_status === 'pending' ? 'Pending' : 'Talent' }}
                            </span>
                        </div>

                        <h3>{{ talent.name }}</h3>
                        <p class="person-headline">{{ talent.headline || talent.current_position || 'TalentMatch member' }}</p>
                        <div class="person-meta">
                            <span v-if="talent.location"><AppIcon name="map-pin" :size="13" />{{ talent.location }}</span>
                            <span><AppIcon name="briefcase-business" :size="13" />{{ talent.experience_years || 0 }} yrs experience</span>
                        </div>
                        <p class="person-bio">{{ talent.bio || 'This talent has not added a profile summary yet.' }}</p>

                        <div class="skill-list">
                            <span v-for="skill in (talent.skills || []).slice(0, 4)" :key="skill.id || skill.name">{{ skill.name }}</span>
                            <span v-if="(talent.skills || []).length > 4" class="more-skills">+{{ talent.skills.length - 4 }}</span>
                            <span v-if="!(talent.skills || []).length" class="no-skills">Skills not added yet</span>
                        </div>

                        <div class="card-footer">
                            <button class="view-button" @click="viewProfile(talent)">View profile <AppIcon name="arrow-up-right" :size="14" /></button>
                            <button
                                v-if="talent.connection_status === 'pending'"
                                class="connect-button pending-button"
                                :disabled="busyTalentId === talent.id"
                                @click="cancelConnection(talent)"
                            >{{ busyTalentId === talent.id ? 'Please wait…' : 'Withdraw' }}</button>
                            <button
                                v-else-if="talent.connection_status === 'accepted'"
                                class="connect-button message-button"
                                :disabled="busyTalentId === talent.id"
                                @click="startChat(talent)"
                            ><AppIcon name="message-circle" :size="14" /> {{ busyTalentId === talent.id ? 'Opening...' : 'Message' }}</button>
                            <button
                                v-else
                                class="connect-button"
                                :disabled="busyTalentId === talent.id"
                                @click="connectTalent(talent)"
                            ><AppIcon name="user-plus" :size="14" /> {{ busyTalentId === talent.id ? 'Sending…' : 'Connect' }}</button>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="state-panel">
                <div class="state-icon"><AppIcon name="users-round" :size="25" /></div>
                <h3>No talent found</h3>
                <p>Belum ada profil yang sesuai dengan pencarian atau filter saat ini.</p>
                <button class="primary-button" @click="resetFilters">Clear filters</button>
            </div>
        </section>

        <Transition name="modal">
            <div v-if="selectedTalent" class="profile-overlay" @click.self="selectedTalent = null">
                <section class="profile-dialog" role="dialog" aria-modal="true" aria-label="Talent profile detail">
                    <button class="modal-close" aria-label="Close profile" @click="selectedTalent = null"><AppIcon name="x" :size="19" /></button>
                    <div class="detail-cover"><div class="detail-cover-pattern"></div></div>
                    <div class="detail-content">
                        <div class="detail-avatar">
                            <img v-if="avatarUrl(selectedTalent.avatar)" :src="avatarUrl(selectedTalent.avatar)" :alt="selectedTalent.name" />
                            <span v-else>{{ initials(selectedTalent.name) }}</span>
                        </div>
                        <div v-if="detailLoading" class="detail-loading">Refreshing profile details…</div>
                        <template v-else>
                            <h2>{{ selectedTalent.name }}</h2>
                            <p class="detail-headline">{{ selectedTalent.headline || selectedTalent.current_position || 'TalentMatch member' }}</p>
                            <div class="detail-meta">
                                <span v-if="selectedTalent.location"><AppIcon name="map-pin" :size="14" />{{ selectedTalent.location }}</span>
                                <span><AppIcon name="briefcase-business" :size="14" />{{ selectedTalent.experience_years || 0 }} years experience</span>
                            </div>

                            <div class="detail-section">
                                <h3>About</h3>
                                <p>{{ selectedTalent.bio || 'This talent has not added a profile summary yet.' }}</p>
                            </div>
                            <div class="detail-section" v-if="selectedTalent.current_position || selectedTalent.education || selectedTalent.university">
                                <h3>Background</h3>
                                <p v-if="selectedTalent.current_position"><strong>Current position:</strong> {{ selectedTalent.current_position }}</p>
                                <p v-if="selectedTalent.education"><strong>Education:</strong> {{ selectedTalent.education }}</p>
                                <p v-if="selectedTalent.university"><strong>Institution:</strong> {{ selectedTalent.university }}</p>
                            </div>
                            <div class="detail-section">
                                <h3>Skills & expertise</h3>
                                <div class="detail-skills">
                                    <span v-for="skill in (selectedTalent.skills || [])" :key="skill.id || skill.name">
                                        {{ skill.name }} <small v-if="skill.level">{{ skill.level }}</small>
                                    </span>
                                    <p v-if="!(selectedTalent.skills || []).length">No skills added yet.</p>
                                </div>
                            </div>
                            <div class="detail-section" v-if="selectedTalent.interests?.length">
                                <h3>Interests</h3>
                                <div class="detail-skills"><span v-for="interest in selectedTalent.interests" :key="interest">{{ interest }}</span></div>
                            </div>
                            <div class="detail-section" v-if="selectedTalent.career_goals">
                                <h3>Career goals</h3><p>{{ selectedTalent.career_goals }}</p>
                            </div>
                            <a v-if="selectedTalent.portfolio_url" class="portfolio-link" :href="selectedTalent.portfolio_url" target="_blank" rel="noopener noreferrer">
                                <AppIcon name="external-link" :size="15" /> View portfolio
                            </a>
                            <div class="detail-actions">
                                <button
                                    v-if="selectedTalent.connection_status === 'pending'"
                                    class="connect-button pending-button"
                                    :disabled="busyTalentId === selectedTalent.id"
                                    @click="cancelConnection(selectedTalent)"
                                >Withdraw request</button>
                                <button
                                    v-else-if="selectedTalent.connection_status === 'accepted'"
                                    class="connect-button message-button"
                                    :disabled="busyTalentId === selectedTalent.id"
                                    @click="startChat(selectedTalent)"
                                ><AppIcon name="message-circle" :size="14" /> {{ busyTalentId === selectedTalent.id ? 'Opening...' : 'Message' }}</button>
                                <button
                                    v-else
                                    class="connect-button"
                                    :disabled="busyTalentId === selectedTalent.id"
                                    @click="connectTalent(selectedTalent)"
                                ><AppIcon name="user-plus" :size="14" /> Send connection request</button>
                            </div>
                        </template>
                    </div>
                </section>
            </div>
        </Transition>

        <Transition name="toast">
            <div v-if="toast" class="explore-toast"><AppIcon name="info" :size="16" />{{ toast }}</div>
        </Transition>
    </div>
</template>

<style scoped>
.explore-page{color:var(--text);padding-bottom:28px}
.explore-hero{position:relative;display:flex;align-items:center;justify-content:space-between;min-height:220px;overflow:hidden;padding:30px 38px;border:1px solid var(--border);border-radius:18px;background:linear-gradient(115deg,#f4f7ff 0%,#eef4ff 55%,#f8f7ff 100%)}
.hero-copy{position:relative;z-index:2;max-width:560px}
.eyebrow,.section-kicker{display:inline-flex;align-items:center;gap:8px;color:#1760b8;font-size:9px;font-weight:800;letter-spacing:1.5px}
.eyebrow-dot{width:7px;height:7px;border-radius:50%;background:#2e9d70;box-shadow:0 0 0 4px #2e9d7018}
.explore-hero h1{margin:13px 0 10px;color:#172b4d;font-size:clamp(26px,3vw,37px);line-height:1.13;letter-spacing:-1.4px}
.explore-hero h1 span{color:#1760b8}
.explore-hero p{max-width:480px;margin:0;color:#64748b;font-size:12px;line-height:1.8}
.hero-visual{position:relative;width:210px;height:170px;margin-right:24px;flex-shrink:0}
.hero-orbit{position:absolute;border:1px solid #1760b825;border-radius:50%;transform:rotate(-25deg)}
.orbit-one{inset:15px 5px}
.orbit-two{inset:31px -6px;transform:rotate(25deg)}
.hero-center{position:absolute;top:50%;left:50%;display:grid;place-items:center;width:76px;height:76px;border:8px solid #ffffffb8;border-radius:25px;background:#1760b8;color:white;box-shadow:0 14px 35px #1760b82b;transform:translate(-50%,-50%)}
.hero-bubble{position:absolute;z-index:2;display:grid;place-items:center;width:39px;height:39px;border:1px solid #ffffff;background:#fff;border-radius:13px;color:#1760b8;box-shadow:0 8px 20px #172b4d12}
.bubble-a{top:7px;left:35px}.bubble-b{right:17px;top:25px;color:#8067d8}.bubble-c{bottom:7px;left:75px;color:#27966b}
.directory-overview{display:flex;align-items:center;gap:25px;margin-top:17px;padding:16px 20px;border:1px solid var(--border);border-radius:13px;background:var(--surface)}
.overview-copy{display:grid;grid-template-columns:auto;gap:3px;min-width:112px}
.overview-label{color:var(--muted);font-size:8px;font-weight:800;letter-spacing:1px}
.overview-copy strong{font-size:22px;line-height:1.2}
.overview-copy>span:last-child{color:var(--muted);font-size:9px}
.overview-divider{width:1px;height:43px;background:var(--border)}
.overview-note{display:flex;align-items:center;gap:8px;margin-left:auto;color:var(--muted);font-size:10px}
.overview-note :deep(svg){color:#8067d8}
.discovery-toolbar{margin-top:29px}
.toolbar-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:15px}
.toolbar-heading h2{margin:6px 0 4px;font-size:21px;letter-spacing:-.5px}
.toolbar-heading p{margin:0;color:var(--muted);font-size:11px}
.reset-button{display:flex;align-items:center;gap:7px;padding:8px 11px;border:1px solid var(--border);border-radius:8px;background:var(--surface);color:var(--muted);font-size:10px;font-weight:700;cursor:pointer}
.reset-button:hover{border-color:var(--primary);color:var(--primary)}
.filter-row{display:grid;grid-template-columns:minmax(220px,1.6fr) minmax(160px,1fr) minmax(150px,.8fr);gap:10px;margin-top:17px}
.search-box,.select-box{display:flex;align-items:center;gap:10px;min-width:0;height:44px;padding:0 13px;border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--muted)}
.search-box:focus-within,.select-box:focus-within{border-color:var(--primary);box-shadow:0 0 0 3px #1760b812}
.search-box input,.select-box select{width:100%;min-width:0;border:0;outline:0;background:transparent;color:var(--text);font:inherit;font-size:10px}
.search-box input::placeholder{color:var(--muted)}
.select-box select{cursor:pointer}
.clear-button{border:0;background:transparent;color:var(--muted);font-size:20px;cursor:pointer}
.active-filter-line{display:flex;align-items:center;justify-content:space-between;margin-top:12px;color:var(--muted);font-size:9px}
.live-indicator{display:flex;align-items:center;gap:6px}
.live-indicator i{width:6px;height:6px;border-radius:50%;background:#2eaa73;box-shadow:0 0 0 3px #2eaa7318}
.results-section{margin-top:14px}
.talent-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px}
.talent-card{min-width:0;overflow:hidden;border:1px solid var(--border);border-radius:13px;background:var(--surface);transition:transform .2s,border-color .2s,box-shadow .2s}
.talent-card:hover{transform:translateY(-3px);border-color:#1760b84d;box-shadow:0 13px 30px #172b4d0c}
.card-cover{position:relative;height:69px;overflow:hidden;background:linear-gradient(115deg,#eaf2ff,#f1edff)}
.cover-pattern,.detail-cover-pattern{position:absolute;inset:0;background-image:radial-gradient(#1760b81c 1px,transparent 1px);background-size:13px 13px}
.card-cover:after{position:absolute;right:-25px;top:-63px;width:150px;height:150px;border:1px solid #1760b81c;border-radius:50%;content:""}
.profile-label{position:absolute;right:12px;top:12px;display:flex;align-items:center;gap:5px;padding:5px 7px;border:1px solid #ffffff;background:#ffffffc9;border-radius:5px;color:#1760b8;font-size:7px;font-weight:800;letter-spacing:.7px}
.card-main{padding:10px 15px 14px}
.person-row{display:flex;align-items:center;justify-content:space-between;margin-top:0}
.avatar-wrap{padding:3px;border-radius:17px;background:var(--surface)}
.person-avatar{display:grid;place-items:center;width:58px;height:58px;border:2px solid var(--surface);border-radius:14px;object-fit:cover}
.avatar-fallback{background:linear-gradient(145deg,#1760b8,#8067d8);color:white;font-size:17px;font-weight:800}
.profile-status{display:flex;align-items:center;gap:5px;margin-bottom:6px;padding:5px 7px;border-radius:5px;background:#edf8f2;color:#25875d;font-size:8px;font-weight:700}
.profile-status i{width:5px;height:5px;border-radius:50%;background:currentColor}
.profile-status.pending{background:#fff6e8;color:#b7791f}.profile-status.connected{background:#edf8f2;color:#25875d}
.card-main h3{overflow:hidden;margin:12px 0 4px;font-size:14px;text-overflow:ellipsis;white-space:nowrap}
.person-headline{min-height:30px;margin:0;color:var(--primary);font-size:10px;font-weight:650;line-height:1.5}
.person-meta{display:flex;flex-wrap:wrap;gap:11px;margin-top:9px;color:var(--muted);font-size:9px}
.person-meta span{display:flex;align-items:center;gap:4px}
.person-bio {
    display: -webkit-box;
    min-height: 48px;
    overflow: hidden;
    margin: 12px 0;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.65;

    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
    line-clamp: 3;
}
.skill-list{display:flex;flex-wrap:wrap;gap:5px;min-height:25px}
.skill-list span,.detail-skills span{padding:6px 8px;border:1px solid var(--border);border-radius:6px;background:var(--bg);color:var(--text);font-size:8px}
.skill-list .more-skills{background:#edf3ff;border-color:#dbe8ff;color:#1760b8;font-weight:700}
.skill-list .no-skills{color:var(--muted);font-style:italic}
.card-footer{display:flex;gap:7px;margin-top:14px;padding-top:12px;border-top:1px solid var(--border)}
.card-footer button,.connect-button{display:flex;align-items:center;justify-content:center;gap:6px;min-height:34px;padding:0 10px;border-radius:7px;font-size:9px;font-weight:750;cursor:pointer;transition:.2s}
.view-button{flex:1;border:1px solid var(--border);background:var(--surface);color:var(--text)}
.view-button:hover{border-color:var(--primary);color:var(--primary)}
.connect-button{border:1px solid var(--primary);background:var(--primary);color:white}
.connect-button:hover{background:#124b91}
.connect-button:disabled{cursor:default;opacity:.8}
.pending-button{border-color:#e7c98e;background:#fff7e9;color:#9a681c}
.pending-button:hover{background:#ffefcf}
.connected-button{border-color:#b9e3ce;background:#edf8f2;color:#25875d}
.connected-button:hover{background:#edf8f2}
.message-button{border-color:#1760b8;background:#1760b8;color:#fff}
.message-button:hover{background:#124b91;border-color:#124b91}
.state-panel{display:grid;justify-items:center;padding:55px 20px;border:1px dashed var(--border);border-radius:13px;background:var(--surface);text-align:center}
.state-icon{display:grid;place-items:center;width:48px;height:48px;border-radius:15px;background:var(--soft-blue);color:var(--primary)}
.state-panel h3{margin:13px 0 5px;font-size:15px}
.state-panel p{max-width:390px;margin:0 0 15px;color:var(--muted);font-size:10px;line-height:1.7}
.primary-button{display:flex;align-items:center;gap:7px;padding:9px 13px;border:0;border-radius:7px;background:var(--primary);color:#fff;font-size:10px;font-weight:700;cursor:pointer}
.skeleton-card{padding-bottom:15px}
.skeleton-cover{height:69px;background:linear-gradient(90deg,var(--bg),var(--soft-blue),var(--bg));background-size:200% 100%;animation:shimmer 1.4s infinite}
.skeleton-avatar{width:58px;height:58px;margin:-27px 0 13px 15px;border:3px solid var(--surface);border-radius:14px;background:var(--bg)}
.skeleton-line{height:9px;margin:10px 15px;border-radius:8px;background:var(--bg)}
.skeleton-line.wide{width:58%}.skeleton-line.medium{width:42%}.skeleton-line.short{width:75%}
.skeleton-bottom{height:33px;margin:17px 15px 0;border-radius:7px;background:var(--bg)}
@keyframes shimmer{to{background-position:-200% 0}}
.profile-overlay{position:fixed;z-index:1000;inset:0;display:flex;align-items:center;justify-content:center;padding:20px;background:#10182880;backdrop-filter:blur(4px)}
.profile-dialog{position:relative;width:min(100%,590px);max-height:90vh;overflow:auto;border:1px solid var(--border);border-radius:17px;background:var(--surface);box-shadow:0 25px 80px #0003}
.modal-close{position:absolute;z-index:3;top:12px;right:12px;display:grid;place-items:center;width:34px;height:34px;border:1px solid #ffffffa6;border-radius:10px;background:#ffffffeb;color:#344054;cursor:pointer}
.detail-cover{position:relative;height:112px;overflow:hidden;background:linear-gradient(115deg,#eaf2ff,#f1edff)}
.detail-cover:after{position:absolute;right:30px;top:-100px;width:240px;height:240px;border:1px solid #1760b81f;border-radius:50%;content:""}
.detail-content{padding:0 27px 25px}
.detail-avatar{display:grid;place-items:center;width:82px;height:82px;margin-top:-41px;overflow:hidden;border:4px solid var(--surface);border-radius:21px;background:linear-gradient(145deg,#1760b8,#8067d8);color:#fff;font-size:22px;font-weight:800;position:relative}
.detail-avatar img{width:100%;height:100%;object-fit:cover}
.detail-content h2{margin:13px 0 4px;font-size:21px}
.detail-headline{margin:0;color:var(--primary);font-size:12px;font-weight:650}
.detail-meta{display:flex;flex-wrap:wrap;gap:15px;margin-top:12px;color:var(--muted);font-size:10px}
.detail-meta span{display:flex;align-items:center;gap:5px}
.detail-section{margin-top:22px;padding-top:17px;border-top:1px solid var(--border)}
.detail-section h3{margin:0 0 9px;font-size:12px}
.detail-section p{margin:5px 0;color:var(--muted);font-size:10px;line-height:1.8}
.detail-section p strong{color:var(--text)}
.detail-skills{display:flex;flex-wrap:wrap;gap:7px}
.detail-skills small{margin-left:4px;color:var(--primary);font-size:7px}
.portfolio-link{display:inline-flex;align-items:center;gap:7px;margin-top:18px;color:var(--primary);font-size:10px;font-weight:700;text-decoration:none}
.detail-actions{display:flex;justify-content:flex-end;margin-top:20px;padding-top:16px;border-top:1px solid var(--border)}
.detail-actions .connect-button{min-height:38px;padding:0 16px}
.detail-loading{margin-top:13px;color:var(--muted);font-size:10px}
.explore-toast{position:fixed;z-index:1100;right:24px;bottom:24px;display:flex;align-items:center;gap:9px;max-width:min(420px,calc(100vw - 32px));padding:12px 15px;border:1px solid var(--border);border-radius:10px;background:var(--surface);color:var(--text);box-shadow:0 12px 35px #172b4d1c;font-size:10px}
.modal-enter-active,.modal-leave-active,.toast-enter-active,.toast-leave-active{transition:opacity .2s,transform .2s}
.modal-enter-from,.modal-leave-to{opacity:0}.modal-enter-from .profile-dialog,.modal-leave-to .profile-dialog{transform:translateY(12px) scale(.98)}
.toast-enter-from,.toast-leave-to{opacity:0;transform:translateY(8px)}
@media(max-width:1050px){.talent-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hero-visual{margin-right:0}}
@media(max-width:720px){.explore-hero{min-height:190px;padding:25px}.hero-visual{width:145px;transform:scale(.82);transform-origin:center right;margin-left:-20px}.filter-row{grid-template-columns:1fr 1fr}.search-box{grid-column:1/-1}.directory-overview{gap:15px}.overview-note{font-size:0}.overview-note :deep(svg){width:18px;height:18px}}
@media(max-width:560px){.explore-hero{padding:22px 18px}.hero-visual{position:absolute;right:-22px;opacity:.35}.hero-copy{max-width:100%}.explore-hero h1{font-size:27px}.directory-overview{gap:11px;padding:13px}.overview-copy{min-width:0}.overview-copy strong{font-size:19px}.overview-divider{height:38px}.overview-note{display:none}.toolbar-heading h2{font-size:19px}.filter-row{grid-template-columns:1fr}.search-box{grid-column:auto}.talent-grid{grid-template-columns:1fr}.profile-overlay{padding:10px}.profile-dialog{max-height:94vh}.detail-content{padding:0 19px 21px}}
</style>
