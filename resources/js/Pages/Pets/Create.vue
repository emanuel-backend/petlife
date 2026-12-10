<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import PetForm from '../../Modules/Pets/PetForm.vue';
import PetLayout from '../../Layouts/PetLayout.vue';

defineProps({
    speciesOptions: { type: Array, required: true },
    sexOptions: { type: Array, required: true },
});

const form = useForm({
    name: '',
    species: '',
    breed: '',
    birth_date: '',
    sex: '',
    weight: '',
    photo: null,
    notes: '',
});

function submit() {
    form.post('/pets', { forceFormData: true });
}
</script>

<template>
    <PetLayout title="Cadastrar pet">
        <section class="mx-auto max-w-3xl rounded-3xl border border-white/80 bg-white/90 p-6 shadow-xl shadow-emerald-900/5 sm:p-9">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-emerald-700">Novo companheiro</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Cadastre seu pet</h1>
            <p class="mb-7 mt-2 text-stone-600">Os campos marcados como opcionais podem ser preenchidos depois.</p>
            <PetForm :form="form" :species-options="speciesOptions" :sex-options="sexOptions" submit-label="Salvar pet" @submit="submit">
                <template #cancel>
                    <Link href="/pets" class="rounded-xl border border-stone-300 px-5 py-3 font-semibold text-stone-700 hover:bg-stone-50">Cancelar</Link>
                </template>
            </PetForm>
        </section>
    </PetLayout>
</template>
