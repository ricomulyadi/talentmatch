<script setup>

import { ref, computed, nextTick, watch } from 'vue';
import {
    messagingStore,
    sendMessage,
    selectConversation
} from '../stores/messagingStore';

const searchQuery = ref('');
const messageInput = ref('');
const messageArea = ref(null);
const activeFilter = ref('all');
const mobileChatOpen = ref(false);
const sendingError = ref('');

const unreadTotal = computed(() => messagingStore.totalUnread);

const filteredConversations = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return messagingStore.conversations.filter(person => {
        const matchesSearch = !query ||
            person.name.toLowerCase().includes(query) ||
            (person.username || '').toLowerCase().includes(query) ||
            person.messages.some(message =>
                message.text.toLowerCase().includes(query)
            );

        const matchesFilter =
            activeFilter.value === 'all' || person.unread > 0;

        return matchesSearch && matchesFilter;
    });
});

const activeConversation = computed(() =>
    messagingStore.conversations.find(
        person => person.id === messagingStore.selectedConversationId
    )
);

async function openConversation(id) {
    sendingError.value = '';

    try {
        await selectConversation(id);
        mobileChatOpen.value = true;
        await scrollToBottom();
    } catch (error) {
        sendingError.value = error.message || 'Gagal membuka percakapan.';
        console.error('Failed to open conversation:', error);
    }
}

function backToInbox() {
    mobileChatOpen.value = false;
}

async function submitMessage() {
    const text = messageInput.value.trim();

    if (!text || !activeConversation.value || messagingStore.sending) return;

    sendingError.value = '';

    try {
        await sendMessage(activeConversation.value.id, text);
        messageInput.value = '';
        await scrollToBottom();
    } catch (error) {
        sendingError.value = error.message || 'Gagal mengirim pesan.';
        console.error('Failed to send message:', error);
    }
}

async function scrollToBottom() {
    await nextTick();

    if (messageArea.value) {
        messageArea.value.scrollTop = messageArea.value.scrollHeight;
    }
}

function getLastMessage(person) {
    return person.messages[person.messages.length - 1];
}

function getPreview(person) {
    const lastMessage = getLastMessage(person);

    if (!lastMessage) {
        return person.lastPreview || 'Start a conversation';
    }

    return lastMessage.sender === 'me'
        ? `You: ${lastMessage.text}`
        : lastMessage.text;
}

watch(
    () => [
        activeConversation.value?.id,
        activeConversation.value?.messages.length
    ],
    () => scrollToBottom()
);
</script>

<template>
    <div class="messages-page">
        <!-- PAGE HEADING -->
        <header class="messages-heading">
            <div>
                <span class="messages-eyebrow">STAY CONNECTED</span>
                <h1>Messages</h1>
                <p>Keep your conversations moving and build meaningful connections.</p>
            </div>

            <div class="messages-heading-summary">
                <div class="messages-summary-icon">
                    <AppIcon name="messages-square" :size="21" />
                </div>
                <div class="messages-summary-copy">
                    <strong>{{ messagingStore.conversations.length }} conversations</strong>
                    <span>{{ unreadTotal }} unread messages</span>
                </div>
            </div>
        </header>

        <!-- MESSAGING WORKSPACE -->
        <section
            class="messages-workspace"
            :class="{ 'mobile-chat-open': mobileChatOpen }"
        >
            <!-- INBOX SIDEBAR -->
            <aside class="conversation-sidebar">
                <div class="inbox-header">
                    <div>
                        <h2>Inbox</h2>
                        <p>Your conversations</p>
                    </div>
                    <span class="inbox-total">{{ messagingStore.conversations.length }}</span>
                </div>

                <label class="conversation-search">
                    <AppIcon name="search" :size="17" />
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Search people or messages"
                        aria-label="Search conversations"
                    >
                    <kbd>⌕</kbd>
                </label>

                <div class="inbox-filters" role="tablist" aria-label="Conversation filters">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeFilter === 'all'"
                        :class="{ active: activeFilter === 'all' }"
                        @click="activeFilter = 'all'"
                    >
                        All
                        <span>{{ messagingStore.conversations.length }}</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeFilter === 'unread'"
                        :class="{ active: activeFilter === 'unread' }"
                        @click="activeFilter = 'unread'"
                    >
                        Unread
                        <span v-if="unreadTotal">{{ messagingStore.conversations.filter(person => person.unread > 0).length }}</span>
                    </button>
                </div>

                <div class="conversation-list">
                    <button
                        v-for="person in filteredConversations"
                        :key="person.id"
                        type="button"
                        class="conversation-item"
                        :class="{
                            active: messagingStore.selectedConversationId === person.id,
                            unread: person.unread > 0
                        }"
                        @click="openConversation(person.id)"
                    >
                        <span class="conversation-avatar" :style="{ '--avatar-color': person.color }">
                            {{ person.initials }}
                            <i v-if="person.online" class="online-indicator"></i>
                        </span>

                        <span class="conversation-info">
                            <span class="conversation-name-row">
                                <strong>{{ person.name }}</strong>
                                <time>{{ getLastMessage(person)?.time || '' }}</time>
                            </span>
                            <span class="conversation-preview-row">
                                <span class="conversation-preview">{{ getPreview(person) }}</span>
                                <span v-if="person.unread" class="unread-count">{{ person.unread }}</span>
                            </span>
                        </span>
                    </button>

                    <div v-if="!filteredConversations.length" class="inbox-empty">
                        <span class="inbox-empty-icon">
                            <AppIcon name="search" :size="20" />
                        </span>
                        <strong>No conversations found</strong>
                        <p>Try another name or switch the filter.</p>
                        <button type="button" @click="searchQuery = ''; activeFilter = 'all'">
                            Clear filters
                        </button>
                    </div>
                </div>

                <div class="inbox-footer">
                    <span class="inbox-online-dot"></span>
                    <span>{{ messagingStore.conversations.filter(person => person.online).length }} people online</span>
                </div>
            </aside>

            <!-- ACTIVE CHAT -->
            <section v-if="activeConversation" class="message-chat">
                <header class="message-chat-header">
                    <button
                        class="mobile-back-button"
                        type="button"
                        aria-label="Back to inbox"
                        @click="backToInbox"
                    >
                        <AppIcon name="arrow-left" :size="19" />
                    </button>

                    <span class="chat-avatar" :style="{ '--avatar-color': activeConversation.color }">
                        {{ activeConversation.initials }}
                        <i v-if="activeConversation.online" class="online-indicator"></i>
                    </span>

                    <div class="chat-person-info">
                        <strong>{{ activeConversation.name }}</strong>
                        <span>
                            <i :class="{ online: activeConversation.online }"></i>
                            {{ activeConversation.online ? 'Online now' : activeConversation.username }}
                        </span>
                    </div>

                    <div class="chat-header-actions">
                        <button
                            type="button"
                            title="Open floating chat"
                            aria-label="Open floating chat"
                            @click="messagingStore.floatingOpen = true"
                        >
                            <AppIcon name="arrow-up-right" :size="17" />
                        </button>
                        <button type="button" title="More options" aria-label="More options">
                            <AppIcon name="more-horizontal" :size="19" />
                        </button>
                    </div>
                </header>

                <div v-if="sendingError" class="message-error">
                    {{ sendingError }}
                </div>

                <div ref="messageArea" class="message-area">
                    <div class="conversation-intro">
                        <span class="conversation-intro-avatar" :style="{ '--avatar-color': activeConversation.color }">
                            {{ activeConversation.initials }}
                        </span>
                        <strong>{{ activeConversation.name }}</strong>
                        <span>{{ activeConversation.username }}</span>
                        <p>This is the beginning of your conversation.</p>
                    </div>

                    <div class="chat-date-divider">
                        <span>RECENT MESSAGES</span>
                    </div>

                    <div
                        v-for="message in activeConversation.messages"
                        :key="message.id"
                        class="message-row"
                        :class="message.sender === 'me' ? 'sent' : 'received'"
                    >
                        <div class="message-bubble">
                            <p>{{ message.text }}</p>
                            <span class="message-meta">
                                {{ message.time }}
                                <AppIcon v-if="message.sender === 'me'" name="check" :size="12" />
                            </span>
                        </div>
                    </div>
                </div>

                <form class="message-composer" @submit.prevent="submitMessage">
                    <div class="composer-input-wrap">
                        <input
                            v-model="messageInput"
                            type="text"
                            placeholder="Write a message..."
                            autocomplete="off"
                            aria-label="Write a message"
                        >
                    </div>
                    <span class="composer-hint">Press Enter to send</span>
                    <button
                        type="submit"
                        :disabled="!messageInput.trim() || messagingStore.sending"
                        aria-label="Send message"
                    >
                        <AppIcon name="send" :size="17" />
                    </button>
                </form>
            </section>

            <!-- EMPTY CHAT STATE -->
            <section v-else class="message-chat empty-chat">
                <span class="empty-chat-icon">
                    <AppIcon name="messages-square" :size="30" />
                </span>
                <h2>Your conversations</h2>
                <p>Select someone from your inbox to continue the conversation.</p>
            </section>
        </section>
    </div>
</template>

<style scoped>
.messages-page {
    width: 100%;
    color: var(--text);
}

/* PAGE HEADING */
.messages-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
}

.messages-eyebrow {
    display: inline-block;
    margin-bottom: 7px;
    color: var(--primary);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.6px;
}

.messages-heading h1 {
    margin: 0 0 7px;
    font-size: 27px;
    line-height: 1.2;
    letter-spacing: -.7px;
}

.messages-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.6;
}

.messages-heading-summary {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 11px 15px;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: var(--surface);
}

.messages-summary-icon {
    display: grid;
    place-items: center;
    width: 39px;
    height: 39px;
    border-radius: 10px;
    background: var(--soft-blue);
    color: var(--primary);
}

.messages-summary-copy {
    display: grid;
    gap: 4px;
}

.messages-summary-copy strong {
    font-size: 11px;
}

.messages-summary-copy span {
    color: var(--muted);
    font-size: 10px;
}

/* WORKSPACE */
.messages-workspace {
    display: grid;
    grid-template-columns: 320px minmax(0, 1fr);
    height: min(700px, calc(100vh - 215px));
    min-height: 510px;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 16px;
    background: var(--surface);
    box-shadow: 0 8px 24px rgba(24, 43, 77, .045);
}

/* INBOX */
.conversation-sidebar {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    border-right: 1px solid var(--border);
    background: var(--surface);
}

.inbox-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 19px 15px;
}

.inbox-header h2 {
    margin: 0 0 4px;
    font-size: 16px;
    font-weight: 750;
}

.inbox-header p {
    margin: 0;
    color: var(--muted);
    font-size: 10px;
}

.inbox-total {
    display: grid;
    place-items: center;
    min-width: 27px;
    height: 27px;
    padding: 0 7px;
    border-radius: 8px;
    background: var(--soft-blue);
    color: var(--primary);
    font-size: 10px;
    font-weight: 750;
}

.conversation-search {
    display: flex;
    align-items: center;
    gap: 9px;
    height: 41px;
    margin: 0 15px 13px;
    padding: 0 11px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: var(--bg);
    color: var(--muted);
}

.conversation-search:focus-within {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 10%, transparent);
}

.conversation-search input {
    flex: 1;
    width: 100%;
    min-width: 0;
    border: 0;
    outline: 0;
    background: transparent;
    color: var(--text);
    font: inherit;
    font-size: 11px;
}

.conversation-search input::placeholder {
    color: var(--muted);
}

.conversation-search kbd {
    display: grid;
    place-items: center;
    width: 21px;
    height: 21px;
    border: 1px solid var(--border);
    border-radius: 5px;
    color: var(--muted);
    font-size: 11px;
}

.inbox-filters {
    display: flex;
    gap: 5px;
    padding: 0 15px 12px;
    border-bottom: 1px solid var(--border);
}

.inbox-filters button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 11px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: var(--muted);
    font: inherit;
    font-size: 10px;
    font-weight: 650;
    cursor: pointer;
    transition: .18s ease;
}

.inbox-filters button:hover {
    background: var(--bg);
    color: var(--text);
}

.inbox-filters button.active {
    background: var(--soft-blue);
    color: var(--primary);
}

.inbox-filters button span {
    font-size: 9px;
    opacity: .8;
}

.conversation-list {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: var(--border) transparent;
}

.conversation-item {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    min-width: 0;
    padding: 15px 16px;
    border: 0;
    border-bottom: 1px solid var(--border);
    background: transparent;
    color: var(--text);
    text-align: left;
    cursor: pointer;
    transition: background .18s ease;
}

.conversation-item:hover {
    background: var(--bg);
}

.conversation-item.active {
    background: var(--soft-blue);
    box-shadow: inset 3px 0 0 var(--primary);
}

.conversation-item.unread .conversation-name-row strong {
    font-weight: 800;
}

.conversation-avatar,
.chat-avatar,
.conversation-intro-avatar {
    position: relative;
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    border-radius: 14px;
    background: var(--avatar-color, #1760B8);
    color: #fff;
    font-weight: 750;
}

.conversation-avatar {
    width: 44px;
    height: 44px;
    font-size: 12px;
}

.online-indicator {
    position: absolute;
    right: -2px;
    bottom: -2px;
    width: 11px;
    height: 11px;
    border: 2px solid var(--surface);
    border-radius: 50%;
    background: #29B477;
}

.conversation-info {
    display: grid;
    flex: 1;
    gap: 7px;
    min-width: 0;
}

.conversation-name-row,
.conversation-preview-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    min-width: 0;
}

.conversation-name-row strong {
    overflow: hidden;
    font-size: 11px;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.conversation-name-row time {
    flex: 0 0 auto;
    color: var(--muted);
    font-size: 9px;
}

.conversation-preview {
    display: block;
    overflow: hidden;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.45;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.unread-count {
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 20px;
    background: var(--primary);
    color: #fff;
    font-size: 9px;
    font-weight: 750;
}

.inbox-footer {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 13px 17px;
    border-top: 1px solid var(--border);
    color: var(--muted);
    font-size: 10px;
}

.inbox-online-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #29B477;
}

.inbox-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 38px 18px;
    text-align: center;
}

.inbox-empty-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    margin-bottom: 4px;
    border-radius: 12px;
    background: var(--soft-blue);
    color: var(--primary);
}

.inbox-empty strong {
    font-size: 11px;
}

.inbox-empty p {
    margin: 0;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.5;
}

.inbox-empty button {
    margin-top: 4px;
    padding: 7px 10px;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: var(--surface);
    color: var(--primary);
    font-size: 10px;
    cursor: pointer;
}

/* CHAT WINDOW */
.message-chat {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    background: var(--surface);
}

.message-error {
    margin: 10px 20px 0;
    padding: 10px 13px;
    border: 1px solid #F5C7CC;
    border-radius: 8px;
    background: #FFF0F1;
    color: #B83242;
    font-size: 11px;
    line-height: 1.5;
}

.message-chat-header {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 76px;
    padding: 13px 21px;
    border-bottom: 1px solid var(--border);
    background: var(--surface);
}

.chat-avatar {
    width: 43px;
    height: 43px;
    font-size: 12px;
}

.chat-person-info {
    display: grid;
    flex: 1;
    gap: 5px;
    min-width: 0;
}

.chat-person-info strong {
    overflow: hidden;
    font-size: 12px;
    font-weight: 750;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.chat-person-info span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--muted);
    font-size: 10px;
}

.chat-person-info span i {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--muted);
}

.chat-person-info span i.online {
    background: #29B477;
}

.chat-header-actions {
    display: flex;
    align-items: center;
    gap: 7px;
}

.chat-header-actions button,
.mobile-back-button {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border: 1px solid var(--border);
    border-radius: 9px;
    background: var(--surface);
    color: var(--muted);
    cursor: pointer;
    transition: .18s ease;
}

.chat-header-actions button:hover,
.mobile-back-button:hover {
    border-color: var(--primary);
    background: var(--soft-blue);
    color: var(--primary);
}

.mobile-back-button {
    display: none;
}

/* MESSAGE HISTORY */
.message-area {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 13px;
    min-height: 0;
    overflow-y: auto;
    padding: 23px clamp(18px, 4vw, 48px);
    background:
        radial-gradient(circle at 50% 0%, color-mix(in srgb, var(--soft-blue) 48%, transparent), transparent 36%),
        var(--bg);
    scrollbar-width: thin;
    scrollbar-color: var(--border) transparent;
}

.conversation-intro {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 7px;
    padding: 12px 0 15px;
    text-align: center;
}

.conversation-intro-avatar {
    width: 55px;
    height: 55px;
    margin-bottom: 5px;
    border-radius: 18px;
    font-size: 15px;
    box-shadow: 0 5px 15px rgba(23, 43, 77, .12);
}

.conversation-intro strong {
    font-size: 13px;
}

.conversation-intro > span:not(.conversation-intro-avatar) {
    color: var(--muted);
    font-size: 10px;
}

.conversation-intro p {
    margin: 3px 0 0;
    color: var(--muted);
    font-size: 10px;
}

.chat-date-divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 8px 0 10px;
    color: var(--muted);
}

.chat-date-divider::before,
.chat-date-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}

.chat-date-divider span {
    font-size: 9px;
    font-weight: 750;
    letter-spacing: 1px;
    white-space: nowrap;
}

.message-row {
    display: flex;
    width: 100%;
}

.message-row.sent {
    justify-content: flex-end;
}

.message-row.received {
    justify-content: flex-start;
}

.message-bubble {
    max-width: min(72%, 440px);
    padding: 12px 15px 9px;
    border-radius: 14px;
    box-shadow: 0 2px 7px rgba(24, 43, 77, .035);
}

.received .message-bubble {
    border: 1px solid var(--border);
    border-top-left-radius: 4px;
    background: var(--surface);
    color: var(--text);
}

.sent .message-bubble {
    border: 1px solid var(--primary);
    border-top-right-radius: 4px;
    background: var(--primary);
    color: #fff;
}

.message-bubble p {
    margin: 0;
    font-size: 11px;
    line-height: 1.65;
    overflow-wrap: anywhere;
}

.message-meta {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 4px;
    margin-top: 6px;
    color: inherit;
    font-size: 9px;
    opacity: .72;
}

/* COMPOSER */
.message-composer {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 19px;
    border-top: 1px solid var(--border);
    background: var(--surface);
}

.composer-input-wrap {
    display: flex;
    flex: 1;
    min-width: 0;
    align-items: center;
    height: 43px;
    padding: 0 13px;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: var(--bg);
    transition: border-color .18s ease, box-shadow .18s ease;
}

.composer-input-wrap:focus-within {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 10%, transparent);
}

.composer-input-wrap input {
    width: 100%;
    min-width: 0;
    border: 0;
    outline: 0;
    background: transparent;
    color: var(--text);
    font: inherit;
    font-size: 11px;
}

.composer-input-wrap input::placeholder {
    color: var(--muted);
}

.composer-hint {
    color: var(--muted);
    font-size: 9px;
    white-space: nowrap;
}

.message-composer > button {
    display: grid;
    place-items: center;
    width: 43px;
    height: 43px;
    flex: 0 0 43px;
    border: 0;
    border-radius: 10px;
    background: var(--primary);
    color: #fff;
    cursor: pointer;
    transition: transform .18s ease, opacity .18s ease;
}

.message-composer > button:hover:not(:disabled) {
    transform: translateY(-2px);
}

.message-composer > button:disabled {
    opacity: .4;
    cursor: not-allowed;
}

/* EMPTY STATE */
.empty-chat {
    align-items: center;
    justify-content: center;
    padding: 30px;
    text-align: center;
    background: var(--bg);
}

.empty-chat-icon {
    display: grid;
    place-items: center;
    width: 65px;
    height: 65px;
    border-radius: 20px;
    background: var(--soft-blue);
    color: var(--primary);
}

.empty-chat h2 {
    margin: 16px 0 6px;
    font-size: 17px;
}

.empty-chat p {
    max-width: 290px;
    margin: 0;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
}

/* RESPONSIVE */
@media (max-width: 900px) {
    .messages-workspace {
        grid-template-columns: 285px minmax(0, 1fr);
    }

    .composer-hint {
        display: none;
    }
}

@media (max-width: 760px) {
    .messages-heading-summary {
        display: none;
    }

    .messages-workspace {
        position: relative;
        display: flex;
        height: min(720px, calc(100dvh - 190px));
        min-height: 500px;
    }

    .conversation-sidebar {
        width: 100%;
        border-right: 0;
    }

    .message-chat {
        display: none;
        width: 100%;
    }

    .messages-workspace.mobile-chat-open .conversation-sidebar {
        display: none;
    }

    .messages-workspace.mobile-chat-open .message-chat {
        display: flex;
    }

    .mobile-back-button {
        display: grid;
        flex: 0 0 36px;
    }

    .message-area {
        padding: 18px 15px;
    }

    .message-composer {
        padding: 12px;
    }
}

@media (max-width: 480px) {
    .messages-heading h1 {
        font-size: 24px;
    }

    .messages-heading p {
        max-width: 290px;
        font-size: 11px;
    }

    .messages-workspace {
        height: calc(100dvh - 205px);
        min-height: 430px;
    }

    .conversation-item {
        padding: 14px 13px;
    }

    .message-bubble {
        max-width: 86%;
    }

    .chat-header-actions button:last-child {
        display: none;
    }
}
</style>
