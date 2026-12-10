<script setup>
import { computed } from 'vue';

const props = defineProps({
    petName: { type: String, required: true },
    measurements: { type: Array, required: true },
});

const chartPoints = computed(() => {
    const measurements = [...props.measurements].sort((left, right) => (
        left.measured_at.localeCompare(right.measured_at) || left.id - right.id
    ));

    if (!measurements.length) {
        return [];
    }

    const weights = measurements.map(({ weight }) => Number(weight));
    const min = Math.min(...weights);
    const max = Math.max(...weights);
    const padding = Math.max((max - min) * 0.15, 0.5);
    const range = max - min + padding * 2;

    return measurements.map((measurement, index) => ({
        ...measurement,
        x: measurements.length === 1 ? 320 : 48 + (index * 544) / (measurements.length - 1),
        y: 174 - ((Number(measurement.weight) - min + padding) / range) * 132,
    }));
});

const chartLine = computed(() => chartPoints.value.map(({ x, y }) => `${x},${y}`).join(' '));

function formatDate(value) {
    const [year, month, day] = value.split('-').map(Number);

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(year, month - 1, day)));
}
</script>

<template>
    <section class="rounded-2xl bg-emerald-50 p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Evolução do peso</p>
                <p class="mt-1 text-sm text-stone-600">Medições registradas ao longo do tempo.</p>
            </div>
            <p v-if="chartPoints.length" class="text-sm font-semibold text-emerald-900">
                {{ chartPoints.length }} {{ chartPoints.length === 1 ? 'medição' : 'medições' }}
            </p>
        </div>

        <div v-if="chartPoints.length" class="mt-4">
            <svg
                viewBox="0 0 640 210"
                role="img"
                :aria-label="`Gráfico de evolução do peso de ${petName}`"
                class="h-52 w-full overflow-visible"
            >
                <line x1="40" y1="174" x2="600" y2="174" stroke="#a7f3d0" stroke-width="2" />
                <polyline
                    v-if="chartPoints.length > 1"
                    :points="chartLine"
                    fill="none"
                    stroke="#047857"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="4"
                />
                <circle
                    v-for="point in chartPoints"
                    :key="point.id"
                    :cx="point.x"
                    :cy="point.y"
                    r="5"
                    fill="#047857"
                >
                    <title>{{ formatDate(point.measured_at) }} · {{ point.weight }} kg</title>
                </circle>
            </svg>
            <p class="text-center text-xs text-stone-500">Peso registrado em kg · datas aparecem no histórico abaixo</p>
        </div>
        <div v-else class="mt-4 rounded-xl border border-dashed border-emerald-200 bg-white/70 px-4 py-6 text-center text-sm text-stone-600">
            Ainda não há medições de peso para exibir.
        </div>
    </section>
</template>
