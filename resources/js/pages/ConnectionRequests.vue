
<script setup>
import { ref, onMounted } from 'vue';

const requests = ref([]);
const loading = ref(true);
const errorMessage = ref('');
const processingId = ref(null);
const toast = ref('');

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content') || '';
}

async function loadRequests() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await fetch('/talent/connection-requests', {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Gagal memuat permintaan.');
        }

        requests.value = result.data || [];
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        loading.value = false;
    }
}

async function handleRequest(id, action) {
    if (processingId.value) return;

    processingId.value = id;

    try {
        const response = await fetch(
            `/talent/connection-requests/${id}/${action}`,
            {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Permintaan gagal diproses.');
        }

        requests.value = requests.value.filter(item => item.id !== id);
        toast.value = result.message;

    } catch (error) {
        toast.value = error.message;
    } finally {
        processingId.value = null;
    }
}

onMounted(loadRequests);
</script>

<template>
    <section class="connection-page">
        <header class="connection-header">
            <div>
                <span class="connection-eyebrow">YOUR NETWORK</span>
                <h1>Connection Requests</h1>
                <p>Kelola perusahaan yang ingin terhubung denganmu.</p>
            </div>

            <button class="refresh-button" @click="loadRequests">
                Refresh
            </button>
        </header>

        <div class="connection-summary">
            <div>
                <span>Pending requests</span>
                <strong>{{ requests.length }}</strong>
            </div>
            <span class="summary-icon">✦</span>
        </div>

        <div v-if="loading" class="connection-state">
            Memuat permintaan koneksi...
        </div>

        <div v-else-if="errorMessage" class="connection-state error">
            {{ errorMessage }}
            <button @click="loadRequests">Coba lagi</button>
        </div>

        <div v-else-if="requests.length === 0" class="connection-empty">
            <div class="empty-icon">✉</div>
            <h3>Belum ada permintaan koneksi</h3>
            <p>Permintaan dari perusahaan akan muncul di halaman ini.</p>
        </div>

        <div v-else class="request-list">
            <article
                v-for="item in requests"
                :key="item.id"
                class="request-card"
            >
                <div class="company-avatar">
                    <img
                        v-if="item.company_avatar"
                        :src="item.company_avatar"
                        :alt="item.company_name"
                    >
                    <span v-else>
                        {{ item.company_name?.charAt(0)?.toUpperCase() || 'C' }}
                    </span>
                </div>

                <div class="request-info">
                    <span class="request-label">CONNECTION REQUEST</span>
                    <h3>{{ item.company_name }}</h3>
                    <p>{{ item.company_email }}</p>
                    <small>
                        {{ new Date(item.created_at).toLocaleDateString('id-ID', {
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric'
                        }) }}
                    </small>
                </div>

                <div class="request-actions">
                    <button
                        class="accept-button"
                        :disabled="processingId === item.id"
                        @click="handleRequest(item.id, 'accept')"
                    >
                        {{ processingId === item.id ? 'Memproses...' : 'Accept' }}
                    </button>

                    <button
                        class="reject-button"
                        :disabled="processingId === item.id"
                        @click="handleRequest(item.id, 'reject')"
                    >
                        Reject
                    </button>
                </div>
            </article>
        </div>

        <div v-if="toast" class="connection-toast">
            {{ toast }}
            <button @click="toast = ''">×</button>
        </div>
    </section>
</template>

<style scoped>
.connection-page {
    color: var(--text-primary, #172b4d);
}

.connection-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
}

.connection-eyebrow {
    color: #1760b8;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.connection-header h1 {
    margin: 8px 0;
    font-size: clamp(24px, 3vw, 32px);
    font-weight: 750;
}

.connection-header p,
.request-info p {
    color: #8290a5;
    margin: 0;
}

.refresh-button {
    border: 1px solid #dce4ef;
    background: white;
    color: #1760b8;
    padding: 10px 16px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 650;
}

.connection-summary {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 22px;
    margin-bottom: 20px;
    border: 1px solid #e4eaf2;
    background: #f5f8fd;
    border-radius: 16px;
}

.connection-summary div {
    display: grid;
    gap: 6px;
}

.connection-summary span {
    color: #718096;
    font-size: 13px;
}

.connection-summary strong {
    font-size: 30px;
    color: #1760b8;
}

.summary-icon {
    font-size: 30px;
    color: #1760b8 !important;
}

.request-list {
    display: grid;
    gap: 14px;
}

.request-card {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 20px;
    border: 1px solid #e5eaf1;
    border-radius: 16px;
    background: white;
}

.company-avatar {
    width: 54px;
    height: 54px;
    flex: 0 0 54px;
    display: grid;
    place-items: center;
    overflow: hidden;
    border-radius: 15px;
    background: #eaf2ff;
    color: #1760b8;
    font-size: 22px;
    font-weight: 800;
}

.company-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.request-info {
    flex: 1;
    min-width: 0;
}

.request-label {
    color: #1760b8;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
}

.request-info h3 {
    margin: 5px 0;
    font-size: 16px;
}

.request-info p {
    font-size: 13px;
    overflow-wrap: anywhere;
}

.request-info small {
    display: block;
    margin-top: 8px;
    color: #9aa5b5;
}

.request-actions {
    display: flex;
    gap: 8px;
}

.request-actions button {
    padding: 10px 16px;
    border-radius: 9px;
    cursor: pointer;
    font-weight: 700;
}

.request-actions button:disabled {
    opacity: .6;
    cursor: wait;
}

.accept-button {
    border: 1px solid #1760b8;
    background: #1760b8;
    color: white;
}

.reject-button {
    border: 1px solid #e2e7ee;
    background: white;
    color: #64748b;
}

.connection-state,
.connection-empty {
    padding: 50px 20px;
    text-align: center;
    border: 1px dashed #dce4ef;
    border-radius: 16px;
    color: #8290a5;
}

.connection-empty h3 {
    color: #172b4d;
    margin-bottom: 8px;
}

.empty-icon {
    font-size: 35px;
    color: #1760b8;
    margin-bottom: 12px;
}

.connection-state.error {
    color: #c0392b;
}

.connection-state button {
    display: block;
    margin: 12px auto 0;
}

.connection-toast {
    position: fixed;
    right: 24px;
    bottom: 24px;
    z-index: 100;
    padding: 14px 18px;
    border-radius: 12px;
    background: #172b4d;
    color: white;
    box-shadow: 0 8px 30px #0002;
}

.connection-toast button {
    margin-left: 12px;
    border: 0;
    color: white;
    background: transparent;
    cursor: pointer;
}

@media (max-width: 650px) {
    .request-card {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .request-info {
        width: calc(100% - 75px);
        flex: initial;
    }

    .request-actions {
        width: 100%;
    }

    .request-actions button {
        flex: 1;
    }
}
</style>
