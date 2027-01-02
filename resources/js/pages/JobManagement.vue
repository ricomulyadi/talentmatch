
<script setup>
import { ref, computed, onMounted } from 'vue';

const jobs = ref([]);
const skills = ref([]);
const newSkillName = ref('');
const customSkills = ref([]);
const loading = ref(true);
const saving = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const searchQuery = ref('');
const statusFilter = ref('all');
const showModal = ref(false);
const editingJobId = ref(null);

const emptyForm = () => ({
    title: '',
    description: '',
    requirements: '',
    location: '',
    job_type: 'full-time',
    work_mode: 'onsite',
    salary_min: '',
    salary_max: '',
    deadline: '',
    min_experience_years: 0,
    skills: []
});

const form = ref(emptyForm());

// Validasi langsung agar pengguna mengetahui kesalahan sebelum publish.
const formErrors = computed(() => {
    const errors = {};
    const minSalary = form.value.salary_min === '' ? null : Number(form.value.salary_min);
    const maxSalary = form.value.salary_max === '' ? null : Number(form.value.salary_max);
    const minExperience = Number(form.value.min_experience_years ?? 0);

    if (minSalary !== null && (!Number.isFinite(minSalary) || minSalary < 0)) {
        errors.salary_min = 'Minimum salary tidak boleh kurang dari 0.';
    }

    if (maxSalary !== null && (!Number.isFinite(maxSalary) || maxSalary < 0)) {
        errors.salary_max = 'Maximum salary tidak boleh kurang dari 0.';
    }

    if (minSalary !== null && maxSalary !== null &&
        Number.isFinite(minSalary) && Number.isFinite(maxSalary) &&
        maxSalary < minSalary) {
        errors.salary_max = 'Maximum salary harus lebih besar dari atau sama dengan Minimum Salary.';
    }

    if (!Number.isFinite(minExperience) || minExperience < 0 || minExperience > 50) {
        errors.min_experience_years = 'Pengalaman minimum harus antara 0 sampai 50 tahun.';
    }

    if (form.value.deadline) {
        const selectedDate = new Date(`${form.value.deadline}T00:00:00`);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        if (Number.isNaN(selectedDate.getTime()) || selectedDate < today) {
            errors.deadline = 'Application deadline tidak boleh sebelum hari ini.';
        }
    }

    return errors;
});

const hasFormErrors = computed(() => Object.keys(formErrors.value).length > 0);

const jobTypes = [
    { value: 'full-time', label: 'Full Time' },
    { value: 'part-time', label: 'Part Time' },
    { value: 'contract', label: 'Contract' },
    { value: 'internship', label: 'Internship' },
    { value: 'freelance', label: 'Freelance' }
];

const workModes = [
    { value: 'onsite', label: 'On-site' },
    { value: 'remote', label: 'Remote' },
    { value: 'hybrid', label: 'Hybrid' }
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
            ...options.headers
        }
    });

    const result = await response.json().catch(() => ({}));

    if (!response.ok) {
        const validationErrors = result.errors
            ? Object.values(result.errors).flat().join(' ')
            : '';

        throw new Error(validationErrors || result.message || 'Terjadi kesalahan pada server.');
    }

    return result;
}

function showSuccess(message) {
    successMessage.value = message;
    errorMessage.value = '';

    window.setTimeout(() => {
        successMessage.value = '';
    }, 3500);
}

async function loadJobs() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const result = await request('/recruiter/jobs');
        jobs.value = Array.isArray(result.data) ? result.data : [];
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        loading.value = false;
    }
}

async function loadSkills() {
    try {
        const result = await request('/recruiter/skills');
        skills.value = Array.isArray(result.data) ? result.data : [];
    } catch (error) {
        console.error('Gagal memuat daftar skill:', error);
    }
}

const filteredJobs = computed(() => {
    return jobs.value.filter(job => {
        const query = searchQuery.value.toLowerCase();

        const matchesSearch =
            !query ||
            job.title?.toLowerCase().includes(query) ||
            job.location?.toLowerCase().includes(query);

        const matchesStatus =
            statusFilter.value === 'all' ||
            job.status === statusFilter.value;

        return matchesSearch && matchesStatus;
    });
});

const openJobsCount = computed(() =>
    jobs.value.filter(job => job.status === 'open').length
);

const closedJobsCount = computed(() =>
    jobs.value.filter(job => job.status === 'closed').length
);

const totalApplicants = computed(() =>
    jobs.value.reduce((total, job) => {
        return total + Number(job.applications_count ?? job.applications?.length ?? 0);
    }, 0)
);

function openCreateModal() {
    editingJobId.value = null;
    form.value = emptyForm();
    newSkillName.value = '';
    customSkills.value = [];
    errorMessage.value = '';
    showModal.value = true;
}

function openEditModal(job) {
    editingJobId.value = job.id;

    form.value = {
        title: job.title || '',
        description: job.description || '',
        requirements: job.requirements || '',
        location: job.location || '',
        job_type: job.job_type || 'full-time',
        work_mode: job.work_mode || 'onsite',
        salary_min: job.salary_min ?? '',
        salary_max: job.salary_max ?? '',
        deadline: job.deadline ? String(job.deadline).slice(0, 10) : '',
        min_experience_years: job.min_experience_years ?? 0,
        skills: Array.isArray(job.skills)
            ? job.skills.map(skill => Number(skill.id))
            : []
    };
    newSkillName.value = '';
    customSkills.value = Array.isArray(job.custom_skills) ? [...job.custom_skills] : [];

    errorMessage.value = '';
    showModal.value = true;
}

function closeModal() {
    if (saving.value) return;
    showModal.value = false;
}

function toggleSkill(skillId) {
    const id = Number(skillId);
    const selected = form.value.skills;

    form.value.skills = selected.includes(id)
        ? selected.filter(item => item !== id)
        : [...selected, id];
}

function addCustomSkill() {
    const name = newSkillName.value.trim();
    if (!name) return;

    const alreadyOfficial = skills.value.some(
        skill => skill.name.toLowerCase() === name.toLowerCase()
    );
    if (alreadyOfficial) {
        errorMessage.value = 'Skill ini sudah tersedia di daftar resmi. Silakan pilih dari daftar.';
        return;
    }

    const alreadyAdded = customSkills.value.some(
        skill => skill.toLowerCase() === name.toLowerCase()
    );
    if (!alreadyAdded) {
        customSkills.value = [...customSkills.value, name];
    }

    newSkillName.value = '';
    errorMessage.value = '';
}

function removeCustomSkill(name) {
    customSkills.value = customSkills.value.filter(
        skill => skill.toLowerCase() !== name.toLowerCase()
    );
}

async function saveJob() {
    errorMessage.value = '';

    if (hasFormErrors.value) {
        errorMessage.value = 'Periksa kembali data yang ditandai. Lowongan belum bisa dipublikasikan.';
        return;
    }

    saving.value = true;

    try {
        const payload = {
            ...form.value,
            salary_min: form.value.salary_min === '' ? null : Number(form.value.salary_min),
            salary_max: form.value.salary_max === '' ? null : Number(form.value.salary_max),
            min_experience_years: Number(form.value.min_experience_years || 0),
            skills: form.value.skills.map(Number),
            custom_skills: customSkills.value
        };

        const isEditing = Boolean(editingJobId.value);
        const url = isEditing
            ? `/recruiter/jobs/${editingJobId.value}`
            : '/recruiter/jobs';

        const result = await request(url, {
            method: isEditing ? 'PUT' : 'POST',
            body: JSON.stringify(payload)
        });

        showModal.value = false;
        await loadJobs();
        showSuccess(result.message || (isEditing
            ? 'Lowongan berhasil diperbarui.'
            : 'Lowongan berhasil dibuat.'));
    } catch (error) {
        errorMessage.value = error.message || 'Lowongan gagal disimpan. Periksa kembali data yang dimasukkan.';
    } finally {
        saving.value = false;
    }
}

async function changeStatus(job) {
    const newStatus = job.status === 'open' ? 'closed' : 'open';

    try {
        const result = await request(`/recruiter/jobs/${job.id}/status`, {
            method: 'PATCH',
            body: JSON.stringify({ status: newStatus })
        });

        job.status = result.data?.status || newStatus;
        showSuccess(result.message || 'Status lowongan berhasil diperbarui.');
    } catch (error) {
        errorMessage.value = error.message;
    }
}

async function deleteJob(job) {
    const confirmed = window.confirm(
        `Apakah kamu yakin ingin menghapus lowongan "${job.title}"?`
    );

    if (!confirmed) return;

    try {
        const result = await request(`/recruiter/jobs/${job.id}`, {
            method: 'DELETE'
        });

        jobs.value = jobs.value.filter(item => item.id !== job.id);
        showSuccess(result.message || 'Lowongan berhasil dihapus.');
    } catch (error) {
        errorMessage.value = error.message;
    }
}

function formatSalary(value) {
    if (value === null || value === undefined || value === '') return null;

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(value);
}

function salaryLabel(job) {
    if (!job.salary_min && !job.salary_max) return 'Salary not specified';

    if (job.salary_min && job.salary_max) {
        return `${formatSalary(job.salary_min)} - ${formatSalary(job.salary_max)}`;
    }

    return job.salary_min
        ? `From ${formatSalary(job.salary_min)}`
        : `Up to ${formatSalary(job.salary_max)}`;
}

function labelFor(items, value) {
    return items.find(item => item.value === value)?.label || value || '-';
}

function applicantCount(job) {
    return Number(job.applications_count ?? job.applications?.length ?? 0);
}

onMounted(() => {
    loadJobs();
    loadSkills();
});
</script>

<template>
    <div class="job-management">
        <div class="page-heading">
            <div>
                <span class="eyebrow">COMPANY WORKSPACE</span>
                <h1>Job Management</h1>
                <p>Manage your job postings and find the right talent for your company.</p>
            </div>

            <button class="primary-button" @click="openCreateModal">
                <span>＋</span> Create Job
            </button>
        </div>

        <div v-if="successMessage" class="alert success-alert">
            {{ successMessage }}
        </div>

        <div v-if="errorMessage && !showModal" class="alert error-alert">
            {{ errorMessage }}
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">▤</div>
                <div>
                    <span>Total Jobs</span>
                    <strong>{{ jobs.length }}</strong>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">✓</div>
                <div>
                    <span>Active Jobs</span>
                    <strong>{{ openJobsCount }}</strong>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">◷</div>
                <div>
                    <span>Closed Jobs</span>
                    <strong>{{ closedJobsCount }}</strong>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">♙</div>
                <div>
                    <span>Total Applicants</span>
                    <strong>{{ totalApplicants }}</strong>
                </div>
            </div>
        </div>

        <section class="jobs-section">
            <div class="section-heading">
                <div>
                    <h2>Your Job Postings</h2>
                    <p>Manage and monitor all your published opportunities.</p>
                </div>
            </div>

            <div class="toolbar">
                <div class="search-box">
                    <span>⌕</span>
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Search job title or location..."
                    />
                </div>

                <select v-model="statusFilter">
                    <option value="all">All Status</option>
                    <option value="open">Open</option>
                    <option value="closed">Closed</option>
                </select>
            </div>

            <div v-if="loading" class="state-box">
                <div class="loader"></div>
                <p>Loading job postings...</p>
            </div>

            <div v-else-if="filteredJobs.length" class="jobs-list">
                <article
                    v-for="job in filteredJobs"
                    :key="job.id"
                    class="job-card"
                >
                    <div class="job-main">
                        <div class="job-icon">
                            <span>▤</span>
                        </div>

                        <div class="job-info">
                            <div class="job-title-row">
                                <h3>{{ job.title }}</h3>
                                <span
                                    class="status-pill"
                                    :class="job.status === 'open' ? 'is-open' : 'is-closed'"
                                >
                                    {{ job.status === 'open' ? 'Open' : 'Closed' }}
                                </span>
                            </div>

                            <div class="job-meta">
                                <span>⌖ {{ job.location || 'Location not specified' }}</span>
                                <span>◷ {{ labelFor(jobTypes, job.job_type) }}</span>
                                <span>▣ {{ labelFor(workModes, job.work_mode) }}</span>
                            </div>

                            <p class="salary">{{ salaryLabel(job) }}</p>

                            <div class="job-bottom">
                                <span>♙ {{ applicantCount(job) }} applicants</span>
                                <span v-if="job.deadline">
                                    Deadline: {{ String(job.deadline).slice(0, 10) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="job-actions">
                        <button class="action-button" @click="openEditModal(job)">
                            Edit
                        </button>

                        <button
                            class="action-button"
                            @click="changeStatus(job)"
                        >
                            {{ job.status === 'open' ? 'Close Job' : 'Reopen' }}
                        </button>

                        <button
                            class="action-button danger"
                            @click="deleteJob(job)"
                        >
                            Delete
                        </button>
                    </div>
                </article>
            </div>

            <div v-else class="empty-state">
                <div class="empty-icon">▤</div>
                <h3>{{ jobs.length ? 'No jobs found' : 'No job postings yet' }}</h3>
                <p>
                    {{
                        jobs.length
                            ? 'Try changing your search or status filter.'
                            : 'Create your first job posting and start finding the right talent.'
                    }}
                </p>
                <button
                    v-if="!jobs.length"
                    class="primary-button"
                    @click="openCreateModal"
                >
                    Create Your First Job
                </button>
            </div>
        </section>

        <!-- CREATE / EDIT MODAL -->
        <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
            <div class="job-modal">
                <div class="modal-header">
                    <div>
                        <span class="eyebrow">JOB POSTING</span>
                        <h2>{{ editingJobId ? 'Edit Job' : 'Create New Job' }}</h2>
                        <p>Fill in the details about this opportunity.</p>
                    </div>

                    <button class="close-button" @click="closeModal">×</button>
                </div>

                <form class="job-form" @submit.prevent="saveJob">
                    <div v-if="errorMessage" class="alert error-alert">
                        {{ errorMessage }}
                    </div>

                    <div class="form-group">
                        <label>Job Title <span>*</span></label>
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="e.g. UI/UX Designer"
                            required
                            maxlength="255"
                        />
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Job Type <span>*</span></label>
                            <select v-model="form.job_type" required>
                                <option
                                    v-for="type in jobTypes"
                                    :key="type.value"
                                    :value="type.value"
                                >
                                    {{ type.label }}
                                </option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Work Mode <span>*</span></label>
                            <select v-model="form.work_mode" required>
                                <option
                                    v-for="mode in workModes"
                                    :key="mode.value"
                                    :value="mode.value"
                                >
                                    {{ mode.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Location <span>*</span></label>
                        <input
                            v-model="form.location"
                            type="text"
                            placeholder="e.g. Palembang, Indonesia"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label>Job Description <span>*</span></label>
                        <textarea
                            v-model="form.description"
                            rows="5"
                            placeholder="Describe the role, responsibilities, and expectations..."
                            required
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <label>Requirements</label>
                        <textarea
                            v-model="form.requirements"
                            rows="4"
                            placeholder="List the qualifications and requirements..."
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <label>Required Skills</label>

                        <div class="add-skill-row">
                            <input
                                v-model.trim="newSkillName"
                                type="text"
                                maxlength="100"
                                placeholder="Tulis skill custom, contoh: Figma Advanced, SEO..."
                                @keydown.enter.prevent="addCustomSkill"
                            />
                            <button
                                type="button"
                                class="add-skill-button"
                                :disabled="!newSkillName.trim()"
                                @click="addCustomSkill"
                            >
                                + Add Custom Skill
                            </button>
                        </div>
                        <p class="field-hint">
                            Tidak menemukan keahlian yang sesuai? Tambahkan skill secara manual untuk posisi ini.
                        </p>

                        <div v-if="customSkills.length" class="custom-skills-list">
                            <span v-for="skill in customSkills" :key="skill" class="custom-skill-chip">
                                {{ skill }}
                                <button type="button" :aria-label="`Hapus ${skill}`" @click="removeCustomSkill(skill)">×</button>
                            </span>
                        </div>

                        <div v-if="skills.length" class="skills-picker">
                            <label
                                v-for="skill in skills"
                                :key="skill.id"
                                class="skill-option"
                                :class="{ selected: form.skills.includes(Number(skill.id)) }"
                            >
                                <input
                                    type="checkbox"
                                    :checked="form.skills.includes(Number(skill.id))"
                                    @change="toggleSkill(skill.id)"
                                />
                                {{ skill.name }}
                            </label>
                        </div>
                        <p v-else class="field-hint">
                            Belum ada skill resmi. Kamu tetap bisa menambahkan custom skill.
                        </p>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Minimum Salary (IDR)</label>
                            <input
                                v-model="form.salary_min"
                                type="number"
                                min="0"
                                placeholder="e.g. 4000000"
                                :class="{ 'input-invalid': formErrors.salary_min }"
                                :aria-invalid="Boolean(formErrors.salary_min)"
                            />
                            <small v-if="formErrors.salary_min" class="field-error">
                                {{ formErrors.salary_min }}
                            </small>
                        </div>

                        <div class="form-group">
                            <label>Maximum Salary (IDR)</label>
                            <input
                                v-model="form.salary_max"
                                type="number"
                                min="0"
                                placeholder="e.g. 6000000"
                                :class="{ 'input-invalid': formErrors.salary_max }"
                                :aria-invalid="Boolean(formErrors.salary_max)"
                            />
                            <small v-if="formErrors.salary_max" class="field-error">
                                {{ formErrors.salary_max }}
                            </small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Minimum Experience (Years)</label>
                            <input
                                v-model="form.min_experience_years"
                                type="number"
                                min="0"
                                max="50"
                                :class="{ 'input-invalid': formErrors.min_experience_years }"
                                :aria-invalid="Boolean(formErrors.min_experience_years)"
                            />
                            <small v-if="formErrors.min_experience_years" class="field-error">
                                {{ formErrors.min_experience_years }}
                            </small>
                        </div>

                        <div class="form-group">
                            <label>Application Deadline</label>
                            <input
                                v-model="form.deadline"
                                type="date"
                                :class="{ 'input-invalid': formErrors.deadline }"
                                :aria-invalid="Boolean(formErrors.deadline)"
                            />
                            <small v-if="formErrors.deadline" class="field-error">
                                {{ formErrors.deadline }}
                            </small>
                        </div>
                    </div>

                    <div class="modal-actions">
                        <button
                            type="button"
                            class="secondary-button"
                            :disabled="saving"
                            @click="closeModal"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            class="primary-button"
                            :disabled="saving || hasFormErrors"
                            :title="hasFormErrors ? 'Perbaiki kesalahan pada form terlebih dahulu.' : ''"
                        >
                            {{ saving ? 'Saving...' : editingJobId ? 'Save Changes' : 'Publish Job' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<style scoped>
.job-management {
    --jm-primary: #1760B8;
    --jm-text: #172B4D;
    --jm-muted: #8793A5;
    --jm-border: #E9EDF3;
    --jm-surface: #FFFFFF;
    color: var(--jm-text);
    width: 100%;
}

.page-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
}

.eyebrow {
    color: var(--jm-primary);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.page-heading h1 {
    margin: 8px 0;
    font-size: 27px;
    font-weight: 750;
}

.page-heading p,
.section-heading p {
    margin: 0;
    color: var(--jm-muted);
    font-size: 13px;
    line-height: 1.6;
}

.primary-button {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    padding: 12px 17px;
    border: 0;
    border-radius: 9px;
    background: var(--jm-primary);
    color: white;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.primary-button:hover {
    background: #104E99;
    transform: translateY(-1px);
}

.primary-button:disabled {
    opacity: .6;
    cursor: not-allowed;
    transform: none;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 35px;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 20px;
    border: 1px solid var(--jm-border);
    border-radius: 13px;
    background: var(--jm-surface);
}

.stat-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 11px;
    font-size: 19px;
    font-weight: 700;
}

.stat-icon.blue { background: #EAF2FF; color: #1760B8; }
.stat-icon.green { background: #E7F8EF; color: #25A56A; }
.stat-icon.orange { background: #FFF1E4; color: #D58A36; }
.stat-icon.purple { background: #F0EBFF; color: #8057CF; }

.stat-card div:last-child {
    display: grid;
    gap: 5px;
}

.stat-card span {
    color: var(--jm-muted);
    font-size: 11px;
}

.stat-card strong {
    font-size: 24px;
}

.jobs-section {
    margin-top: 15px;
}

.section-heading {
    margin-bottom: 18px;
}

.section-heading h2 {
    margin: 0 0 7px;
    font-size: 18px;
}

.toolbar {
    display: flex;
    gap: 12px;
    margin-bottom: 18px;
}

.search-box {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    min-width: 0;
    padding: 0 14px;
    border: 1px solid var(--jm-border);
    border-radius: 9px;
    background: var(--jm-surface);
    color: var(--jm-muted);
}

.search-box input {
    width: 100%;
    padding: 12px 0;
    border: 0;
    outline: 0;
    background: transparent;
    color: var(--jm-text);
    font-size: 12px;
}

.toolbar select,
.job-form input,
.job-form select,
.job-form textarea {
    box-sizing: border-box;
    min-width: 0;
    padding: 12px;
    border: 1px solid var(--jm-border);
    border-radius: 8px;
    outline: none;
    background: var(--jm-surface);
    color: var(--jm-text);
    font: inherit;
    font-size: 12px;
}

.toolbar select:focus,
.job-form input:focus,
.job-form select:focus,
.job-form textarea:focus {
    border-color: var(--jm-primary);
}

.jobs-list {
    display: grid;
    gap: 13px;
}

.job-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 20px;
    border: 1px solid var(--jm-border);
    border-radius: 13px;
    background: var(--jm-surface);
    transition: .2s;
}

.job-card:hover {
    border-color: #C9DDF8;
    box-shadow: 0 5px 18px #172B4D0A;
}

.job-main {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    min-width: 0;
}

.job-icon {
    display: grid;
    place-items: center;
    width: 45px;
    height: 45px;
    flex-shrink: 0;
    border-radius: 11px;
    background: #EAF2FF;
    color: var(--jm-primary);
    font-size: 21px;
}

.job-info {
    min-width: 0;
}

.job-title-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.job-title-row h3 {
    margin: 0;
    font-size: 15px;
}

.status-pill {
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

.status-pill.is-open {
    color: #168451;
    background: #E7F8EF;
}

.status-pill.is-closed {
    color: #A36A27;
    background: #FFF1E4;
}

.job-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 13px;
    margin-top: 10px;
    color: var(--jm-muted);
    font-size: 11px;
}

.salary {
    margin: 11px 0;
    color: var(--jm-primary);
    font-size: 12px;
    font-weight: 700;
}

.job-bottom {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    color: var(--jm-muted);
    font-size: 10px;
}

.job-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 7px;
    flex-shrink: 0;
}

.action-button,
.secondary-button {
    padding: 9px 12px;
    border: 1px solid var(--jm-border);
    border-radius: 8px;
    background: var(--jm-surface);
    color: var(--jm-text);
    font-size: 11px;
    font-weight: 650;
    cursor: pointer;
}

.action-button:hover,
.secondary-button:hover {
    border-color: var(--jm-primary);
    color: var(--jm-primary);
}

.action-button.danger {
    color: #D64E5D;
}

.action-button.danger:hover {
    border-color: #D64E5D;
    background: #FFF5F5;
}

.state-box,
.empty-state {
    display: grid;
    justify-items: center;
    padding: 55px 20px;
    border: 1px dashed var(--jm-border);
    border-radius: 13px;
    background: var(--jm-surface);
    text-align: center;
}

.state-box p,
.empty-state p {
    color: var(--jm-muted);
    font-size: 12px;
    line-height: 1.7;
}

.loader {
    width: 28px;
    height: 28px;
    border: 3px solid #DCE8F7;
    border-top-color: var(--jm-primary);
    border-radius: 50%;
    animation: spin .8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.empty-icon {
    display: grid;
    place-items: center;
    width: 52px;
    height: 52px;
    border-radius: 14px;
    background: #EAF2FF;
    color: var(--jm-primary);
    font-size: 25px;
}

.empty-state h3 {
    margin: 15px 0 0;
    font-size: 16px;
}

.empty-state p {
    max-width: 390px;
    margin: 8px 0 18px;
}

.alert {
    padding: 12px 15px;
    margin-bottom: 16px;
    border-radius: 9px;
    font-size: 12px;
    line-height: 1.5;
}

.success-alert {
    color: #167347;
    background: #E7F8EF;
}

.error-alert {
    color: #B83242;
    background: #FFF0F1;
}

.modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 100;
    display: grid;
    place-items: center;
    padding: 20px;
    background: #10182799;
    overflow-y: auto;
}

.job-modal {
    width: 100%;
    max-width: 680px;
    max-height: 92vh;
    overflow-y: auto;
    padding: 27px;
    border-radius: 16px;
    background: var(--jm-surface);
    color: var(--jm-text);
    box-shadow: 0 20px 70px #0003;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 25px;
}

.modal-header h2 {
    margin: 7px 0;
    font-size: 22px;
}

.modal-header p {
    margin: 0;
    color: var(--jm-muted);
    font-size: 12px;
}

.close-button {
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 8px;
    background: #F0F3F8;
    color: #526078;
    font-size: 23px;
    cursor: pointer;
}

.job-form {
    display: grid;
    gap: 17px;
}

.form-group {
    display: grid;
    align-content: start;
    align-self: start;
    gap: 8px;
    min-width: 0;
}

.form-group > label {
    font-size: 12px;
    font-weight: 700;
}

.form-group > label span {
    color: #E45463;
}

.job-form input,
.job-form select {
    min-height: 46px;
}

.job-form textarea {
    resize: vertical;
    line-height: 1.6;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: start;
    gap: 14px;
}

.add-skill-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 9px;
    align-items: stretch;
}

.add-skill-button {
    padding: 0 14px;
    border: 1px solid var(--jm-primary);
    border-radius: 8px;
    background: #EAF2FF;
    color: var(--jm-primary);
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.add-skill-button:disabled {
    opacity: .55;
    cursor: not-allowed;
}

.custom-skills-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.custom-skill-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 10px;
    border: 1px solid #A9C9F2;
    border-radius: 20px;
    background: #EAF2FF;
    color: var(--jm-primary);
    font-size: 11px;
    font-weight: 650;
}

.custom-skill-chip button {
    border: 0;
    padding: 0;
    background: transparent;
    color: inherit;
    font-size: 16px;
    line-height: 1;
    cursor: pointer;
}

.skills-picker {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding: 12px;
    border: 1px solid var(--jm-border);
    border-radius: 9px;
}

.skill-option {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 10px;
    border: 1px solid var(--jm-border);
    border-radius: 20px;
    color: var(--jm-muted);
    font-size: 11px;
    cursor: pointer;
}

.skill-option.selected {
    border-color: #A9C9F2;
    background: #EAF2FF;
    color: var(--jm-primary);
}

.skill-option input {
    width: 13px;
    height: 13px;
    margin: 0;
    accent-color: var(--jm-primary);
}

.field-hint {
    margin: 0;
    color: var(--jm-muted);
    font-size: 11px;
}

.job-form input.input-invalid,
.job-form input.input-invalid:focus {
    border-color: #D64E5D;
    box-shadow: 0 0 0 3px #D64E5D14;
}

.field-error {
    display: block;
    margin-top: -2px;
    color: #B83242;
    font-size: 11px;
    line-height: 1.5;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding-top: 8px;
    border-top: 1px solid var(--jm-border);
}

@media (max-width: 1000px) {
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .job-card {
        align-items: flex-start;
        flex-direction: column;
    }

    .job-actions {
        justify-content: flex-start;
        padding-left: 60px;
    }
}

@media (max-width: 600px) {
    .page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .page-heading h1 {
        font-size: 23px;
    }

    .stats-grid {
        gap: 9px;
    }

    .stat-card {
        padding: 13px;
        gap: 9px;
    }

    .stat-icon {
        width: 34px;
        height: 34px;
        font-size: 15px;
    }

    .stat-card strong {
        font-size: 20px;
    }

    .stat-card span {
        font-size: 10px;
    }

    .toolbar {
        flex-direction: column;
    }

    .toolbar select {
        width: 100%;
    }

    .job-card {
        padding: 15px;
    }

    .job-main {
        gap: 10px;
    }

    .job-actions {
        padding-left: 0;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .job-modal {
        padding: 20px;
    }
}
</style>
