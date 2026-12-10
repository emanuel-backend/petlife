<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <main class="flex min-h-screen items-center justify-center bg-gradient-to-br from-amber-50 via-orange-50 to-emerald-50 px-4 py-10 text-stone-800">
        <section class="w-full max-w-2xl rounded-3xl border border-white/80 bg-white/90 p-8 text-center shadow-xl shadow-emerald-900/5 sm:p-12">
            <p class="text-5xl" aria-hidden="true">🐾</p>
            <p class="mt-5 text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">Pequenos passos, grandes aventuras</p>
            <h1 class="mt-3 text-4xl font-bold tracking-tight sm:text-5xl">Sua jornada PetLife começa aqui.</h1>
            <p class="mx-auto mt-5 max-w-lg leading-7 text-stone-600">
                Cuide de você, conquiste seus objetivos e, em breve, cresça junto com seu mascote.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <Link href="/register" class="rounded-xl bg-emerald-700 px-6 py-3 font-semibold text-white transition hover:bg-emerald-800">
                    Criar minha conta
                </Link>
                <Link href="/login" class="rounded-xl border border-stone-300 px-6 py-3 font-semibold text-stone-700 transition hover:bg-stone-50">
                    Já tenho uma conta
                </Link>
            </div>
        </section>
    </main>
</template>
