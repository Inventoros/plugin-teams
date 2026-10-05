<script setup>
// Teams channels: each one is a Teams Workflows webhook. The URL is the
// secret (it carries the trigger's signature), so it is write-only here: the
// page only ever receives a masked value.
import { computed, ref } from 'vue';
import { t } from '../i18n.js';
import TeamsNav from '../components/TeamsNav.vue';

const {
    layouts: { AppLayout },
    Inertia: { Head, router, useForm },
    ui: { PageHeader, Button, Badge, Modal },
} = window.Inventoros;

const props = defineProps({
    title: { type: String, default: 'Microsoft Teams' },
    channels: { type: Array, default: () => [] },
    limited: { type: Object, default: () => ({}) },
    urls: { type: Object, required: true },
    can: { type: Object, default: () => ({ manage: true, viewLog: true }) },
});

const GUIDE_URL = 'https://github.com/Inventoros/plugin-teams/blob/main/docs/SETUP.md';

const when = (iso) => (iso ? new Date(iso).toLocaleString(document.documentElement.lang || undefined) : t('common.never'));
const limitedEvents = computed(() => Object.keys(props.limited).map((type) => t(`events.${type}`)).join(', '));
const steps = computed(() => {
    const list = t('settings.setup.steps');
    return Array.isArray(list) ? list : [1, 2, 3, 4, 5].map((n) => t(`settings.setup.steps.${n - 1}`));
});

const channelModal = ref(false);
const editingChannel = ref(null);
const channelForm = useForm({ name: '', webhook_url: '', rate_per_minute: 20, is_active: true });

const openChannel = (channel = null) => {
    editingChannel.value = channel;
    channelForm.clearErrors();
    channelForm.name = channel?.name ?? '';
    channelForm.webhook_url = '';
    channelForm.rate_per_minute = channel?.rate_per_minute ?? 20;
    channelForm.is_active = channel?.is_active ?? true;
    channelModal.value = true;
};

const saveChannel = () => {
    const options = { preserveScroll: true, onSuccess: () => { channelModal.value = false; } };
    if (editingChannel.value) {
        channelForm.put(`${props.urls.actions}/channels/${editingChannel.value.id}`, options);
    } else {
        channelForm.post(`${props.urls.actions}/channels`, options);
    }
};

const testChannel = (channel) => router.post(`${props.urls.actions}/channels/${channel.id}/test`, {}, { preserveScroll: true });
const deleteChannel = (channel) => {
    if (window.confirm(t('common.confirmDelete', { name: channel.name }))) {
        router.delete(`${props.urls.actions}/channels/${channel.id}`, { preserveScroll: true });
    }
};

const health = (channel) => {
    if (channel.consecutive_failures > 0) {
        return { variant: 'danger', label: t('settings.failing', { count: channel.consecutive_failures }) };
    }
    if (channel.last_success_at) {
        return { variant: 'success', label: t('settings.healthy') };
    }
    return { variant: 'neutral', label: t('settings.unused') };
};
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <div class="teams-page">
            <PageHeader :title="t('settings.title')" :description="t('settings.description')" />
            <TeamsNav current="settings" :urls="urls" :can="can" />

            <div v-if="limitedEvents" class="teams-notice" role="status">
                <strong>{{ t('limited.title') }}</strong>
                {{ t('limited.body', { events: limitedEvents }) }}
            </div>

            <section class="teams-section" aria-labelledby="teams-channels-title">
                <div class="teams-section-head">
                    <div>
                        <h2 id="teams-channels-title" class="teams-section-title">{{ t('settings.channels') }}</h2>
                        <p class="teams-help">{{ t('settings.channelsHelp') }}</p>
                    </div>
                    <Button @click="openChannel()">{{ t('settings.addChannel') }}</Button>
                </div>

                <div class="teams-table-wrap">
                    <table v-if="channels.length" class="teams-table">
                        <thead>
                            <tr>
                                <th>{{ t('settings.name') }}</th>
                                <th>{{ t('settings.target') }}</th>
                                <th>{{ t('settings.rate') }}</th>
                                <th>{{ t('settings.health') }}</th>
                                <th>{{ t('settings.rulesCount') }}</th>
                                <th><span class="teams-visually-hidden">{{ t('common.edit') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="channel in channels" :key="channel.id">
                                <td>
                                    <div>{{ channel.name }}</div>
                                    <div v-if="!channel.is_active" class="teams-muted">{{ t('common.inactive') }}</div>
                                </td>
                                <td><span class="teams-mono">{{ channel.webhook_mask }}</span></td>
                                <td>{{ channel.rate_per_minute }}</td>
                                <td>
                                    <Badge :variant="health(channel).variant" size="sm" dot>{{ health(channel).label }}</Badge>
                                    <div v-if="channel.last_success_at" class="teams-muted">{{ t('settings.lastSuccess', { when: when(channel.last_success_at) }) }}</div>
                                    <div v-if="channel.last_error && channel.consecutive_failures" class="teams-error">{{ channel.last_error }}</div>
                                </td>
                                <td>{{ channel.rules_count }}</td>
                                <td>
                                    <div class="teams-row-actions">
                                        <Button size="sm" variant="secondary" @click="testChannel(channel)">{{ t('settings.sendTest') }}</Button>
                                        <Button size="sm" variant="ghost" @click="openChannel(channel)">{{ t('common.edit') }}</Button>
                                        <Button size="sm" variant="ghost" @click="deleteChannel(channel)">{{ t('common.delete') }}</Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="teams-empty">{{ t('settings.noChannels') }}</p>
                </div>
            </section>

            <section class="teams-section teams-setup" aria-labelledby="teams-setup-title">
                <h2 id="teams-setup-title" class="teams-section-title">{{ t('settings.setup.title') }}</h2>
                <ol class="teams-steps">
                    <li v-for="(step, index) in steps" :key="index">{{ step }}</li>
                </ol>
                <a class="teams-link ds-focus-ring" :href="GUIDE_URL" target="_blank" rel="noopener noreferrer">{{ t('settings.setup.guide') }}</a>
            </section>

            <Modal :show="channelModal" max-width="lg" @close="channelModal = false">
                <form class="teams-form" @submit.prevent="saveChannel">
                    <h2 class="teams-form-title">{{ editingChannel ? t('settings.editChannel') : t('settings.addChannel') }}</h2>

                    <div class="teams-field">
                        <label for="teams-channel-name">{{ t('settings.name') }}</label>
                        <input id="teams-channel-name" v-model="channelForm.name" class="teams-input" required maxlength="120" />
                        <span v-if="channelForm.errors.name" class="teams-field-error">{{ channelForm.errors.name }}</span>
                    </div>

                    <div class="teams-field">
                        <label for="teams-channel-url">{{ t('settings.webhookUrl') }}</label>
                        <input id="teams-channel-url" v-model="channelForm.webhook_url" class="teams-input teams-mono" type="url" autocomplete="off" spellcheck="false"
                            :placeholder="editingChannel?.webhook_mask || 'https://....environment.api.powerplatform.com/powerautomate/automations/direct/workflows/...'" :required="!editingChannel" />
                        <span class="teams-field-help">{{ t('settings.webhookUrlHelp') }}<template v-if="editingChannel"> {{ t('common.keepBlank') }}</template></span>
                        <span v-if="channelForm.errors.webhook_url" class="teams-field-error">{{ channelForm.errors.webhook_url }}</span>
                    </div>

                    <div class="teams-grid">
                        <div class="teams-field">
                            <label for="teams-channel-rate">{{ t('settings.rate') }}</label>
                            <input id="teams-channel-rate" v-model.number="channelForm.rate_per_minute" class="teams-input" type="number" min="1" max="60" />
                            <span class="teams-field-help">{{ t('settings.rateHelp') }}</span>
                            <span v-if="channelForm.errors.rate_per_minute" class="teams-field-error">{{ channelForm.errors.rate_per_minute }}</span>
                        </div>
                        <label class="teams-check">
                            <input v-model="channelForm.is_active" type="checkbox" />
                            <span>{{ t('common.active') }}</span>
                        </label>
                    </div>

                    <div class="teams-form-actions">
                        <Button variant="ghost" @click="channelModal = false">{{ t('common.cancel') }}</Button>
                        <Button type="submit" :loading="channelForm.processing">{{ channelForm.processing ? t('common.saving') : t('common.save') }}</Button>
                    </div>
                </form>
            </Modal>
        </div>
    </AppLayout>
</template>
