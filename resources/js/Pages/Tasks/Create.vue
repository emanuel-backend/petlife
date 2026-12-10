<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import TaskForm from '../../Modules/Tasks/TaskForm.vue';
import PetLayout from '../../Layouts/PetLayout.vue';

defineProps({
    pets: { type: Array, required: true },
    frequencies: { type: Array, required: true },
});

const form = useForm({
    pet_id: '',
    title: '',
    description: '',
    scheduled_date: '',
    scheduled_time: '',
    is_recurring: false,
    frequency: '',
});

function submit() {
    form.post('/tasks');
}
</script>

<template>
    <PetLayout title="Nova tarefa">
        <section class="mx-auto max-w-3xl rounded-3xl border border-white/80 bg-white/90 p-6 shadow-xl shadow-emerald-900/5 sm:p-9">
            <template v-if="pets.length">
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-emerald-700">Planeje um cuidado</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight">Nova tarefa</h1>
                <p class="mb-7 mt-2 text-stone-600">Escolha o pet, quando o cuidado deve acontecer e se ele se repete.</p>
                <TaskForm :form="form" :pets="pets" :frequencies="frequencies" submit-label="Salvar tarefa" @submit="submit">
                    <template #cancel>
                        <Link href="/tasks" class="rounded-xl border border-stone-300 px-5 py-3 font-semibold text-stone-700 hover:bg-stone-50">Cancelar</Link>
                    </template>
                </TaskForm>
            </template>
            <div v-else class="py-8 text-center">
                <p class="text-4xl" aria-hidden="true">🐾</p>
                <h1 class="mt-3 text-2xl font-bold">Cadastre um pet primeiro</h1>
                <p class="mt-2 text-stone-600">As tarefas são vinculadas a um dos seus pets.</p>
                <Link href="/pets/create" class="mt-5 inline-flex rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white hover:bg-emerald-800">Cadastrar pet</Link>
            </div>
        </section>
    </PetLayout>
</template>
