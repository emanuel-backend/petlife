<script setup>
import { computed, reactive, watch } from 'vue';

const props = defineProps({
    category: { type: String, required: true },
    record: { type: Object, default: null },
    errors: { type: Object, default: () => ({}) },
    processing: { type: Boolean, default: false },
});

const emit = defineEmits(['submit', 'cancel']);

const fieldDefinitions = {
    weight: [
        { key: 'weight', label: 'Peso (kg)', type: 'number', required: true, step: '0.01', min: '0.01' },
        { key: 'measured_at', label: 'Data da medição', type: 'date', required: true },
        { key: 'notes', label: 'Observações', type: 'textarea' },
    ],
    vaccination: [
        { key: 'vaccine_name', label: 'Vacina', type: 'text', required: true, maxlength: '255' },
        { key: 'applied_at', label: 'Data da aplicação', type: 'date', required: true },
        { key: 'next_due_at', label: 'Próxima dose', type: 'date' },
        { key: 'professional', label: 'Profissional', type: 'text', maxlength: '255' },
        { key: 'notes', label: 'Observações', type: 'textarea' },
    ],
    veterinary: [
        { key: 'visited_at', label: 'Data da consulta', type: 'date', required: true },
        { key: 'clinic', label: 'Clínica', type: 'text', maxlength: '255' },
        { key: 'professional', label: 'Profissional', type: 'text', maxlength: '255' },
        { key: 'reason', label: 'Motivo', type: 'text', maxlength: '255' },
        { key: 'notes', label: 'Observações', type: 'textarea' },
    ],
    medication: [
        { key: 'medication_name', label: 'Medicamento', type: 'text', required: true, maxlength: '255' },
        { key: 'instructions', label: 'Instruções', type: 'textarea' },
        { key: 'started_at', label: 'Data de início', type: 'date', required: true },
        { key: 'ended_at', label: 'Data de término', type: 'date' },
        { key: 'notes', label: 'Observações', type: 'textarea' },
    ],
    observation: [
        { key: 'title', label: 'Título', type: 'text', required: true, maxlength: '255' },
        { key: 'description', label: 'Descrição', type: 'textarea', required: true },
        { key: 'observed_at', label: 'Data da observação', type: 'date', required: true },
    ],
};

const fields = computed(() => fieldDefinitions[props.category] ?? []);
const values = reactive({});

watch(
    [() => props.category, () => props.record],
    ([category, record]) => {
        Object.keys(values).forEach((key) => delete values[key]);
        fieldDefinitions[category]?.forEach(({ key }) => {
            values[key] = record?.[key] ?? '';
        });
    },
    { immediate: true },
);

function fieldError(key) {
    const error = props.errors[key];
    return Array.isArray(error) ? error[0] : error;
}

function submit() {
    emit('submit', { ...values });
}
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <div v-for="field in fields" :key="field.key">
            <label :for="`health-record-${field.key}`" class="mb-1.5 block text-sm font-medium">
                {{ field.label }}
                <span v-if="!field.required" class="font-normal text-stone-500">(opcional)</span>
            </label>

            <textarea
                v-if="field.type === 'textarea'"
                :id="`health-record-${field.key}`"
                v-model="values[field.key]"
                :required="field.required"
                rows="3"
                maxlength="5000"
                :aria-invalid="Boolean(fieldError(field.key))"
                :aria-describedby="fieldError(field.key) ? `health-record-${field.key}-error` : undefined"
                class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
            />
            <input
                v-else
                :id="`health-record-${field.key}`"
                v-model="values[field.key]"
                :type="field.type"
                :required="field.required"
                :step="field.step"
                :min="field.min"
                :maxlength="field.maxlength"
                :aria-invalid="Boolean(fieldError(field.key))"
                :aria-describedby="fieldError(field.key) ? `health-record-${field.key}-error` : undefined"
                class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
            >
            <p
                v-if="fieldError(field.key)"
                :id="`health-record-${field.key}-error`"
                class="mt-1 text-sm text-red-700"
            >
                {{ fieldError(field.key) }}
            </p>
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button
                type="submit"
                :disabled="processing"
                class="rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
            >
                {{ processing ? 'Salvando...' : record ? 'Salvar alterações' : 'Salvar registro' }}
            </button>
            <button
                type="button"
                :disabled="processing"
                class="rounded-xl border border-stone-300 px-5 py-3 font-semibold text-stone-700 hover:bg-stone-50 disabled:opacity-60"
                @click="emit('cancel')"
            >
                Cancelar
            </button>
        </div>
    </form>
</template>
