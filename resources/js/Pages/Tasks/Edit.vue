<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import TaskForm from '../../Modules/Tasks/TaskForm.vue';
import PetLayout from '../../Layouts/PetLayout.vue';

const props = defineProps({
    task: { type: Object, required: true },
});

const form = useForm({
    title: props.task.title,
    description: props.task.description ?? '',
    scheduled_date: props.task.scheduled_date,
    scheduled_time: props.task.scheduled_time ?? '',
});

function submit() {
    form.put(`/tasks/${props.task.id}`);
}
</script>

<template>
    <PetLayout title="Editar tarefa">
        <section class="mx-auto max-w-3xl rounded-3xl border border-white/80 bg-white/90 p-6 shadow-xl shadow-emerald-900/5 sm:p-9">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-emerald-700">{{ task.pet_name }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Editar tarefa</h1>
            <p v-if="task.series_frequency_label" class="mb-7 mt-2 text-sm text-stone-600">
                As alterações valem somente para esta ocorrência da série {{ task.series_frequency_label.toLowerCase() }}.
            </p>
            <p v-else class="mb-7 mt-2 text-stone-600">Atualize o cuidado previsto para seu pet.</p>
            <TaskForm :form="form" :pets="[]" editing submit-label="Salvar alterações" @submit="submit">
                <template #cancel>
                    <Link :href="`/tasks/${task.id}`" class="rounded-xl border border-stone-300 px-5 py-3 font-semibold text-stone-700 hover:bg-stone-50">Cancelar</Link>
                </template>
            </TaskForm>
        </section>
    </PetLayout>
</template>
