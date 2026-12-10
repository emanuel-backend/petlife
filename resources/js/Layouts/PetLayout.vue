<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';

defineProps({
    title: { type: String, required: true },
});

const page = usePage();

function logout() {
    router.post('/logout');
}
</script>

<template>
    <Head :title="`${title} | PetLife`" />
    <main class="min-h-screen bg-gradient-to-br from-amber-50 via-orange-50 to-emerald-50 px-4 py-8 text-stone-800 sm:py-12">
        <div class="mx-auto max-w-5xl">
            <header class="mb-8 flex flex-wrap items-center justify-between gap-4">
                <Link href="/dashboard" class="flex items-center gap-2 text-xl font-bold text-emerald-800">
                    <span aria-hidden="true" class="text-2xl">🐾</span> PetLife
                </Link>
                <nav class="flex w-full flex-wrap items-center gap-x-4 gap-y-2 text-sm font-medium sm:w-auto sm:justify-end">
                    <Link href="/dashboard" class="text-stone-600 hover:text-emerald-800">Início</Link>
                    <Link href="/pets" class="text-stone-600 hover:text-emerald-800">Meus pets</Link>
                    <Link href="/tasks" class="text-stone-600 hover:text-emerald-800">Tarefas</Link>
                    <Link href="/task-progress" class="text-stone-600 hover:text-emerald-800">Progresso</Link>
                    <button type="button" class="text-stone-600 hover:text-emerald-800" @click="logout">Sair</button>
                </nav>
            </header>

            <p v-if="page.props.status" role="status" class="mb-5 rounded-xl bg-emerald-100 px-4 py-3 text-sm text-emerald-900">
                {{ page.props.status }}
            </p>

            <slot />
        </div>
    </main>
</template>
