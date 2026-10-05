<script setup>
// The delivery log: what was sent, held, retried or failed, with resend for
// failed deliveries (teams.manage).
import { t } from '../i18n.js';
import TeamsNav from '../components/TeamsNav.vue';

const {
    layouts: { AppLayout },
    Inertia: { Head, Link, router },
    ui: { PageHeader, Button, Badge },
} = window.Inventoros;

const props = defineProps({
    title: { type: String, default: 'Microsoft Teams delivery log' },
    deliveries: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({ current: 1, last: 1, total: 0, prev: null, next: null }) },
    counts: { type: Object, default: () => ({}) },
    statuses: { type: Array, default: () => [] },
    channels: { type: Array, default: () => [] },
    filter: { type: Object, default: () => ({ status: '', channel: null }) },
    canManage: { type: Boolean, default: false },
    urls: { type: Object, required: true },
    can: { type: Object, default: () => ({ manage: false, viewLog: true }) },
});

const variants = { sent: 'success', dead: 'danger', retrying: 'warning', held: 'info', pending: 'neutral', sending: 'neutral' };
const when = (iso) => (iso ? new Date(iso).toLocaleString(document.documentElement.lang || undefined) : '');

const apply = (changes) => {
    const query = { ...props.filter, ...changes };
    Object.keys(query).forEach((key) => (query[key] === '' || query[key] === null) && delete query[key]);
    router.get(props.urls.log, query, { preserveScroll: true, preserveState: true });
};

const resend = (delivery) => router.post(`${props.urls.actions}/deliveries/${delivery.id}/resend`, {}, { preserveScroll: true });
const resendAll = () => router.post(`${props.urls.actions}/deliveries/resend-dead`, props.filter.channel ? { channel: props.filter.channel } : {}, { preserveScroll: true });

const label = (delivery) => {
    if (delivery.kind === 'test') return t('log.test');
    if (delivery.kind === 'digest') return t('log.digestOf', { count: delivery.events ?? 0 });
    return delivery.summary;
};
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <div class="teams-page">
            <PageHeader :title="t('log.title')" :description="t('log.description')">
                <template v-if="canManage && (counts.dead ?? 0) > 0" #actions>
                    <Button variant="secondary" @click="resendAll">{{ t('log.resendAll') }}</Button>
                </template>
            </PageHeader>
            <TeamsNav current="log" :urls="urls" :can="can" />

            <div class="teams-filters">
                <button type="button" class="teams-filter ds-focus-ring" :class="{ 'teams-filter--on': !filter.status }" :aria-pressed="!filter.status" @click="apply({ status: '' })">
                    {{ t('log.all') }}
                </button>
                <button
                    v-for="status in statuses"
                    :key="status"
                    type="button"
                    class="teams-filter ds-focus-ring"
                    :class="{ 'teams-filter--on': filter.status === status }"
                    :aria-pressed="filter.status === status"
                    @click="apply({ status })"
                >
                    {{ t(`status.${status}`) }} ({{ counts[status] ?? 0 }})
                </button>
                <label for="teams-log-channel" class="teams-visually-hidden">{{ t('log.channel') }}</label>
                <select id="teams-log-channel" class="teams-select" style="width: auto" :value="filter.channel ?? ''" @change="apply({ channel: $event.target.value || null })">
                    <option value="">{{ t('log.allChannels') }}</option>
                    <option v-for="channel in channels" :key="channel.id" :value="channel.id">{{ channel.name }}</option>
                </select>
            </div>

            <div class="teams-table-wrap">
                <table v-if="deliveries.length" class="teams-table">
                    <thead>
                        <tr>
                            <th>{{ t('log.when') }}</th>
                            <th>{{ t('log.message') }}</th>
                            <th>{{ t('log.channel') }}</th>
                            <th>{{ t('log.status') }}</th>
                            <th>{{ t('log.attempts') }}</th>
                            <th>{{ t('log.details') }}</th>
                            <th v-if="canManage"><span class="teams-visually-hidden">{{ t('log.resend') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="delivery in deliveries" :key="delivery.id">
                            <td class="teams-muted" style="white-space: nowrap">{{ when(delivery.created_at) }}</td>
                            <td>
                                <div>{{ label(delivery) }}</div>
                                <div v-if="delivery.rule" class="teams-muted">{{ delivery.rule }}</div>
                            </td>
                            <td>{{ delivery.channel }}</td>
                            <td><Badge :variant="variants[delivery.status] ?? 'neutral'" size="sm" dot>{{ t(`status.${delivery.status}`) }}</Badge></td>
                            <td>{{ delivery.attempts }}</td>
                            <td>
                                <div v-if="delivery.status === 'held'" class="teams-muted">{{ t('log.heldUntil', { when: when(delivery.deliver_after) }) }}</div>
                                <div v-if="delivery.status === 'retrying' && delivery.next_attempt_at" class="teams-muted">{{ t('log.nextAttempt', { when: when(delivery.next_attempt_at) }) }}</div>
                                <div v-if="delivery.sent_at" class="teams-muted">{{ t('log.sentAt', { when: when(delivery.sent_at) }) }}</div>
                                <div v-if="delivery.last_error && delivery.status !== 'sent'" class="teams-error">
                                    <span v-if="delivery.last_status_code">HTTP {{ delivery.last_status_code }}: </span>{{ delivery.last_error }}
                                </div>
                            </td>
                            <td v-if="canManage">
                                <div class="teams-row-actions">
                                    <Button v-if="delivery.status === 'dead'" size="sm" variant="secondary" @click="resend(delivery)">{{ t('log.resend') }}</Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="teams-empty">{{ t('log.empty') }}</p>
            </div>

            <div v-if="pagination.last > 1" class="teams-pagination">
                <Link v-if="pagination.prev" :href="pagination.prev" preserve-scroll class="teams-tab ds-focus-ring">{{ t('log.previous') }}</Link>
                <span v-else />
                <span>{{ t('log.page', { current: pagination.current, last: pagination.last }) }}</span>
                <Link v-if="pagination.next" :href="pagination.next" preserve-scroll class="teams-tab ds-focus-ring">{{ t('log.next') }}</Link>
                <span v-else />
            </div>
        </div>
    </AppLayout>
</template>
