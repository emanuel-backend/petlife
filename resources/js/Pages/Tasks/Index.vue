<script setup>
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import PetLayout from '../../Layouts/PetLayout.vue';

const props = defineProps({
    tasks: { type: Object, required: true },
    filters: { type: Object, required: true },
    pets: { type: Array, required: true },
    statusOptions: { type: Array, required: true },
});

const filterForm = reactive({ ...props.filters });

function filter() {
    router.get('/tasks', filterForm, { preserveState: true, replace: true });
}

function clearFilters() {
    filterForm.pet_id = '';
    filterForm.date = '';
    filterForm.status = '';
    filter();
}

function complete(id) {
    router.patch(`/tasks/${id}/complete`);
}

function formatTime(time) {
    return time ? ` às ${time}` : '';
}
</script>

<template>
    <PetLayout title="Tarefas">
        <section class="rounded-3xl border border-white/80 bg-white/90 p-6 shadow-xl shadow-emerald-900/5 sm:p-9">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.16em] text-emerald-700">Cuidados e rotina</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight">Tarefas</h1>
                    <p class="mt-2 text-stone-600">Organize os cuidados de cada pet, em um só lugar.</p>
                </div>
                <Link href="/tasks/create" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
                    Nova tarefa
                </Link>
            </div>

            <form class="mt-7 grid gap-3 rounded-2xl bg-stone-50 p-4 sm:grid-cols-4" @submit.prevent="filter">
                <label class="text-sm font-medium">
                    Pet
                    <select v-model="filterForm.pet_id" class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 font-normal">
                        <option value="">Todos os pets</option>
                        <option v-for="pet in pets" :key="pet.id" :value="pet.id">{{ pet.name }}</option>
                    </select>
                </label>
                <label class="text-sm font-medium">
                    Data
                    <input v-model="filterForm.date" type="date" class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 font-normal">
                </label>
                <label class="text-sm font-medium">
                    Status
                    <select v-model="filterForm.status" class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 font-normal">
                        <option value="">Todos</option>
                        <option v-for="status in statusOptions" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                </label>
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Filtrar</button>
                    <button type="button" class="rounded-lg border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-white" @click="clearFilters">Limpar</button>
                </div>
            </form>

            <div v-if="tasks.data.length" class="mt-6 space-y-3">
                <article v-for="task in tasks.data" :key="task.id" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-stone-200 bg-white p-4 sm:p-5">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold">{{ task.title }}</h2>
                            <span :class="['rounded-full px-2.5 py-1 text-xs font-semibold', task.is_overdue ? 'bg-red-100 text-red-800' : task.status === 'completed' ? 'bg-emerald-100 text-emerald-800' : task.status === 'canceled' ? 'bg-stone-100 text-stone-600' : 'bg-amber-100 text-amber-900']">
                                {{ task.is_overdue ? 'Atrasada' : task.status_label }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-stone-600">{{ task.pet_name }} · {{ task.scheduled_date }}{{ formatTime(task.scheduled_time) }}</p>
                        <p v-if="task.series_frequency_label" class="mt-1 text-xs text-stone-500">
                            {{ task.series_frequency_label }} · ocorrência {{ task.occurrence_number }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button v-if="task.status === 'pending'" type="button" class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-800" @click="complete(task.id)">Concluir</button>
                        <Link :href="`/tasks/${task.id}`" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-50">Detalhes</Link>
                    </div>
                </article>
            </div>
            <div v-else class="mt-7 rounded-2xl bg-emerald-50 px-6 py-10 text-center">
                <p class="text-4xl" aria-hidden="true">📝</p>
                <h2 class="mt-3 text-xl font-semibold">Nenhuma tarefa encontrada</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-stone-600">Cadastre um cuidado para seu pet ou ajuste os filtros.</p>
                <Link href="/tasks/create" class="mt-5 inline-flex rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white hover:bg-emerald-800">Criar tarefa</Link>
            </div>

            <nav v-if="tasks.last_page > 1" class="mt-7 flex flex-wrap gap-2" aria-label="Paginação">
                <template v-for="link in tasks.links" :key="link.label">
                    <Link v-if="link.url" :href="link.url" :class="['rounded-lg px-3 py-2 text-sm', link.active ? 'bg-emerald-700 font-semibold text-white' : 'border border-stone-300 text-stone-700 hover:bg-stone-50']" v-html="link.label" />
                    <span v-else class="rounded-lg px-3 py-2 text-sm text-stone-400" v-html="link.label" />
                </template>
            </nav>
        </section>
    </PetLayout>
</template>
