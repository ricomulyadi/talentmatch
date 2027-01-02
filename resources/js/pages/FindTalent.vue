
<script setup>
import { ref, computed } from 'vue';

const searchQuery = ref('');
const selectedCategory = ref('All');
const selectedCandidate = ref(null);

const categories = [
    'All',
    'UI/UX Design',
    'Graphic Design',
    'Web Development',
    'Marketing'
];

const candidates = ref([
    {
        id: 1,
        name: 'Alexandra Putri',
        username: '@alexputri',
        role: 'UI/UX Designer',
        location: 'Jakarta, Indonesia',
        experience: '2 Years Experience',
        category: 'UI/UX Design',
        skills: ['Figma', 'Wireframing', 'Prototyping'],
        match: 96,
        initials: 'AP',
        color: '#8065D9',
        description: 'Passionate UI/UX Designer with experience creating intuitive and user-friendly digital experiences.',
        connected: false
    },
    {
        id: 2,
        name: 'Daniel Wijaya',
        username: '@danielw',
        role: 'Frontend Developer',
        location: 'Bandung, Indonesia',
        experience: '3 Years Experience',
        category: 'Web Development',
        skills: ['Vue.js', 'JavaScript', 'CSS'],
        match: 92,
        initials: 'DW',
        color: '#258F9B',
        description: 'Frontend Developer focused on building responsive and interactive web applications.',
        connected: false
    },
    {
        id: 3,
        name: 'Sarah Amelia',
        username: '@sarahamelia',
        role: 'Graphic Designer',
        location: 'Palembang, Indonesia',
        experience: '2 Years Experience',
        category: 'Graphic Design',
        skills: ['Photoshop', 'Illustrator', 'Branding'],
        match: 89,
        initials: 'SA',
        color: '#D47D9B',
        description: 'Creative Graphic Designer who enjoys developing visual identities and engaging designs.',
        connected: false
    },
    {
        id: 4,
        name: 'Kevin Pratama',
        username: '@kevinp',
        role: 'Fullstack Developer',
        location: 'Jakarta, Indonesia',
        experience: '3 Years Experience',
        category: 'Web Development',
        skills: ['Laravel', 'Vue.js', 'MySQL'],
        match: 87,
        initials: 'KP',
        color: '#4D9B79',
        description: 'Fullstack Developer experienced in developing scalable web applications.',
        connected: false
    },
    {
        id: 5,
        name: 'Nadia Rahma',
        username: '@nadiarahma',
        role: 'Digital Marketer',
        location: 'Yogyakarta, Indonesia',
        experience: '2 Years Experience',
        category: 'Marketing',
        skills: ['SEO', 'Social Media', 'Analytics'],
        match: 84,
        initials: 'NR',
        color: '#C58A50',
        description: 'Digital Marketer interested in brand growth, campaign strategy, and audience engagement.',
        connected: false
    },
    {
        id: 6,
        name: 'Rizky Firmansyah',
        username: '@rizkyf',
        role: 'Mobile Developer',
        location: 'Palembang, Indonesia',
        experience: '3 Years Experience',
        category: 'Web Development',
        skills: ['Flutter', 'Dart', 'Firebase'],
        match: 81,
        initials: 'RF',
        color: '#647CC0',
        description: 'Mobile Developer passionate about creating useful and reliable mobile applications.',
        connected: false
    }
]);

const filteredCandidates = computed(() => {
    return candidates.value.filter(candidate => {
        const query = searchQuery.value.toLowerCase();

        const matchesSearch =
            candidate.name.toLowerCase().includes(query) ||
            candidate.role.toLowerCase().includes(query) ||
            candidate.skills.some(skill =>
                skill.toLowerCase().includes(query)
            );

        const matchesCategory =
            selectedCategory.value === 'All' ||
            candidate.category === selectedCategory.value;

        return matchesSearch && matchesCategory;
    });
});

function connectCandidate(candidate) {
    candidate.connected = !candidate.connected;
}

function closeProfile() {
    selectedCandidate.value = null;
}
</script>

<template>
    <div class="find-talent-page">

        <!-- PAGE INTRO -->
        <div class="page-intro">
            <h1>Find Your Next Talent</h1>
            <p>
                Discover people who share the skills, interests,
                and professional goals your company needs.
            </p>
        </div>

        <!-- MATCH DISCOVERY BANNER -->
        <section class="discovery-banner">
            <div class="banner-icon">
                <AppIcon name="sparkles" />
            </div>

            <div class="banner-content">
                <span class="banner-label">YOUR TALENT DISCOVERY</span>

                <h2>
                    {{ filteredCandidates.length }} talents found for you
                </h2>

                <p>
                    Discover potential candidates based on skills,
                    experience, and professional compatibility.
                </p>
            </div>
        </section>

        <!-- SEARCH -->
        <div class="search-container">
            <AppIcon name="search" />

            <input
                v-model="searchQuery"
                type="text"
                placeholder="Search by name, role, or skill..."
            />
        </div>

        <!-- CATEGORY FILTER -->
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

        <!-- CANDIDATES -->
        <section class="recommended-section">

            <div class="section-heading">
                <div>
                    <h2>Recommended Talents</h2>
                    <p>People we think you should connect with.</p>
                </div>

                <div class="result-count">
                    {{ filteredCandidates.length }} Results
                </div>
            </div>

            <div
                v-if="filteredCandidates.length"
                class="candidate-grid"
            >
                <article
                    v-for="candidate in filteredCandidates"
                    :key="candidate.id"
                    class="candidate-card"
                >

                    <!-- CARD TOP -->
                    <div class="card-top">
                        <span class="recommended-label">
                            <AppIcon name="sparkles" />
                            RECOMMENDED
                        </span>

                        <div class="match-badge">
                            <strong>{{ candidate.match }}%</strong>
                            <span>MATCH</span>
                        </div>
                    </div>

                    <!-- CANDIDATE INFO -->
                    <div class="candidate-main">
                        <div
                            class="candidate-avatar"
                            :style="{ background: candidate.color }"
                        >
                            {{ candidate.initials }}
                        </div>

                        <div class="candidate-identity">
                            <h3>{{ candidate.name }}</h3>
                            <span class="candidate-username">
                                {{ candidate.username }}
                            </span>
                            <strong class="candidate-role">
                                {{ candidate.role }}
                            </strong>
                        </div>
                    </div>

                    <!-- LOCATION -->
                    <div class="candidate-location">
                        <AppIcon name="map-pin" />
                        <span>{{ candidate.location }}</span>
                    </div>

                    <!-- SKILLS -->
                    <div class="candidate-skills">
                        <span
                            v-for="skill in candidate.skills"
                            :key="skill"
                        >
                            {{ skill }}
                        </span>
                    </div>

                    <!-- DESCRIPTION -->
                    <p class="candidate-description">
                        {{ candidate.description }}
                    </p>

                    <!-- ACTIONS -->
                    <div class="candidate-actions">
                        <button
                            class="view-profile-button"
                            @click="selectedCandidate = candidate"
                        >
                            View Profile
                        </button>

                        <button
                            class="connect-button"
                            :class="{ connected: candidate.connected }"
                            @click="connectCandidate(candidate)"
                        >
                            <AppIcon
                                :name="candidate.connected ? 'check' : 'user-plus'"
                            />

                            {{ candidate.connected ? 'Connected' : 'Connect' }}
                        </button>
                    </div>

                </article>
            </div>

            <!-- EMPTY STATE -->
            <div v-else class="empty-state">
                <AppIcon name="search-x" />
                <h3>No talents found</h3>
                <p>
                    Try searching with another keyword or category.
                </p>

                <button
                    @click="
                        searchQuery = '';
                        selectedCategory = 'All';
                    "
                >
                    Clear Filters
                </button>
            </div>

        </section>

        <!-- PROFILE MODAL -->
        <div
            v-if="selectedCandidate"
            class="profile-overlay"
            @click.self="closeProfile"
        >
            <div class="profile-modal">

                <button
                    class="close-modal"
                    @click="closeProfile"
                >
                    <AppIcon name="x" />
                </button>

                <div
                    class="modal-avatar"
                    :style="{ background: selectedCandidate.color }"
                >
                    {{ selectedCandidate.initials }}
                </div>

                <h2>{{ selectedCandidate.name }}</h2>
                <span class="modal-username">
                    {{ selectedCandidate.username }}
                </span>

                <strong class="modal-role">
                    {{ selectedCandidate.role }}
                </strong>

                <div class="modal-match">
                    <AppIcon name="sparkles" />
                    {{ selectedCandidate.match }}% Match
                </div>

                <div class="modal-info">
                    <div>
                        <AppIcon name="map-pin" />
                        {{ selectedCandidate.location }}
                    </div>

                    <div>
                        <AppIcon name="briefcase-business" />
                        {{ selectedCandidate.experience }}
                    </div>
                </div>

                <div class="modal-about">
                    <h3>About</h3>
                    <p>{{ selectedCandidate.description }}</p>
                </div>

                <div class="modal-about">
                    <h3>Skills</h3>

                    <div class="candidate-skills">
                        <span
                            v-for="skill in selectedCandidate.skills"
                            :key="skill"
                        >
                            {{ skill }}
                        </span>
                    </div>
                </div>

                <button
                    class="modal-connect"
                    @click="connectCandidate(selectedCandidate)"
                >
                    <AppIcon
                        :name="selectedCandidate.connected ? 'check' : 'user-plus'"
                    />
                    {{ selectedCandidate.connected ? 'Connected' : 'Connect with Talent' }}
                </button>

            </div>
        </div>

    </div>
</template>

<style scoped>
.find-talent-page {
    width: 100%;
    color: var(--text);
}

/* INTRO */

.page-intro {
    margin-bottom: 25px;
}

.page-intro h1 {
    margin: 0 0 7px;
    font-size: 25px;
    font-weight: 750;
    letter-spacing: -0.5px;
}

.page-intro p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.6;
}

/* BANNER */

.discovery-banner {
    display: flex;
    align-items: center;
    gap: 25px;
    padding: 30px 34px;
    margin-bottom: 26px;
    min-height: 155px;
    border-radius: 20px;
    background: #1760B8;
    color: white;
}

.banner-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 70px;
    height: 70px;
    border-radius: 18px;
    background: rgba(255,255,255,.16);
    font-size: 27px;
}

.banner-content {
    min-width: 0;
}

.banner-label {
    display: block;
    margin-bottom: 12px;
    color: #D9E9FF;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.6px;
}

.banner-content h2 {
    margin: 0 0 10px;
    color: white;
    font-size: 25px;
    font-weight: 650;
}

.banner-content p {
    margin: 0;
    color: #E6F0FF;
    font-size: 13px;
    line-height: 1.6;
}

/* SEARCH */

.search-container {
    display: flex;
    align-items: center;
    gap: 13px;
    height: 54px;
    padding: 0 18px;
    margin-bottom: 20px;
    border: 1px solid var(--border);
    border-radius: 13px;
    background: var(--surface);
    color: var(--muted);
}

.search-container input {
    width: 100%;
    border: none;
    outline: none;
    background: transparent;
    color: var(--text);
    font-family: inherit;
    font-size: 13px;
}

.search-container input::placeholder {
    color: var(--muted);
}

/* CATEGORY */

.category-filter {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 54px;
}

.category-filter button {
    min-height: 45px;
    padding: 0 19px;
    border: 1px solid var(--border);
    border-radius: 11px;
    background: var(--surface);
    color: var(--muted);
    font-family: inherit;
    font-size: 12px;
    cursor: pointer;
    transition: .2s ease;
}

.category-filter button:hover {
    border-color: var(--primary);
    color: var(--primary);
}

.category-filter button.active {
    border-color: var(--primary);
    background: var(--soft-blue);
    color: var(--primary);
    font-weight: 700;
}

/* SECTION HEADING */

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 23px;
}

.section-heading h2 {
    margin: 0 0 7px;
    font-size: 20px;
    font-weight: 650;
}

.section-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
}

.result-count {
    color: var(--muted);
    font-size: 12px;
}

/* GRID */

.candidate-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

/* CARD */

.candidate-card {
    min-width: 0;
    padding: 25px;
    border: 1px solid var(--border);
    border-radius: 18px;
    background: var(--surface);
    transition: .2s ease;
}

.candidate-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(20, 40, 80, .06);
}

.card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    min-height: 65px;
    margin-bottom: 27px;
}

.recommended-label {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--primary);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .8px;
}

.match-badge {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-width: 78px;
    min-height: 78px;
    border-radius: 13px;
    background: var(--soft-blue);
    color: var(--primary);
}

.match-badge strong {
    font-size: 23px;
    line-height: 1.3;
}

.match-badge span {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
}

/* IDENTITY */

.candidate-main {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 24px;
}

.candidate-avatar {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 77px;
    height: 77px;
    border-radius: 18px;
    color: white;
    font-size: 23px;
    font-weight: 800;
}

.candidate-identity {
    min-width: 0;
}

.candidate-identity h3 {
    margin: 0 0 6px;
    font-size: 17px;
    font-weight: 650;
}

.candidate-username {
    display: block;
    margin-bottom: 9px;
    color: var(--muted);
    font-size: 12px;
}

.candidate-role {
    color: var(--primary);
    font-size: 13px;
}

/* LOCATION */

.candidate-location {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    color: var(--muted);
    font-size: 12px;
}

/* SKILLS */

.candidate-skills {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
}

.candidate-skills span {
    padding: 9px 12px;
    border-radius: 8px;
    background: var(--soft-blue);
    color: var(--primary);
    font-size: 11px;
    font-weight: 550;
}

.candidate-description {
    margin: 19px 0 0;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
}

/* ACTIONS */

.candidate-actions {
    display: flex;
    gap: 10px;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid var(--border);
}

.candidate-actions button {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 42px;
    padding: 0 14px;
    border-radius: 9px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 650;
    cursor: pointer;
    transition: .2s ease;
}

.view-profile-button {
    flex: 1;
    border: 1px solid var(--border);
    background: transparent;
    color: var(--text);
}

.view-profile-button:hover {
    border-color: var(--primary);
    color: var(--primary);
}

.connect-button {
    border: 1px solid var(--primary);
    background: var(--primary);
    color: white;
}

.connect-button:hover {
    opacity: .9;
}

.connect-button.connected {
    border-color: transparent;
    background: var(--soft-blue);
    color: var(--primary);
}

/* EMPTY STATE */

.empty-state {
    padding: 65px 20px;
    text-align: center;
    color: var(--muted);
}

.empty-state > svg {
    width: 38px;
    height: 38px;
}

.empty-state h3 {
    margin: 15px 0 7px;
    color: var(--text);
}

.empty-state p {
    font-size: 13px;
}

.empty-state button {
    margin-top: 12px;
    padding: 10px 17px;
    border: none;
    border-radius: 9px;
    background: var(--primary);
    color: white;
    cursor: pointer;
}

/* PROFILE MODAL */

.profile-overlay {
    position: fixed;
    inset: 0;
    z-index: 1000;
    display: grid;
    place-items: center;
    padding: 20px;
    background: rgba(15, 25, 45, .55);
}

.profile-modal {
    position: relative;
    width: 100%;
    max-width: 440px;
    max-height: 90vh;
    overflow-y: auto;
    padding: 32px;
    border: 1px solid var(--border);
    border-radius: 20px;
    background: var(--surface);
    color: var(--text);
    text-align: center;
}

.close-modal {
    position: absolute;
    top: 16px;
    right: 16px;
    display: grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border: none;
    border-radius: 9px;
    background: var(--soft-blue);
    color: var(--primary);
    cursor: pointer;
}

.modal-avatar {
    display: grid;
    place-items: center;
    width: 82px;
    height: 82px;
    margin: 5px auto 16px;
    border-radius: 20px;
    color: white;
    font-size: 25px;
    font-weight: 800;
}

.profile-modal h2 {
    margin: 0 0 5px;
    font-size: 21px;
}

.modal-username {
    display: block;
    margin-bottom: 9px;
    color: var(--muted);
    font-size: 12px;
}

.modal-role {
    color: var(--primary);
    font-size: 13px;
}

.modal-match {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: fit-content;
    margin: 18px auto;
    padding: 9px 14px;
    border-radius: 9px;
    background: var(--soft-blue);
    color: var(--primary);
    font-size: 13px;
    font-weight: 700;
}

.modal-info {
    display: grid;
    gap: 12px;
    padding: 17px;
    border-radius: 12px;
    background: var(--soft-blue);
    text-align: left;
    color: var(--primary);
    font-size: 12px;
}

.modal-info div {
    display: flex;
    align-items: center;
    gap: 9px;
}

.modal-about {
    margin-top: 23px;
    text-align: left;
}

.modal-about h3 {
    margin: 0 0 10px;
    font-size: 14px;
}

.modal-about p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
}

.modal-connect {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    min-height: 45px;
    margin-top: 25px;
    border: none;
    border-radius: 10px;
    background: var(--primary);
    color: white;
    font-family: inherit;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
}

/* RESPONSIVE */

@media (max-width: 1050px) {
    .candidate-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .discovery-banner {
        align-items: flex-start;
        gap: 15px;
        padding: 23px 18px;
    }

    .banner-icon {
        width: 48px;
        height: 48px;
        font-size: 20px;
    }

    .banner-content h2 {
        font-size: 19px;
    }

    .banner-content p {
        font-size: 11px;
    }

    .category-filter {
        gap: 7px;
        margin-bottom: 35px;
    }

    .category-filter button {
        min-height: 39px;
        padding: 0 12px;
        font-size: 11px;
    }

    .candidate-grid {
        grid-template-columns: 1fr;
    }

    .candidate-card {
        padding: 20px;
    }

    .section-heading {
        align-items: flex-start;
        flex-direction: column;
    }
}

@media (max-width: 400px) {
    .candidate-actions {
        flex-direction: column;
    }

    .candidate-actions button {
        width: 100%;
    }
}
</style>
