<script setup>
defineProps({
    form: { type: Object, required: true },
    speciesOptions: { type: Array, required: true },
    sexOptions: { type: Array, required: true },
    currentPhoto: { type: String, default: null },
    submitLabel: { type: String, required: true },
});

const emit = defineEmits(['submit']);

function setPhoto(event, form) {
    form.photo = event.target.files?.[0] ?? null;
    if (form.photo) {
        form.remove_photo = false;
    }
}
</script>

<template>
    <form class="space-y-5" enctype="multipart/form-data" @submit.prevent="emit('submit')">
        <div>
            <label for="name" class="mb-1.5 block text-sm font-medium">Nome do pet</label>
            <input id="name" v-model="form.name" required maxlength="100" autocomplete="off"
                class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
            <p v-if="form.errors.name" class="mt-1 text-sm text-red-700">{{ form.errors.name }}</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="species" class="mb-1.5 block text-sm font-medium">Espécie</label>
                <select id="species" v-model="form.species" required
                    class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                    <option value="" disabled>Selecione uma espécie</option>
                    <option v-for="species in speciesOptions" :key="species.value" :value="species.value">{{ species.label }}</option>
                </select>
                <p v-if="form.errors.species" class="mt-1 text-sm text-red-700">{{ form.errors.species }}</p>
            </div>
            <div>
                <label for="breed" class="mb-1.5 block text-sm font-medium">Raça <span class="text-stone-500">(opcional)</span></label>
                <input id="breed" v-model="form.breed" maxlength="100"
                    class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                <p v-if="form.errors.breed" class="mt-1 text-sm text-red-700">{{ form.errors.breed }}</p>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <div>
                <label for="birth_date" class="mb-1.5 block text-sm font-medium">Nascimento</label>
                <input id="birth_date" v-model="form.birth_date" type="date" :max="new Date().toISOString().slice(0, 10)"
                    class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                <p v-if="form.errors.birth_date" class="mt-1 text-sm text-red-700">{{ form.errors.birth_date }}</p>
            </div>
            <div>
                <label for="sex" class="mb-1.5 block text-sm font-medium">Sexo</label>
                <select id="sex" v-model="form.sex"
                    class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                    <option value="">Não informado</option>
                    <option v-for="sex in sexOptions" :key="sex.value" :value="sex.value">{{ sex.label }}</option>
                </select>
                <p v-if="form.errors.sex" class="mt-1 text-sm text-red-700">{{ form.errors.sex }}</p>
            </div>
            <div>
                <label for="weight" class="mb-1.5 block text-sm font-medium">Peso (kg)</label>
                <input id="weight" v-model="form.weight" type="number" min="0.01" max="99999.99" step="0.01"
                    class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                <p v-if="form.errors.weight" class="mt-1 text-sm text-red-700">{{ form.errors.weight }}</p>
            </div>
        </div>

        <div>
            <label for="photo" class="mb-1.5 block text-sm font-medium">Foto <span class="text-stone-500">(JPEG, PNG ou WebP; até 5 MB)</span></label>
            <input id="photo" type="file" accept="image/jpeg,image/png,image/webp"
                class="block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:font-semibold file:text-emerald-800 hover:file:bg-emerald-100"
                @change="setPhoto($event, form)">
            <p v-if="form.errors.photo" class="mt-1 text-sm text-red-700">{{ form.errors.photo }}</p>
            <div v-if="currentPhoto" class="mt-3 flex items-center gap-3">
                <img :src="currentPhoto" alt="Foto atual do pet" class="h-16 w-16 rounded-xl object-cover">
                <label class="flex items-center gap-2 text-sm text-stone-700">
                    <input v-model="form.remove_photo" type="checkbox" class="rounded border-stone-300 text-emerald-700 focus:ring-emerald-600">
                    Remover foto atual
                </label>
            </div>
            <p v-if="form.errors.remove_photo" class="mt-1 text-sm text-red-700">{{ form.errors.remove_photo }}</p>
        </div>

        <div>
            <label for="notes" class="mb-1.5 block text-sm font-medium">Observações <span class="text-stone-500">(opcional)</span></label>
            <textarea id="notes" v-model="form.notes" rows="4" maxlength="5000"
                class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"></textarea>
            <p v-if="form.errors.notes" class="mt-1 text-sm text-red-700">{{ form.errors.notes }}</p>
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" :disabled="form.processing"
                class="rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60">
                {{ form.processing ? 'Salvando...' : submitLabel }}
            </button>
            <slot name="cancel" />
        </div>
    </form>
</template>
