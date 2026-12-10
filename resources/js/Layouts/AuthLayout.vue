<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <main class="flex min-h-screen items-center justify-center bg-gradient-to-br from-amber-50 via-orange-50 to-emerald-50 px-4 py-10 text-stone-800">
        <div class="w-full max-w-md">
            <Link href="/" class="mb-7 flex items-center justify-center gap-2 text-2xl font-bold tracking-tight text-emerald-800">
                <span aria-hidden="true" class="text-3xl">🐾</span>
                <span>PetLife</span>
            </Link>

            <section class="rounded-3xl border border-white/80 bg-white/90 p-7 shadow-xl shadow-emerald-900/5 sm:p-9">
                <slot />
            </section>

            <p class="mt-6 text-center text-sm text-stone-500">
                Pequenos passos, grandes aventuras.
            </p>
        </div>
    </main>
</template>
