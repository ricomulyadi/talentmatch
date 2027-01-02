

<script setup>
import {
    ref,
    computed,
    nextTick,
    watch,
    onMounted,
    onUnmounted
} from 'vue';

import {
    messagingStore,
    sendMessage,
    selectConversation,
    loadConversations,
    refreshConversation
} from '../stores/messagingStore';

const props = defineProps({
    darkMode: {
        type: Boolean,
        default: false
    }
});

const messageInput = ref('');
const searchQuery = ref('');
const messageArea = ref(null);
const showContacts = ref(true);
const sendingError = ref('');

const activeConversation = computed(() =>
    messagingStore.conversations.find(
        item => Number(item.id) ===
            Number(messagingStore.selectedConversationId)
    )
);

const filteredConversations = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return messagingStore.conversations.filter(item =>
        (item.name || '').toLowerCase().includes(query) ||
        (item.username || '').toLowerCase().includes(query)
    );
});

function initials(name) {
    return (name || 'U')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(item => item[0])
        .join('')
        .toUpperCase();
}

function formatTime(date) {
    if (!date) return '';

    return new Date(date).toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

async function scrollToBottom() {
    await nextTick();

    if (messageArea.value) {
        messageArea.value.scrollTop =
            messageArea.value.scrollHeight;
    }
}

async function openChat(id) {
    sendingError.value = '';

    try {
        await selectConversation(id);
        showContacts.value = false;
        await scrollToBottom();
    } catch (error) {
        sendingError.value = error.message;
        console.error(error);
    }
}

function backToContacts() {
    showContacts.value = true;
    messageInput.value = '';
    sendingError.value = '';
}

function closeChat() {
    messagingStore.floatingOpen = false;
    showContacts.value = true;
}

async function submitMessage() {
    const text = messageInput.value.trim();

    if (
        !text ||
        !activeConversation.value ||
        messagingStore.sending
    ) return;

    sendingError.value = '';

    try {
        await sendMessage(activeConversation.value.id, text);
        messageInput.value = '';
        await scrollToBottom();
    } catch (error) {
        sendingError.value = error.message;
        console.error(error);
    }
}

// ======================================
// REAL-TIME REVERB
// ======================================

const subscribedChannels = new Set();

function subscribeConversation(conversation) {
    const id = Number(conversation.id);
    const channelName = `conversation.${id}`;

    if (
        !window.Echo ||
        subscribedChannels.has(channelName)
    ) return;

    subscribedChannels.add(channelName);

    window.Echo.private(channelName)
        .listen('.message.sent', async (event) => {
            const message = event.message;

            // Jangan tampilkan pesan duplikat
            if (
                conversation.messages.some(
                    item => Number(item.id) === Number(message.id)
                )
            ) return;

            const isCurrentChat =
                Number(messagingStore.selectedConversationId) === id &&
                messagingStore.floatingOpen;

            if (isCurrentChat) {
                try {
                    await refreshConversation(id);
                    await scrollToBottom();
                } catch (error) {
                    console.error('Refresh message error:', error);
                }
            } else {
                conversation.messages.push({
                    id: message.id,
                    sender: 'them',
                    text: message.body,
                    time: formatTime(message.created_at),
                    read_at: message.read_at
                });

                conversation.unread =
                    (conversation.unread || 0) + 1;
            }

            conversation.lastPreview = message.body;
            conversation.updatedAt = message.created_at;

            messagingStore.conversations.sort(
                (a, b) =>
                    new Date(b.updatedAt || 0) -
                    new Date(a.updatedAt || 0)
            );
        });
}

function syncSubscriptions() {
    if (!window.Echo) {
        console.error('Laravel Echo belum tersedia.');
        return;
    }

    messagingStore.conversations.forEach(conversation => {
        subscribeConversation(conversation);
    });
}

watch(
    () => messagingStore.conversations.map(item => item.id).join(','),
    () => syncSubscriptions()
);

watch(
    [
        () => messagingStore.floatingOpen,
        () => messagingStore.selectedConversationId
    ],
    async ([isOpen, conversationId]) => {
        if (isOpen && conversationId) {
            showContacts.value = false;
            await scrollToBottom();
        } else if (isOpen && !conversationId) {
            showContacts.value = true;
        }
    },
    { immediate: true }
);

onMounted(async () => {
    try {
        if (messagingStore.currentUserId) {
            await loadConversations(
                messagingStore.currentUserId
            );
        }

        syncSubscriptions();
    } catch (error) {
        console.error('Messaging initialization error:', error);
    }
});

onUnmounted(() => {
    subscribedChannels.forEach(channelName => {
        window.Echo?.leave(channelName);
    });

    subscribedChannels.clear();
});
</script>

<template>
    <div
        class="floating-messaging"
        :class="{ 'dark-mode': props.darkMode }"
    >
        <button
            class="floating-message-button"
            @click="messagingStore.floatingOpen = !messagingStore.floatingOpen"
            aria-label="Toggle messages"
        >
            <AppIcon
                v-if="!messagingStore.floatingOpen"
                name="messages-square"
                :size="25"
            />
            <AppIcon v-else name="x" :size="23" />

            <i
                v-if="messagingStore.totalUnread > 0 && !messagingStore.floatingOpen"
            >
                {{ messagingStore.totalUnread }}
            </i>
        </button>

        <Transition name="chat-pop">
            <section
                v-if="messagingStore.floatingOpen"
                class="floating-chat-panel"
            >
                <header class="floating-chat-header">
                    <div class="header-brand">
                        <div class="brand-icon">T</div>

                        <div>
                            <strong>
                                {{ showContacts ? 'Messages' : activeConversation?.name }}
                            </strong>

                            <span v-if="showContacts">
                                Stay connected with your network
                            </span>

                            <span v-else class="online-status">
                                Messaging
                            </span>
                        </div>
                    </div>

                    <button
                        class="close-button"
                        @click="closeChat"
                        aria-label="Close chat"
                    >
                        ×
                    </button>
                </header>

                <!-- CONTACT LIST -->
                <template v-if="showContacts">
                    <div class="contact-view">
                        <div class="contact-intro">
                            <span class="eyebrow">YOUR NETWORK</span>
                            <h2>Start a conversation.</h2>
                            <p>
                                Connect with people and explore new opportunities.
                            </p>
                        </div>

                        <div class="contact-search">
                            <AppIcon name="search" :size="16" />

                            <input
                                v-model="searchQuery"
                                placeholder="Search people..."
                            >
                        </div>

                        <div class="contact-list-label">
                            ALL CONVERSATIONS
                            <span>{{ filteredConversations.length }}</span>
                        </div>

                        <div class="contact-list">
                            <button
                                v-for="person in filteredConversations"
                                :key="person.id"
                                class="contact-item"
                                @click="openChat(person.id)"
                            >
                                <div
                                    class="contact-avatar"
                                    :style="{ background: person.color }"
                                >
                                    {{ person.initials || initials(person.name) }}
                                    <i></i>
                                </div>

                                <div class="contact-info">
                                    <strong>{{ person.name }}</strong>
                                    <span>
                                        {{ person.lastPreview || 'Start a conversation' }}
                                    </span>
                                </div>

                                <div class="contact-meta">
                                    <small>
                                        {{ formatTime(person.updatedAt) }}
                                    </small>

                                    <i v-if="person.unread">
                                        {{ person.unread }}
                                    </i>
                                </div>

                                <span class="contact-arrow">›</span>
                            </button>

                            <div
                                v-if="filteredConversations.length === 0"
                                class="empty-contacts"
                            >
                                <AppIcon name="search" :size="16" />
                                <strong>No people found</strong>
                                <p>Try searching with another name.</p>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- CHAT VIEW -->
                <template v-else-if="activeConversation">
                    <p v-if="sendingError" class="chat-error">
                        {{ sendingError }}
                    </p>

                    <div class="active-chat-header">
                        <button
                            class="back-button"
                            @click="backToContacts"
                            aria-label="Back to contacts"
                        >
                            <AppIcon name="arrow-left" :size="17" />
                        </button>

                        <div
                            class="contact-avatar active-avatar"
                            :style="{ background: activeConversation.color }"
                        >
                            {{ activeConversation.initials }}
                            <i></i>
                        </div>

                        <div class="active-person-info">
                            <strong>{{ activeConversation.name }}</strong>
                            <span>{{ activeConversation.username }}</span>
                        </div>

                        <div class="connection-badge">
                            Messaging
                        </div>
                    </div>

                    <div
                        ref="messageArea"
                        class="floating-message-area"
                    >
                        <div class="conversation-divider">
                            <span>YOUR CONVERSATION</span>
                        </div>

                        <div
                            v-for="message in activeConversation.messages"
                            :key="message.id"
                            class="floating-message-row"
                            :class="message.sender"
                        >
                            <div
                                v-if="message.sender === 'them'"
                                class="message-avatar-small"
                                :style="{ background: activeConversation.color }"
                            >
                                {{ activeConversation.initials }}
                            </div>

                            <div class="message-content">
                                <div class="floating-message-bubble">
                                    <p>{{ message.text }}</p>
                                </div>

                                <span class="message-time">
                                    {{ message.time }}
                                    <span v-if="message.sender === 'me'">✓✓</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <form
                        class="floating-message-composer"
                        @submit.prevent="submitMessage"
                    >
                        <input
                            v-model="messageInput"
                            placeholder="Write your message..."
                            autocomplete="off"
                        >

                        <button
                            type="submit"
                            :disabled="!messageInput.trim() || messagingStore.sending"
                        >
                            <AppIcon name="send" :size="16" />
                        </button>
                    </form>
                </template>

                <div v-else class="empty-contacts">
                    <strong>Conversation unavailable</strong>
                    <button @click="backToContacts">
                        Back to contacts
                    </button>
                </div>

                <footer class="floating-chat-footer">
                    <span>
                        <AppIcon name="sparkles" :size="13" />
                        Talent Match Messaging
                    </span>

                    <span>
                        Connecting people, creating opportunities.
                    </span>
                </footer>
            </section>
        </Transition>
    </div>
</template>

    <style scoped>
    .floating-messaging {
        position: relative;
        z-index: 9999;
    }

    /* FLOATING BUTTON */
    .floating-message-button {
        position: fixed;
        right: 25px;
        bottom: 24px;
        z-index: 9998;

        display: grid;
        place-items: center;

        width: 58px;
        height: 58px;

        border: none;
        border-radius: 19px;
        background: linear-gradient(135deg, #3284E0, #1455A5);
        color: white;
        font-size: 25px;

        cursor: pointer;
        box-shadow: 0 8px 25px #1760B84A;
        transition: .25s;
    }

    .floating-message-button:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 30px #1760B866;
    }

    .floating-message-button i {
        position: absolute;
        top: -5px;
        right: -5px;

        display: grid;
        place-items: center;

        min-width: 21px;
        height: 21px;
        padding: 0 5px;

        border: 2px solid white;
        border-radius: 20px;
        background: #E84F61;
        color: white;
        font-size: 10px;
        font-style: normal;
        font-weight: 800;
    }

    /* FLOATING PANEL */
    .floating-chat-panel {
        position: fixed;
        right: 25px;
        bottom: 95px;
        z-index: 9999;

        display: flex;
        flex-direction: column;

        width: 650px;
        height: 650px;

        min-width: 340px;
        min-height: 420px;

        max-width: calc(100vw - 40px);
        max-height: calc(100dvh - 120px);

        box-sizing: border-box;
        resize: both;
        overflow: hidden;

        border: 1px solid #DFE8F3;
        border-radius: 19px;
        background: #FFFFFF;
        color: #172B4D;

        box-shadow: 0 20px 65px #172B4D30;
    }

    /* MAIN HEADER */
    .floating-chat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;

        min-height: 76px;
        padding: 14px 20px;

        background: linear-gradient(120deg, #1760B8, #287BD1);
        color: white;
    }

    .header-brand {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .brand-icon {
        display: grid;
        place-items: center;

        width: 42px;
        height: 42px;

        border-radius: 13px;
        background: #FFFFFF25;
        color: white;
        font-size: 21px;
        font-weight: 900;
    }

    .header-brand > div:last-child {
        display: grid;
        gap: 5px;
    }

    .header-brand strong {
        font-size: 15px;
        font-weight: 800;
    }

    .header-brand span {
        color: #D9E9FF;
        font-size: 10px;
    }

    .online-status {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .online-status i,
    .connection-badge i {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #36D99B;
    }

    .online-status i.offline,
    .connection-badge i.offline {
        background: #AAB4C2;
    }

    .close-button {
        display: grid;
        place-items: center;

        width: 36px;
        height: 36px;

        border: none;
        border-radius: 10px;
        background: #FFFFFF25;
        color: white;
        font-size: 24px;
        cursor: pointer;
        transition: .2s;
    }

    .close-button:hover {
        background: #FFFFFF40;
        transform: rotate(90deg);
    }

    /* CONTACT VIEW */
    .contact-view {
        display: flex;
        flex: 1;
        flex-direction: column;
        min-height: 0;
        padding: 23px 20px 10px;
    }

    .contact-intro {
        margin-bottom: 20px;
    }

    .eyebrow {
        color: #3984D8;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 1.3px;
    }

    .contact-intro h2 {
        margin: 8px 0 6px;
        color: #172B4D;
        font-size: 22px;
        font-weight: 800;
    }

    .contact-intro p {
        margin: 0;
        color: #8B99AC;
        font-size: 11px;
        line-height: 1.6;
    }

    /* SEARCH */
    .contact-search {
        display: flex;
        align-items: center;
        gap: 10px;

        height: 43px;
        flex-shrink: 0;
        padding: 0 13px;
        margin-bottom: 20px;

        border: 1px solid #E2EAF3;
        border-radius: 11px;
        background: #F7F9FC;
    }

    .contact-search span {
        color: #7E94AD;
        font-size: 21px;
    }

    .contact-search input {
        width: 100%;
        border: none;
        outline: none;
        background: transparent;
        color: #172B4D;
        font: inherit;
        font-size: 11px;
    }

    /* CONTACT LIST */
    .contact-list-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;

        color: #9AA7B8;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 1px;
    }

    .contact-list-label span {
        display: grid;
        place-items: center;
        min-width: 21px;
        height: 21px;
        border-radius: 7px;
        background: #EAF2FF;
        color: #1760B8;
        font-size: 10px;
    }

    .contact-list {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding-right: 3px;
    }

    .contact-item {
        display: flex;
        align-items: center;
        gap: 12px;

        width: 100%;
        padding: 13px 12px;
        margin-bottom: 7px;

        border: 1px solid #EDF1F6;
        border-radius: 13px;
        background: white;
        text-align: left;
        cursor: pointer;
        transition: .2s;
    }

    .contact-item:hover {
        border-color: #BDD7F5;
        background: #F3F8FF;
        transform: translateX(3px);
    }

    .contact-avatar {
        position: relative;
        display: grid;
        place-items: center;

        width: 45px;
        height: 45px;
        flex-shrink: 0;

        border-radius: 14px;
        color: white;
        font-size: 12px;
        font-weight: 800;
        box-shadow: 0 4px 12px #172B4D12;
    }

    .contact-avatar i {
        position: absolute;
        right: -2px;
        bottom: -2px;

        width: 12px;
        height: 12px;

        border: 2px solid white;
        border-radius: 50%;
        background: #27B47A;
    }

    .contact-avatar i.offline {
        background: #AAB4C2;
    }

    .contact-info {
        display: grid;
        flex: 1;
        min-width: 0;
        gap: 6px;
    }

    .contact-info strong {
        color: #253B59;
        font-size: 12px;
    }

    .contact-info > span {
        overflow: hidden;
        color: #8A98AA;
        font-size: 10px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .contact-meta {
        display: grid;
        justify-items: end;
        gap: 7px;
    }

    .contact-meta small {
        color: #A0ACBC;
        font-size: 9px;
    }

    .contact-meta i {
        display: grid;
        place-items: center;
        min-width: 18px;
        height: 18px;
        padding: 0 4px;
        border-radius: 20px;
        background: #1760B8;
        color: white;
        font-size: 9px;
        font-style: normal;
    }

    .contact-arrow {
        color: #9AAAC0;
        font-size: 22px;
    }

    .empty-contacts {
        display: grid;
        flex: 1;
        place-content: center;
        justify-items: center;
        gap: 10px;
        color: #8B99AC;
        text-align: center;
        font-size: 11px;
    }

    .empty-contacts > span {
        font-size: 28px;
        color: #1760B8;
    }

    .empty-contacts p {
        margin: 0;
    }

    .empty-contacts button {
        padding: 9px 15px;
        border: none;
        border-radius: 8px;
        background: #1760B8;
        color: white;
        cursor: pointer;
    }

    /* ACTIVE CHAT HEADER */
    .active-chat-header {
        display: flex;
        align-items: center;
        flex-shrink: 0;
        gap: 12px;

        min-height: 72px;
        padding: 12px 18px;

        border-bottom: 1px solid #E8EDF4;
        background: white;
    }

    .back-button {
        width: 34px;
        height: 34px;
        border: none;
        border-radius: 9px;
        background: #EEF5FF;
        color: #1760B8;
        font-size: 20px;
        cursor: pointer;
        transition: .2s;
    }

    .back-button:hover {
        background: #DDEBFC;
    }

    .active-avatar {
        width: 42px;
        height: 42px;
    }

    .active-person-info {
        display: grid;
        flex: 1;
        gap: 5px;
    }

    .active-person-info strong {
        color: #253B59;
        font-size: 12px;
    }

    .active-person-info span {
        color: #8A98AA;
        font-size: 9px;
    }

    .connection-badge {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 7px 10px;
        border-radius: 20px;
        background: #EFFAF5;
        color: #26986B;
        font-size: 9px;
        font-weight: 700;
    }

    /* MESSAGE AREA */
    .floating-message-area {
        display: flex;
        flex: 1;
        flex-direction: column;
        min-height: 0;
        gap: 17px;

        overflow-y: auto;
        padding: 22px 19px;

        background:
            radial-gradient(ellipse at top right, #EAF2FF80, transparent 50%),
            #F7F9FC;
    }

    .conversation-divider {
        display: flex;
        justify-content: center;
        margin-bottom: 7px;
    }

    .conversation-divider span {
        padding: 7px 12px;
        border: 1px solid #E8EDF4;
        border-radius: 20px;
        background: white;
        color: #99A6B7;
        font-size: 8px;
        font-weight: 800;
        letter-spacing: .7px;
    }

    .floating-message-row {
        display: flex;
        align-items: flex-end;
        gap: 9px;
    }

    .floating-message-row.me {
        justify-content: flex-end;
    }

    .message-avatar-small {
        display: grid;
        place-items: center;

        width: 28px;
        height: 28px;
        flex-shrink: 0;

        border-radius: 9px;
        color: white;
        font-size: 8px;
        font-weight: 800;
    }

    .message-content {
        display: flex;
        flex-direction: column;
        max-width: 80%;
        gap: 6px;
    }

    .floating-message-row.me .message-content {
        align-items: flex-end;
    }

    .floating-message-bubble {
        padding: 12px 15px;
        border: 1px solid #E4EAF2;
        border-radius: 13px 13px 13px 3px;
        background: white;
        box-shadow: 0 3px 10px #172B4D08;
    }

    .floating-message-row.me .floating-message-bubble {
        border: none;
        border-radius: 13px 13px 3px 13px;
        background: linear-gradient(135deg, #3A88E2, #1760B8);
        color: white;
    }

    .floating-message-bubble p {
        margin: 0;
        font-size: 11px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .message-time {
        color: #9AA7B8;
        font-size: 8px;
    }

    .message-time span {
        margin-left: 4px;
        color: #438DDA;
    }

    /* COMPOSER */
    .floating-message-composer {
        display: flex;
        flex-shrink: 0;
        gap: 9px;
        padding: 13px 15px;

        border-top: 1px solid #E8EDF4;
        background: white;
    }

    .floating-message-composer input {
        flex: 1;
        min-width: 0;
        height: 43px;
        padding: 0 13px;

        border: 1px solid #E2EAF3;
        border-radius: 10px;
        outline: none;

        background: #F7F9FC;
        color: #172B4D;
        font: inherit;
        font-size: 11px;
    }

    .floating-message-composer input:focus {
        border-color: #6DA4E4;
        box-shadow: 0 0 0 3px #1760B810;
    }

    .floating-message-composer button {
        display: grid;
        place-items: center;

        width: 45px;
        height: 43px;

        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, #3284E0, #1455A5);
        color: white;
        font-size: 18px;
        cursor: pointer;
        transition: .2s;
    }

    .floating-message-composer button:hover:not(:disabled) {
        transform: translateY(-2px);
    }

    .floating-message-composer button:disabled {
        opacity: .4;
        cursor: not-allowed;
    }

    .chat-error {
        flex-shrink: 0;
        margin: 8px 16px 0;
        padding: 9px 12px;
        border: 1px solid #F3C5C5;
        border-radius: 8px;
        background: #FFF1F1;
        color: #B42318;
        font-size: 11px;
    }

    /* FOOTER */
    .floating-chat-footer {
        display: flex;
        justify-content: space-between;
        flex-shrink: 0;
        gap: 10px;

        padding: 10px 16px;
        border-top: 1px solid #EEF1F5;
        background: white;
        color: #A0ACBC;
        font-size: 8px;
    }

    /* ANIMATION */
    .chat-pop-enter-active,
    .chat-pop-leave-active {
        transition: opacity .22s, transform .22s;
    }

    .chat-pop-enter-from,
    .chat-pop-leave-to {
        opacity: 0;
        transform: translateY(15px) scale(.97);
    }

    /* MOBILE */
    @media (max-width: 600px) {
        .floating-messaging {
            z-index: 9999;
        }

        .floating-chat-panel {
            position: fixed;
            right: 10px;
            bottom: 82px;
            left: 10px;

            width: auto;
            height: min(650px, calc(100dvh - 105px));

            min-width: 0;
            min-height: 350px;

            max-width: none;
            max-height: calc(100dvh - 95px);

            resize: none;
            border-radius: 16px;
        }

        .floating-message-button {
            right: 16px;
            bottom: 16px;
        }

        .contact-view {
            padding: 18px 14px 8px;
        }

        .contact-intro h2 {
            font-size: 19px;
        }

        .connection-badge {
            padding: 6px;
            font-size: 8px;
        }

        .floating-chat-footer span:last-child {
            display: none;
        }
    }

    /* =================================
    FLOATING CHAT THEME
    ================================= */

    .floating-messaging .floating-chat-panel,
    .floating-messaging .contact-view,
    .floating-messaging .contact-list,
    .floating-messaging .active-chat-header,
    .floating-messaging .floating-message-area,
    .floating-messaging .floating-message-composer,
    .floating-messaging .floating-chat-footer {
        transition:
            background 0.25s ease,
            background-color 0.25s ease,
            border-color 0.25s ease,
            color 0.25s ease;
    }

    /* DARK MODE */
    .floating-messaging.dark-mode .floating-chat-panel {
        background: #1B2738;
        color: #E7EDF7;
        border-color: #304057;
    }

    .floating-messaging.dark-mode .contact-view,
    .floating-messaging.dark-mode .contact-list,
    .floating-messaging.dark-mode .active-chat-header,
    .floating-messaging.dark-mode .floating-message-composer,
    .floating-messaging.dark-mode .floating-chat-footer {
        background: #1B2738;
    }

    .floating-messaging.dark-mode .contact-intro h2,
    .floating-messaging.dark-mode .contact-info strong,
    .floating-messaging.dark-mode .active-person-info strong {
        color: #E7EDF7;
    }

    .floating-messaging.dark-mode .contact-intro p,
    .floating-messaging.dark-mode .contact-info > span,
    .floating-messaging.dark-mode .active-person-info span,
    .floating-messaging.dark-mode .contact-meta small {
        color: #9AAAC0;
    }

    .floating-messaging.dark-mode .contact-search,
    .floating-messaging.dark-mode .floating-message-composer input {
        background: #101827;
        border-color: #304057;
        color: #E7EDF7;
    }

    .floating-messaging.dark-mode .contact-search input {
        color: #E7EDF7;
    }

    .floating-messaging.dark-mode .contact-item {
        background: #1B2738;
        border-color: #304057;
    }

    .floating-messaging.dark-mode .contact-item:hover {
        background: #263B57;
        border-color: #70A9EF;
    }

    .floating-messaging.dark-mode .contact-list-label {
        color: #9AAAC0;
    }

    .floating-messaging.dark-mode .contact-list-label span {
        background: #263B57;
        color: #70A9EF;
    }

    .floating-messaging.dark-mode .contact-avatar i {
        border-color: #1B2738;
    }

    .floating-messaging.dark-mode .active-chat-header {
        border-color: #304057;
    }

    .floating-messaging.dark-mode .back-button {
        background: #263B57;
        color: #70A9EF;
    }

    .floating-messaging.dark-mode .connection-badge {
        background: #173C32;
        color: #69D9A8;
    }

    .floating-messaging.dark-mode .floating-message-area {
        background: #101827;
    }

    .floating-messaging.dark-mode .conversation-divider span {
        background: #1B2738;
        border-color: #304057;
        color: #9AAAC0;
    }

    .floating-messaging.dark-mode .floating-message-row.them .floating-message-bubble {
        background: #1B2738;
        border-color: #304057;
        color: #E7EDF7;
    }

    .floating-messaging.dark-mode .floating-message-row.me .floating-message-bubble {
        background: linear-gradient(135deg, #3A88E2, #1760B8);
        color: #FFFFFF;
    }

    .floating-messaging.dark-mode .message-time {
        color: #9AAAC0;
    }

    .floating-messaging.dark-mode .floating-message-composer {
        border-color: #304057;
    }

    .floating-messaging.dark-mode .floating-message-composer input::placeholder,
    .floating-messaging.dark-mode .contact-search input::placeholder {
        color: #8798AE;
    }

    .floating-messaging.dark-mode .floating-chat-footer {
        border-color: #304057;
        color: #9AAAC0;
    }

    .floating-messaging.dark-mode .empty-contacts {
        color: #9AAAC0;
    }


    </style>
