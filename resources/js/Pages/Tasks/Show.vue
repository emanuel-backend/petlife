<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import PetLayout from '../../Layouts/PetLayout.vue';

const props = defineProps({
    task: { type: Object, required: true },
});

const endingSeries = useForm({});

function complete() {
    router.patch(`/tasks/${props.task.id}/complete`);
}

function cancel() {
    if (window.confirm('Cancelar esta ocorrência?')) {
        router.patch(`/tasks/${props.task.id}/cancel`);
    }
}

function endSeries() {
    if (window.confirm('Encerrar esta recorrência? A tarefa atual e o histórico serão preservados, sem novas ocorrências.')) {
        endingSeries.patch(`/task-series/${props.task.series_id}/end`);
    }
}
</script>

<template>
    <PetLayout :title="task.title">
        <section class="mx-auto max-w-3xl rounded-3xl border border-white/80 bg-white/90 p-6 shadow-xl shadow-emerald-900/5 sm:p-9">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.16em] text-emerald-700">{{ task.pet_name }}</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ task.title }}</h1>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span :class="['rounded-full px-3 py-1 text-sm font-semibold', task.is_overdue ? 'bg-red-100 text-red-800' : task.status === 'completed' ? 'bg-emerald-100 text-emerald-800' : task.status === 'canceled' ? 'bg-stone-100 text-stone-600' : 'bg-amber-100 text-amber-900']">
                            {{ task.is_overdue ? 'Atrasada' : task.status_label }}
                        </span>
                        <span v-if="task.series_frequency_label" class="rounded-full bg-sky-100 px-3 py-1 text-sm font-semibold text-sky-900">
                            {{ task.series_frequency_label }} · ocorrência {{ task.occurrence_number }}
                        </span>
                    </div>
                </div>
                <Link v-if="task.status === 'pending'" :href="`/tasks/${task.id}/edit`" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold hover:bg-stone-50">Editar</Link>
            </div>

            <dl class="mt-7 grid gap-4 rounded-2xl bg-stone-50 p-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Data prevista</dt>
                    <dd class="mt-1">{{ task.scheduled_date }}{{ task.scheduled_time ? ` às ${task.scheduled_time}` : ' · horário livre' }}</dd>
                </div>
                <div v-if="task.completed_at">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Concluída em</dt>
                    <dd class="mt-1">{{ new Date(task.completed_at).toLocaleString('pt-BR') }}</dd>
                </div>
            </dl>

            <div v-if="task.description" class="mt-6">
                <h2 class="font-semibold">Descrição</h2>
                <p class="mt-2 whitespace-pre-wrap leading-7 text-stone-600">{{ task.description }}</p>
            </div>

            <p v-if="task.series_frequency_label && task.series_active" class="mt-6 rounded-xl bg-sky-50 p-4 text-sm leading-6 text-sky-950">
                A próxima ocorrência será criada depois que esta tarefa for concluída ou cancelada. O cancelamento desta tarefa não encerra a série.
            </p>
            <p v-else-if="task.series_frequency_label" class="mt-6 rounded-xl bg-stone-100 p-4 text-sm text-stone-700">
                Esta série foi encerrada. O histórico e as tarefas já criadas foram preservados.
            </p>

            <div v-if="task.status === 'pending'" class="mt-7 flex flex-wrap gap-3">
                <button type="button" class="rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white hover:bg-emerald-800" @click="complete">Concluir tarefa</button>
                <button type="button" class="rounded-xl border border-red-200 px-5 py-3 font-semibold text-red-700 hover:bg-red-50" @click="cancel">Cancelar ocorrência</button>
                <button v-if="task.series_active" type="button" :disabled="endingSeries.processing" class="rounded-xl border border-stone-300 px-5 py-3 font-semibold text-stone-700 hover:bg-stone-50 disabled:opacity-60" @click="endSeries">
                    {{ endingSeries.processing ? 'Encerrando...' : 'Encerrar recorrência' }}
                </button>
            </div>

            <Link href="/tasks" class="mt-7 inline-flex text-sm font-semibold text-emerald-800 hover:underline">← Voltar para tarefas</Link>
        </section>
    </PetLayout>
</template>
