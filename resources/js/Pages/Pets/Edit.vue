<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import PetForm from '../../Modules/Pets/PetForm.vue';
import PetLayout from '../../Layouts/PetLayout.vue';

const props = defineProps({
    pet: { type: Object, required: true },
    speciesOptions: { type: Array, required: true },
    sexOptions: { type: Array, required: true },
});

const form = useForm({
    name: props.pet.name,
    species: props.pet.species,
    breed: props.pet.breed ?? '',
    birth_date: props.pet.birth_date ?? '',
    sex: props.pet.sex ?? '',
    weight: props.pet.weight ?? '',
    photo: null,
    remove_photo: false,
    notes: props.pet.notes ?? '',
});

function submit() {
    form.transform((data) => ({ ...data, _method: 'PUT' })).post(`/pets/${props.pet.id}`, { forceFormData: true });
}
</script>

<template>
    <PetLayout :title="`Editar ${pet.name}`">
        <section class="mx-auto max-w-3xl rounded-3xl border border-white/80 bg-white/90 p-6 shadow-xl shadow-emerald-900/5 sm:p-9">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-emerald-700">Editar informações</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ pet.name }}</h1>
            <p class="mb-7 mt-2 text-stone-600">Atualize os dados e a foto do seu companheiro.</p>
            <PetForm :form="form" :species-options="speciesOptions" :sex-options="sexOptions" :current-photo="pet.photo_url" submit-label="Salvar alterações" @submit="submit">
                <template #cancel>
                    <Link :href="`/pets/${pet.id}`" class="rounded-xl border border-stone-300 px-5 py-3 font-semibold text-stone-700 hover:bg-stone-50">Cancelar</Link>
                </template>
            </PetForm>
        </section>
    </PetLayout>
</template>
