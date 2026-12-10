<script setup>
defineProps({
    form: { type: Object, required: true },
    pets: { type: Array, required: true },
    frequencies: { type: Array, default: () => [] },
    editing: { type: Boolean, default: false },
    submitLabel: { type: String, required: true },
});

const emit = defineEmits(['submit']);
</script>

<template>
    <form class="space-y-5" @submit.prevent="emit('submit')">
        <div v-if="!editing">
            <label for="pet_id" class="mb-1.5 block text-sm font-medium">Pet</label>
            <select id="pet_id" v-model="form.pet_id" required
                class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                <option value="" disabled>Selecione um pet</option>
                <option v-for="pet in pets" :key="pet.id" :value="pet.id">{{ pet.name }}</option>
            </select>
            <p v-if="form.errors.pet_id" class="mt-1 text-sm text-red-700">{{ form.errors.pet_id }}</p>
        </div>

        <div>
            <label for="title" class="mb-1.5 block text-sm font-medium">Tarefa</label>
            <input id="title" v-model="form.title" required maxlength="120" autocomplete="off"
                placeholder="Ex.: Dar banho, alimentar, consulta veterinária"
                class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
            <p v-if="form.errors.title" class="mt-1 text-sm text-red-700">{{ form.errors.title }}</p>
        </div>

        <div>
            <label for="description" class="mb-1.5 block text-sm font-medium">Descrição <span class="text-stone-500">(opcional)</span></label>
            <textarea id="description" v-model="form.description" rows="3" maxlength="5000"
                class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"></textarea>
            <p v-if="form.errors.description" class="mt-1 text-sm text-red-700">{{ form.errors.description }}</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="scheduled_date" class="mb-1.5 block text-sm font-medium">Data prevista</label>
                <input id="scheduled_date" v-model="form.scheduled_date" type="date" required
                    class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                <p v-if="form.errors.scheduled_date" class="mt-1 text-sm text-red-700">{{ form.errors.scheduled_date }}</p>
            </div>
            <div>
                <label for="scheduled_time" class="mb-1.5 block text-sm font-medium">Horário <span class="text-stone-500">(opcional)</span></label>
                <input id="scheduled_time" v-model="form.scheduled_time" type="time"
                    class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                <p v-if="form.errors.scheduled_time" class="mt-1 text-sm text-red-700">{{ form.errors.scheduled_time }}</p>
            </div>
        </div>

        <template v-if="!editing">
            <label class="flex items-start gap-3 rounded-2xl bg-emerald-50 p-4">
                <input v-model="form.is_recurring" type="checkbox" class="mt-1 rounded border-stone-300 text-emerald-700 focus:ring-emerald-600">
                <span>
                    <span class="block font-semibold text-stone-800">Repetir esta tarefa</span>
                    <span class="mt-1 block text-sm leading-5 text-stone-600">A próxima ocorrência será criada quando você concluir ou cancelar a atual.</span>
                </span>
            </label>

            <div v-if="form.is_recurring">
                <label for="frequency" class="mb-1.5 block text-sm font-medium">Frequência</label>
                <select id="frequency" v-model="form.frequency" required
                    class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                    <option value="" disabled>Selecione a frequência</option>
                    <option v-for="frequency in frequencies" :key="frequency.value" :value="frequency.value">{{ frequency.label }}</option>
                </select>
                <p class="mt-1 text-xs text-stone-500">A semana usa o dia da data inicial. A recorrência mensal usa o mesmo dia, ou o último dia do mês quando necessário.</p>
                <p v-if="form.errors.frequency" class="mt-1 text-sm text-red-700">{{ form.errors.frequency }}</p>
            </div>
        </template>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" :disabled="form.processing"
                class="rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60">
                {{ form.processing ? 'Salvando...' : submitLabel }}
            </button>
            <slot name="cancel" />
        </div>
    </form>
</template>
