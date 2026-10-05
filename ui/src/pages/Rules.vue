<script setup>
// Routing rules: event types to a channel, with filters, quiet hours and
// digest mode.
import { computed, ref } from 'vue';
import { t } from '../i18n.js';
import TeamsNav from '../components/TeamsNav.vue';

const {
    layouts: { AppLayout },
    Inertia: { Head, router, useForm },
    ui: { PageHeader, Button, Badge, Modal },
} = window.Inventoros;

const props = defineProps({
    title: { type: String, default: 'Microsoft Teams rules' },
    rules: { type: Array, default: () => [] },
    channels: { type: Array, default: () => [] },
    catalog: { type: Array, default: () => [] },
    warehouses: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    timezones: { type: Array, default: () => ['UTC'] },
    defaultTimezone: { type: String, default: 'UTC' },
    limited: { type: Object, default: () => ({}) },
    urls: { type: Object, required: true },
    can: { type: Object, default: () => ({ manage: true, viewLog: true }) },
});

const groups = computed(() => {
    const out = {};
    props.catalog.forEach((entry) => {
        (out[entry.group] ??= []).push(entry);
    });
    return out;
});

const limitedEvents = computed(() => Object.keys(props.limited).map((type) => t(`events.${type}`)).join(', '));
const hours = Array.from({ length: 24 }, (_, h) => h);
const pad = (h) => `${String(h).padStart(2, '0')}:00`;

const modal = ref(false);
const editing = ref(null);
const form = useForm({
    name: '',
    channel_id: null,
    events: [],
    filters: { warehouse_ids: [], category_ids: [], min_quantity: null, min_value: null },
    quiet_start: '',
    quiet_end: '',
    timezone: 'UTC',
    digest: 'off',
    digest_hour: 8,
    is_active: true,
});

// Which filters any chosen event supports; the others are hidden.
const filtersShown = computed(() => {
    const shown = new Set();
    props.catalog.filter((entry) => form.events.includes(entry.type)).forEach((entry) => entry.filters.forEach((f) => shown.add(f)));
    return shown;
});

const open = (rule = null) => {
    editing.value = rule;
    form.clearErrors();
    form.name = rule?.name ?? '';
    form.channel_id = rule?.channel_id ?? props.channels[0]?.id ?? null;
    form.events = [...(rule?.events ?? [])];
    form.filters = {
        warehouse_ids: [...(rule?.filters?.warehouse_ids ?? [])],
        category_ids: [...(rule?.filters?.category_ids ?? [])],
        min_quantity: rule?.filters?.min_quantity ?? null,
        min_value: rule?.filters?.min_value ?? null,
    };
    form.quiet_start = rule?.quiet_start ?? '';
    form.quiet_end = rule?.quiet_end ?? '';
    form.timezone = rule?.timezone ?? props.defaultTimezone;
    form.digest = rule?.digest ?? 'off';
    form.digest_hour = rule?.digest_hour ?? 8;
    form.is_active = rule?.is_active ?? true;
    modal.value = true;
};

const save = () => {
    const payload = (data) => ({
        ...data,
        quiet_start: data.quiet_start || null,
        quiet_end: data.quiet_end || null,
        filters: {
            ...data.filters,
            min_quantity: data.filters.min_quantity === '' ? null : data.filters.min_quantity,
            min_value: data.filters.min_value === '' ? null : data.filters.min_value,
        },
    });
    const options = { preserveScroll: true, onSuccess: () => { modal.value = false; } };

    if (editing.value) {
        form.transform(payload).put(`${props.urls.actions}/rules/${editing.value.id}`, options);
    } else {
        form.transform(payload).post(`${props.urls.actions}/rules`, options);
    }
};

const remove = (rule) => {
    if (window.confirm(t('common.confirmDelete', { name: rule.name }))) {
        router.delete(`${props.urls.actions}/rules/${rule.id}`, { preserveScroll: true });
    }
};

const toggleActive = (rule) => {
    router.put(`${props.urls.actions}/rules/${rule.id}`, { ...rule, is_active: !rule.is_active }, { preserveScroll: true });
};

const nameOf = (list, id) => list.find((item) => item.id === id)?.name ?? `#${id}`;

const filterSummary = (rule) => {
    const parts = [];
    if (rule.filters.warehouse_ids.length) parts.push(rule.filters.warehouse_ids.map((id) => nameOf(props.warehouses, id)).join(', '));
    if (rule.filters.category_ids.length) parts.push(rule.filters.category_ids.map((id) => nameOf(props.categories, id)).join(', '));
    if (rule.filters.min_quantity !== null && rule.filters.min_quantity !== undefined) parts.push(`${t('rules.minQuantity')} ${rule.filters.min_quantity}`);
    if (rule.filters.min_value !== null && rule.filters.min_value !== undefined) parts.push(`${t('rules.minValue')} ${rule.filters.min_value}`);
    return parts.length ? parts.join(' · ') : t('rules.noFilters');
};

const scheduleSummary = (rule) => {
    let text = rule.digest === 'hourly' ? t('rules.digestHourly') : rule.digest === 'daily' ? t('rules.dailyAt', { hour: pad(rule.digest_hour) }) : t('rules.immediate');
    if (rule.quiet_start && rule.quiet_end) {
        text += `, ${t('rules.quietSummary', { from: rule.quiet_start, to: rule.quiet_end })}`;
    }
    return `${text} (${rule.timezone})`;
};
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <div class="teams-page">
            <PageHeader :title="t('rules.title')" :description="t('rules.description')">
                <template #actions>
                    <Button :disabled="!channels.length" @click="open()">{{ t('rules.add') }}</Button>
                </template>
            </PageHeader>
            <TeamsNav current="rules" :urls="urls" :can="can" />

            <div v-if="limitedEvents" class="teams-notice" role="status">
                <strong>{{ t('limited.title') }}</strong>
                {{ t('limited.body', { events: limitedEvents }) }}
            </div>

            <div class="teams-table-wrap">
                <table v-if="rules.length" class="teams-table">
                    <thead>
                        <tr>
                            <th>{{ t('rules.name') }}</th>
                            <th>{{ t('rules.events') }}</th>
                            <th>{{ t('rules.filters') }}</th>
                            <th>{{ t('rules.schedule') }}</th>
                            <th><span class="teams-visually-hidden">{{ t('common.edit') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="rule in rules" :key="rule.id">
                            <td>
                                <div>{{ rule.name }}</div>
                                <div class="teams-muted">{{ t('rules.channel') }}: {{ rule.channel }}</div>
                                <Badge v-if="!rule.is_active" size="sm">{{ t('common.inactive') }}</Badge>
                            </td>
                            <td>
                                <div class="teams-chips">
                                    <Badge v-for="type in rule.events" :key="type" size="sm" variant="info">{{ t(`events.${type}`) }}</Badge>
                                </div>
                            </td>
                            <td class="teams-muted">{{ filterSummary(rule) }}</td>
                            <td class="teams-muted">{{ scheduleSummary(rule) }}</td>
                            <td>
                                <div class="teams-row-actions">
                                    <Button size="sm" variant="secondary" @click="toggleActive(rule)">{{ rule.is_active ? t('common.turnOff') : t('common.turnOn') }}</Button>
                                    <Button size="sm" variant="ghost" @click="open(rule)">{{ t('common.edit') }}</Button>
                                    <Button size="sm" variant="ghost" @click="remove(rule)">{{ t('common.delete') }}</Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="teams-empty">{{ t('rules.empty') }}</p>
            </div>

            <Modal :show="modal" max-width="2xl" @close="modal = false">
                <form class="teams-form" @submit.prevent="save">
                    <h2 class="teams-form-title">{{ editing ? t('rules.edit') : t('rules.add') }}</h2>

                    <div class="teams-grid">
                        <div class="teams-field">
                            <label for="teams-rule-name">{{ t('rules.name') }}</label>
                            <input id="teams-rule-name" v-model="form.name" class="teams-input" required maxlength="120" />
                            <span v-if="form.errors.name" class="teams-field-error">{{ form.errors.name }}</span>
                        </div>
                        <div class="teams-field">
                            <label for="teams-rule-channel">{{ t('rules.channel') }}</label>
                            <select id="teams-rule-channel" v-model="form.channel_id" class="teams-select" required>
                                <option v-for="channel in channels" :key="channel.id" :value="channel.id">{{ channel.name }}</option>
                            </select>
                            <span v-if="form.errors.channel_id" class="teams-field-error">{{ form.errors.channel_id }}</span>
                        </div>
                    </div>

                    <fieldset class="teams-fieldset">
                        <legend class="teams-legend">{{ t('rules.events') }}</legend>
                        <div class="teams-grid">
                            <div v-for="(entries, group) in groups" :key="group" class="teams-event-group">
                                <span class="teams-event-group-title">{{ t(`groups.${group}`) }}</span>
                                <label v-for="entry in entries" :key="entry.type" class="teams-check">
                                    <input v-model="form.events" type="checkbox" :value="entry.type" />
                                    <span>{{ t(`events.${entry.type}`) }}</span>
                                </label>
                            </div>
                        </div>
                        <span v-if="form.errors.events" class="teams-field-error">{{ form.errors.events }}</span>
                    </fieldset>

                    <fieldset v-if="filtersShown.size" class="teams-fieldset">
                        <legend class="teams-legend">{{ t('rules.filters') }}</legend>
                        <span class="teams-field-help">{{ t('rules.filtersHelp') }}</span>
                        <div class="teams-grid">
                            <div v-if="filtersShown.has('warehouse') && warehouses.length" class="teams-field">
                                <span class="teams-legend">{{ t('rules.warehouses') }}</span>
                                <div class="teams-scroll-list">
                                    <label v-for="warehouse in warehouses" :key="warehouse.id" class="teams-check">
                                        <input v-model="form.filters.warehouse_ids" type="checkbox" :value="warehouse.id" />
                                        <span>{{ warehouse.name }}</span>
                                    </label>
                                </div>
                                <span class="teams-field-help">{{ t('rules.anyWarehouse') }}</span>
                            </div>
                            <div v-if="filtersShown.has('category') && categories.length" class="teams-field">
                                <span class="teams-legend">{{ t('rules.categories') }}</span>
                                <div class="teams-scroll-list">
                                    <label v-for="category in categories" :key="category.id" class="teams-check">
                                        <input v-model="form.filters.category_ids" type="checkbox" :value="category.id" />
                                        <span>{{ category.name }}</span>
                                    </label>
                                </div>
                                <span class="teams-field-help">{{ t('rules.anyCategory') }}</span>
                            </div>
                            <div v-if="filtersShown.has('quantity')" class="teams-field">
                                <label for="teams-rule-qty">{{ t('rules.minQuantity') }}</label>
                                <input id="teams-rule-qty" v-model="form.filters.min_quantity" class="teams-input" type="number" min="0" step="1" />
                                <span class="teams-field-help">{{ t('rules.minQuantityHelp') }}</span>
                            </div>
                            <div v-if="filtersShown.has('value')" class="teams-field">
                                <label for="teams-rule-value">{{ t('rules.minValue') }}</label>
                                <input id="teams-rule-value" v-model="form.filters.min_value" class="teams-input" type="number" min="0" step="0.01" />
                                <span class="teams-field-help">{{ t('rules.minValueHelp') }}</span>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="teams-fieldset">
                        <legend class="teams-legend">{{ t('rules.delivery') }}</legend>
                        <div class="teams-grid">
                            <div class="teams-field">
                                <label for="teams-rule-digest">{{ t('rules.digest') }}</label>
                                <select id="teams-rule-digest" v-model="form.digest" class="teams-select">
                                    <option value="off">{{ t('rules.digestOff') }}</option>
                                    <option value="hourly">{{ t('rules.digestHourly') }}</option>
                                    <option value="daily">{{ t('rules.digestDaily') }}</option>
                                </select>
                            </div>
                            <div v-if="form.digest === 'daily'" class="teams-field">
                                <label for="teams-rule-hour">{{ t('rules.digestHour') }}</label>
                                <select id="teams-rule-hour" v-model.number="form.digest_hour" class="teams-select">
                                    <option v-for="h in hours" :key="h" :value="h">{{ pad(h) }}</option>
                                </select>
                            </div>
                            <div class="teams-field">
                                <label for="teams-rule-tz">{{ t('rules.timezone') }}</label>
                                <select id="teams-rule-tz" v-model="form.timezone" class="teams-select">
                                    <option v-for="zone in timezones" :key="zone" :value="zone">{{ zone }}</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <span class="teams-legend">{{ t('rules.quietHours') }}</span>
                            <p class="teams-field-help">{{ t('rules.quietHelp') }}</p>
                            <div class="teams-grid">
                                <div class="teams-field">
                                    <label for="teams-rule-quiet-from">{{ t('rules.quietFrom') }}</label>
                                    <input id="teams-rule-quiet-from" v-model="form.quiet_start" class="teams-input" type="time" />
                                </div>
                                <div class="teams-field">
                                    <label for="teams-rule-quiet-to">{{ t('rules.quietTo') }}</label>
                                    <input id="teams-rule-quiet-to" v-model="form.quiet_end" class="teams-input" type="time" />
                                </div>
                            </div>
                            <span v-if="form.errors.quiet_start || form.errors.quiet_end" class="teams-field-error">{{ form.errors.quiet_start || form.errors.quiet_end }}</span>
                        </div>
                        <label class="teams-check">
                            <input v-model="form.is_active" type="checkbox" />
                            <span>{{ t('common.active') }}</span>
                        </label>
                    </fieldset>

                    <div class="teams-form-actions">
                        <Button variant="ghost" @click="modal = false">{{ t('common.cancel') }}</Button>
                        <Button type="submit" :loading="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</Button>
                    </div>
                </form>
            </Modal>
        </div>
    </AppLayout>
</template>
