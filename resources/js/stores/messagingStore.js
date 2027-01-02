import { reactive } from 'vue';

const csrf = () =>
    document.querySelector('meta[name="csrf-token"]')?.content || '';

async function api(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.body
                ? { 'Content-Type': 'application/json' }
                : {}),
            ...(options.method && options.method !== 'GET'
                ? { 'X-CSRF-TOKEN': csrf() }
                : {}),
            ...options.headers,
        },
    });

    const result = await response.json().catch(() => ({}));

    if (!response.ok || result.success === false) {
        throw new Error(
            result.message || 'Messaging request failed.'
        );
    }

    return result;
}

const initials = (name) =>
    (name || 'U')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((x) => x[0])
        .join('')
        .toUpperCase();

const palette = [
    '#1760B8',
    '#8067D8',
    '#238C9B',
    '#D58A55',
    '#477BC0',
    '#B45F91',
];

function mapMessage(message, myId) {
    return {
        id: message.id,
        sender:
            Number(message.sender_id) === Number(myId)
                ? 'me'
                : 'them',
        text: message.body,
        time: new Date(message.created_at).toLocaleTimeString(
            'id-ID',
            {
                hour: '2-digit',
                minute: '2-digit',
            }
        ),
        read_at: message.read_at,
    };
}

export const messagingStore = reactive({
    floatingOpen: false,
    selectedConversationId: null,
    currentUserId: null,

    conversations: [],

    loading: false,
    sending: false,
    error: '',

    get totalUnread() {
        return this.conversations.reduce(
            (sum, item) => sum + (item.unread || 0),
            0
        );
    },
});

function sortConversations() {
    messagingStore.conversations.sort(
        (a, b) =>
            new Date(b.updatedAt || 0) -
            new Date(a.updatedAt || 0)
    );
}

// LOAD DAFTAR PERCAKAPAN
export async function loadConversations(currentUserId) {
    messagingStore.loading = true;
    messagingStore.error = '';

    if (currentUserId) {
        messagingStore.currentUserId = currentUserId;
    }

    try {
        const result = await api('/messages/conversations');

        const previous = messagingStore.conversations;

        messagingStore.conversations = result.data.map(
            (item, index) => {
                const old = previous.find(
                    (x) => Number(x.id) === Number(item.id)
                );

                const partner = item.partner;

                return {
                    id: item.id,
                    partnerId: partner.id,

                    name: partner.name,
                    username: partner.username
                        ? `@${partner.username}`
                        : '',

                    avatar: partner.avatar,
                    initials: initials(partner.name),
                    color: palette[index % palette.length],

                    online: false,

                    unread: item.unread_count || 0,

                    updatedAt:
                        item.last_message?.created_at ||
                        item.last_message_at,

                    messages: old?.messages || [],

                    lastPreview: item.last_message
                        ? item.last_message.body
                        : 'Start a conversation',
                };
            }
        );

        sortConversations();

    } catch (error) {
        messagingStore.error = error.message;
        throw error;

    } finally {
        messagingStore.loading = false;
    }
}

// REFRESH PESAN PADA PERCAKAPAN TERTENTU
export async function refreshConversation(id) {
    const conversation = messagingStore.conversations.find(
        (item) => Number(item.id) === Number(id)
    );

    if (!conversation) return;

    const result = await api(
        `/messages/conversations/${conversation.id}`
    );

    conversation.messages = result.data.map((message) =>
        mapMessage(message, messagingStore.currentUserId)
    );

    conversation.unread = 0;

    if (conversation.messages.length > 0) {
        conversation.lastPreview =
            conversation.messages[
                conversation.messages.length - 1
            ].text;
    }

    return conversation;
}

// PILIH PERCAKAPAN DAN AMBIL RIWAYAT PESAN DARI DATABASE
export async function selectConversation(id) {
    const conversation = messagingStore.conversations.find(
        (item) => Number(item.id) === Number(id)
    );

    if (!conversation) {
        throw new Error('Conversation not found.');
    }

    messagingStore.selectedConversationId = conversation.id;
    messagingStore.error = '';

    try {
        return await refreshConversation(conversation.id);
    } catch (error) {
        messagingStore.error = error.message;
        throw error;
    }
}
// KIRIM PESAN
export async function sendMessage(conversationId, text) {
    const body = String(text || '').trim();

    if (!body || messagingStore.sending) {
        return;
    }

    const conversation = messagingStore.conversations.find(
        (item) =>
            Number(item.id) === Number(conversationId)
    );

    if (!conversation) {
        throw new Error('Conversation not found.');
    }

    messagingStore.sending = true;
    messagingStore.error = '';

    try {
        const result = await api(
            `/messages/conversations/${conversationId}/send`,
            {
                method: 'POST',
                body: JSON.stringify({ body }),
            }
        );

        const message = mapMessage(
            result.data,
            messagingStore.currentUserId
        );

        conversation.messages.push(message);

        conversation.lastPreview = body;
        conversation.updatedAt = result.data.created_at;

        sortConversations();

        return message;

    } catch (error) {
        messagingStore.error = error.message;
        throw error;

    } finally {
        messagingStore.sending = false;
    }
}

// MULAI PERCAKAPAN BARU
export async function startConversation(partnerId) {
    const result = await api(
        `/messages/with/${partnerId}`,
        {
            method: 'POST',
            body: JSON.stringify({}),
        }
    );

    await loadConversations(
        messagingStore.currentUserId
    );

    return result.data.id;
}

// AMBIL PERCAKAPAN YANG SEDANG DIPILIH
export function getSelectedConversation() {
    return messagingStore.conversations.find(
        (item) =>
            Number(item.id) ===
            Number(messagingStore.selectedConversationId)
    );
}