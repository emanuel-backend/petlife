<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import PetLayout from '../../Layouts/PetLayout.vue';

const props = defineProps({
    pet: { type: Object, required: true },
});

const archiveForm = useForm({});

function archive() {
    if (window.confirm(`Arquivar ${props.pet.name}? Você poderá restaurá-lo depois.`)) {
        archiveForm.delete(`/pets/${props.pet.id}`);
    }
}
</script>

<template>
    <PetLayout :title="pet.name">
        <section class="overflow-hidden rounded-3xl border border-white/80 bg-white/90 shadow-xl shadow-emerald-900/5">
            <img v-if="pet.photo_url" :src="pet.photo_url" :alt="`Foto de ${pet.name}`" class="max-h-96 w-full object-cover">
            <div v-else class="flex h-52 items-center justify-center bg-emerald-50 text-7xl" aria-hidden="true">🐾</div>
            <div class="p-6 sm:p-9">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-emerald-700">{{ pet.species_label }}</p>
                        <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ pet.name }}</h1>
                        <p v-if="pet.breed" class="mt-1 text-stone-600">{{ pet.breed }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Link :href="`/pets/${pet.id}/health-records`" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Histórico de saúde</Link>
                        <Link :href="`/pets/${pet.id}/development`" class="rounded-xl border border-emerald-200 px-4 py-2.5 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">Desenvolvimento</Link>
                        <Link v-if="!pet.deleted_at" :href="`/pets/${pet.id}/edit`" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold hover:bg-stone-50">Editar</Link>
                        <button v-if="!pet.deleted_at" type="button" :disabled="archiveForm.processing" class="rounded-xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50 disabled:opacity-60" @click="archive">
                            {{ archiveForm.processing ? 'Arquivando...' : 'Arquivar' }}
                        </button>
                    </div>
                </div>

                <p v-if="pet.deleted_at" role="status" class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    Pet arquivado: estes detalhes estão disponíveis somente para consulta.
                </p>

                <dl class="mt-7 grid gap-4 rounded-2xl bg-stone-50 p-5 sm:grid-cols-3">
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Nascimento</dt><dd class="mt-1">{{ pet.birth_date ?? 'Não informado' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Sexo</dt><dd class="mt-1">{{ pet.sex_label ?? 'Não informado' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-stone-500">Peso</dt><dd class="mt-1">{{ pet.weight ? `${pet.weight} kg` : 'Não informado' }}</dd></div>
                </dl>

                <div v-if="pet.notes" class="mt-6">
                    <h2 class="font-semibold">Observações</h2>
                    <p class="mt-2 whitespace-pre-wrap leading-7 text-stone-600">{{ pet.notes }}</p>
                </div>

                <Link href="/pets" class="mt-7 inline-flex text-sm font-semibold text-emerald-800 hover:underline">← Voltar para meus pets</Link>
            </div>
        </section>
    </PetLayout>
</template>
