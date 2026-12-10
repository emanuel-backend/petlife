<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, onMounted, reactive, ref } from 'vue';
import PetLayout from '../../Layouts/PetLayout.vue';
import HealthRecordForm from '../../Modules/Progress/HealthRecordForm.vue';

const props = defineProps({
    pet: { type: Object, required: true },
});

const categories = [
    { key: 'weight', label: 'Peso', path: 'weight-records', dateKey: 'measured_at' },
    { key: 'vaccination', label: 'Vacinas', path: 'vaccination-records', dateKey: 'applied_at' },
    { key: 'veterinary', label: 'Consultas', path: 'veterinary-visits', dateKey: 'visited_at' },
    { key: 'medication', label: 'Medicamentos', path: 'medication-records', dateKey: 'started_at' },
    { key: 'observation', label: 'Observações', path: 'health-observations', dateKey: 'observed_at' },
];

const recordStates = reactive(Object.fromEntries(
    categories.map(({ key }) => [key, { data: [], next: null, loading: false, error: null }]),
));
const activeCategory = ref('all');
const createCategory = ref('weight');
const editor = reactive({ open: false, category: 'weight', record: null });
const formErrors = ref({});
const actionError = ref('');
const saving = ref(false);
const deleting = ref('');

const selectedCategories = computed(() => (
    activeCategory.value === 'all'
        ? categories
        : categories.filter(({ key }) => key === activeCategory.value)
));

const visibleRecords = computed(() => selectedCategories.value
    .flatMap((category) => recordStates[category.key].data.map((record) => ({ category, record })))
    .sort((left, right) => {
        const dateOrder = right.record[left.category.dateKey].localeCompare(left.record[right.category.dateKey]);
        return dateOrder || right.record.id - left.record.id;
    }));

const visibleErrors = computed(() => selectedCategories.value
    .filter(({ key }) => recordStates[key].error)
    .map((category) => ({ ...category, message: recordStates[category.key].error })));

const isLoading = computed(() => selectedCategories.value.some(({ key }) => recordStates[key].loading));
const hasMore = computed(() => selectedCategories.value.some(({ key }) => recordStates[key].next));

const chartPoints = computed(() => {
    const measurements = [...recordStates.weight.data].sort((a, b) => (
        a.measured_at.localeCompare(b.measured_at) || a.id - b.id
    ));

    if (!measurements.length) {
        return [];
    }

    const weights = measurements.map(({ weight }) => Number(weight));
    const min = Math.min(...weights);
    const max = Math.max(...weights);
    const padding = Math.max((max - min) * 0.15, 0.5);
    const range = max - min + padding * 2;

    return measurements.map((measurement, index) => ({
        ...measurement,
        x: measurements.length === 1 ? 320 : 48 + (index * 544) / (measurements.length - 1),
        y: 174 - ((Number(measurement.weight) - min + padding) / range) * 132,
    }));
});

const chartLine = computed(() => chartPoints.value.map(({ x, y }) => `${x},${y}`).join(' '));

function collectionUrl(category) {
    return `/api/pets/${props.pet.id}/${category.path}`;
}

function xsrfToken() {
    const cookie = document.cookie.split('; ').find((value) => value.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

class ApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.status = status;
        this.validationErrors = errors;
    }
}

async function requestApi(url, method = 'GET', data = null) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    const options = {
        method,
        credentials: 'same-origin',
        headers,
    };

    if (data !== null) {
        headers['Content-Type'] = 'application/json';
        const token = xsrfToken();

        if (token) {
            headers['X-XSRF-TOKEN'] = token;
        }

        options.body = JSON.stringify(data);
    }

    const response = await fetch(new URL(url, window.location.origin), options);

    if (response.status === 204) {
        return null;
    }

    let payload;

    try {
        payload = await response.json();
    } catch {
        throw new Error('O servidor retornou uma resposta inválida. Tente novamente.');
    }

    if (!response.ok) {
        throw new ApiError(payload.message ?? 'Não foi possível concluir a solicitação.', response.status, payload.errors);
    }

    return payload;
}

function errorMessage(error) {
    if (error instanceof ApiError) {
        if (error.status === 401) {
            return 'Sua sessão expirou. Entre novamente para continuar.';
        }

        if (error.status === 403) {
            return 'Este pet está arquivado e permite apenas consultar o histórico.';
        }

        if (error.status === 404) {
            return 'Este registro não foi encontrado.';
        }

        if (error.status === 422) {
            return 'Confira os campos destacados e tente novamente.';
        }
    }

    return 'Não foi possível conectar ao servidor. Verifique sua conexão e tente novamente.';
}

async function loadCategory(categoryKey, { url = null, append = false } = {}) {
    const category = categories.find(({ key }) => key === categoryKey);
    const state = recordStates[categoryKey];
    state.loading = true;
    state.error = null;

    try {
        const response = await requestApi(url ?? collectionUrl(category));
        state.data = append ? [...state.data, ...response.data] : response.data;
        state.next = response.links?.next ?? null;
    } catch (error) {
        state.error = errorMessage(error);
    } finally {
        state.loading = false;
    }
}

async function loadAll() {
    await Promise.all(categories.map(({ key }) => loadCategory(key)));
}

async function retryErrors() {
    await Promise.all(visibleErrors.value.map(({ key }) => loadCategory(key)));
}

async function loadMore() {
    await Promise.all(selectedCategories.value
        .filter(({ key }) => recordStates[key].next && !recordStates[key].loading)
        .map(({ key }) => loadCategory(key, { url: recordStates[key].next, append: true })));
}

function openCreate() {
    editor.category = activeCategory.value === 'all' ? createCategory.value : activeCategory.value;
    editor.record = null;
    editor.open = true;
    formErrors.value = {};
    actionError.value = '';
}

function openEdit(item) {
    editor.category = item.category.key;
    editor.record = item.record;
    editor.open = true;
    formErrors.value = {};
    actionError.value = '';
}

function closeEditor() {
    editor.open = false;
    editor.record = null;
    formErrors.value = {};
    actionError.value = '';
}

async function saveRecord(data) {
    saving.value = true;
    formErrors.value = {};
    actionError.value = '';

    const baseUrl = collectionUrl(categories.find(({ key }) => key === editor.category));
    const url = editor.record ? `${baseUrl}/${editor.record.id}` : baseUrl;

    try {
        await requestApi(url, editor.record ? 'PUT' : 'POST', data);
        const savedCategory = editor.category;
        closeEditor();
        await loadCategory(savedCategory);
    } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
            formErrors.value = error.validationErrors;
        }

        actionError.value = errorMessage(error);
    } finally {
        saving.value = false;
    }
}

async function deleteRecord(item) {
    const title = recordTitle(item.category, item.record);

    if (!window.confirm(`Excluir "${title}"? Esta ação não pode ser desfeita.`)) {
        return;
    }

    const deleteKey = `${item.category.key}:${item.record.id}`;
    deleting.value = deleteKey;
    actionError.value = '';

    try {
        await requestApi(`${collectionUrl(item.category)}/${item.record.id}`, 'DELETE');
        await loadCategory(item.category.key);
    } catch (error) {
        actionError.value = errorMessage(error);
    } finally {
        deleting.value = '';
    }
}

function formatDate(value) {
    return new Intl.DateTimeFormat('pt-BR').format(new Date(`${value}T00:00:00`));
}

function recordTitle(category, record) {
    if (category.key === 'weight') {
        return `Peso: ${Number(record.weight).toLocaleString('pt-BR', { minimumFractionDigits: 2 })} kg`;
    }

    if (category.key === 'vaccination') {
        return record.vaccine_name;
    }

    if (category.key === 'veterinary') {
        return record.reason || 'Consulta veterinária';
    }

    if (category.key === 'medication') {
        return record.medication_name;
    }

    return record.title;
}

function recordDetails(category, record) {
    if (category.key === 'weight') {
        return [formatDate(record.measured_at), record.notes].filter(Boolean);
    }

    if (category.key === 'vaccination') {
        return [
            `Aplicada em ${formatDate(record.applied_at)}`,
            record.next_due_at ? `Próxima dose: ${formatDate(record.next_due_at)}` : null,
            record.professional,
            record.notes,
        ].filter(Boolean);
    }

    if (category.key === 'veterinary') {
        return [
            formatDate(record.visited_at),
            record.clinic,
            record.professional,
            record.reason,
            record.notes,
        ].filter(Boolean);
    }

    if (category.key === 'medication') {
        return [
            `Início: ${formatDate(record.started_at)}`,
            record.ended_at ? `Término: ${formatDate(record.ended_at)}` : 'Em andamento',
            record.instructions,
            record.notes,
        ].filter(Boolean);
    }

    return [formatDate(record.observed_at), record.description].filter(Boolean);
}

onMounted(loadAll);
</script>

<template>
    <PetLayout :title="`Saúde de ${pet.name}`">
        <section class="rounded-3xl border border-white/80 bg-white/90 p-6 shadow-xl shadow-emerald-900/5 sm:p-9">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.16em] text-emerald-700">Acompanhamento</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight">Saúde de {{ pet.name }}</h1>
                    <p class="mt-2 text-stone-600">Um histórico organizado dos cuidados e da evolução do seu pet.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-if="activeCategory === 'all' && !pet.archived && !editor.open"
                        v-model="createCategory"
                        aria-label="Categoria do novo registro"
                        class="rounded-xl border border-stone-300 bg-white px-3 py-2.5 text-sm"
                    >
                        <option v-for="category in categories" :key="category.key" :value="category.key">
                            {{ category.label }}
                        </option>
                    </select>
                    <button
                        v-if="!pet.archived && !editor.open"
                        type="button"
                        class="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800"
                        @click="openCreate"
                    >
                        Novo registro
                    </button>
                </div>
            </header>

            <p v-if="pet.archived" role="status" class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Pet arquivado: o histórico está disponível somente para consulta.
            </p>

            <div v-if="editor.open" class="mt-7 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-5 sm:p-6">
                <p class="text-sm font-semibold uppercase tracking-[0.14em] text-emerald-700">
                    {{ editor.record ? 'Atualizar histórico' : 'Novo cuidado registrado' }}
                </p>
                <h2 class="mb-5 mt-1 text-xl font-bold">
                    {{ categories.find(({ key }) => key === editor.category)?.label }}
                </h2>
                <p v-if="actionError" role="alert" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ actionError }}
                </p>
                <HealthRecordForm
                    :key="`${editor.category}:${editor.record?.id ?? 'new'}`"
                    :category="editor.category"
                    :record="editor.record"
                    :errors="formErrors"
                    :processing="saving"
                    @submit="saveRecord"
                    @cancel="closeEditor"
                />
            </div>

            <nav class="mt-7 flex gap-2 overflow-x-auto pb-2" aria-label="Categorias do histórico">
                <button
                    type="button"
                    :aria-pressed="activeCategory === 'all'"
                    :class="['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', activeCategory === 'all' ? 'bg-emerald-700 text-white' : 'border border-stone-300 bg-white text-stone-700 hover:bg-stone-50']"
                    @click="activeCategory = 'all'"
                >
                    Tudo
                </button>
                <button
                    v-for="category in categories"
                    :key="category.key"
                    type="button"
                    :aria-pressed="activeCategory === category.key"
                    :class="['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', activeCategory === category.key ? 'bg-emerald-700 text-white' : 'border border-stone-300 bg-white text-stone-700 hover:bg-stone-50']"
                    @click="activeCategory = category.key"
                >
                    {{ category.label }}
                    <span class="ml-1 opacity-75">({{ recordStates[category.key].data.length }})</span>
                </button>
            </nav>

            <section v-if="activeCategory === 'all' || activeCategory === 'weight'" class="mt-5 rounded-2xl bg-emerald-50 p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Evolução do peso</p>
                        <p class="mt-1 text-sm text-stone-600">Medições registradas ao longo do tempo.</p>
                    </div>
                    <p v-if="chartPoints.length" class="text-sm font-semibold text-emerald-900">
                        {{ chartPoints.length }} {{ chartPoints.length === 1 ? 'medição' : 'medições' }}
                    </p>
                </div>

                <div v-if="chartPoints.length" class="mt-4">
                    <svg
                        viewBox="0 0 640 210"
                        role="img"
                        :aria-label="`Gráfico de evolução do peso de ${pet.name}`"
                        class="h-52 w-full overflow-visible"
                    >
                        <line x1="40" y1="174" x2="600" y2="174" stroke="#a7f3d0" stroke-width="2" />
                        <polyline
                            v-if="chartPoints.length > 1"
                            :points="chartLine"
                            fill="none"
                            stroke="#047857"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="4"
                        />
                        <circle
                            v-for="point in chartPoints"
                            :key="point.id"
                            :cx="point.x"
                            :cy="point.y"
                            r="5"
                            fill="#047857"
                        >
                            <title>{{ formatDate(point.measured_at) }} · {{ point.weight }} kg</title>
                        </circle>
                    </svg>
                    <p class="text-center text-xs text-stone-500">Peso registrado em kg · datas aparecem no histórico abaixo</p>
                </div>
                <div v-else class="mt-4 rounded-xl border border-dashed border-emerald-200 bg-white/70 px-4 py-6 text-center text-sm text-stone-600">
                    Ainda não há medições de peso para exibir.
                </div>
            </section>

            <div v-if="actionError && !editor.open" role="alert" class="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ actionError }}
            </div>

            <div v-if="visibleErrors.length" class="mt-5 space-y-2">
                <div
                    v-for="error in visibleErrors"
                    :key="error.key"
                    role="alert"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800"
                >
                    <span>{{ error.label }}: {{ error.message }}</span>
                    <button type="button" class="font-semibold underline" @click="loadCategory(error.key)">Tentar novamente</button>
                </div>
            </div>

            <div v-if="isLoading" role="status" class="mt-7 rounded-2xl bg-stone-50 px-5 py-8 text-center text-stone-600">
                Carregando histórico...
            </div>

            <div v-else-if="visibleRecords.length" class="mt-6 space-y-3">
                <article
                    v-for="item in visibleRecords"
                    :key="`${item.category.key}:${item.record.id}`"
                    class="rounded-2xl border border-stone-200 bg-white p-4 sm:p-5"
                >
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-900">
                                    {{ item.category.label }}
                                </span>
                                <h2 class="font-semibold text-stone-900">{{ recordTitle(item.category, item.record) }}</h2>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-stone-600">
                                {{ recordDetails(item.category, item.record).join(' · ') }}
                            </p>
                        </div>
                        <div v-if="!pet.archived" class="flex shrink-0 gap-2">
                            <button
                                type="button"
                                class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-50"
                                @click="openEdit(item)"
                            >
                                Editar
                            </button>
                            <button
                                type="button"
                                :disabled="deleting === `${item.category.key}:${item.record.id}`"
                                class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 disabled:opacity-60"
                                @click="deleteRecord(item)"
                            >
                                {{ deleting === `${item.category.key}:${item.record.id}` ? 'Excluindo...' : 'Excluir' }}
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else-if="!visibleErrors.length && !isLoading && !editor.open" class="mt-7 rounded-2xl bg-emerald-50 px-6 py-10 text-center">
                <p class="text-4xl" aria-hidden="true">🐾</p>
                <h2 class="mt-3 text-xl font-semibold">Nenhum registro nesta categoria</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-stone-600">
                    Registre cuidados e informações de saúde para consultar o histórico do seu pet aqui.
                </p>
                <button
                    v-if="!pet.archived"
                    type="button"
                    class="mt-5 rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white hover:bg-emerald-800"
                    @click="openCreate"
                >
                    Adicionar primeiro registro
                </button>
            </div>

            <div v-if="hasMore" class="mt-6 text-center">
                <button
                    type="button"
                    :disabled="isLoading"
                    class="rounded-xl border border-stone-300 px-5 py-3 text-sm font-semibold text-stone-700 hover:bg-stone-50 disabled:opacity-60"
                    @click="loadMore"
                >
                    {{ isLoading ? 'Carregando...' : 'Carregar mais registros' }}
                </button>
            </div>

            <Link :href="`/pets/${pet.id}`" class="mt-7 inline-flex text-sm font-semibold text-emerald-800 hover:underline">
                ← Voltar para {{ pet.name }}
            </Link>
        </section>
    </PetLayout>
</template>
