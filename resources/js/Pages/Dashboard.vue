<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = page.props.auth.user;

function logout() {
    router.post('/logout');
}
</script>

<template>
    <main class="min-h-screen bg-gradient-to-br from-amber-50 via-orange-50 to-emerald-50 px-4 py-10 text-stone-800">
        <section class="mx-auto max-w-3xl rounded-3xl border border-white/80 bg-white/90 p-7 shadow-xl shadow-emerald-900/5 sm:p-10">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-700">🐾 PetLife</p>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight">Olá, {{ user.name }}!</h1>
                    <p class="mt-2 text-stone-600">Sua próxima aventura começa com um pequeno passo.</p>
                </div>
                <button type="button" class="rounded-xl border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50" @click="logout">
                    Sair
                </button>
            </div>

            <p v-if="!user.email_verified_at" class="mt-7 rounded-2xl bg-amber-50 p-4 text-sm leading-6 text-amber-950">
                Você pode continuar explorando. Confirme seu e-mail para manter sua conta protegida.
                <Link href="/email/verify" class="ml-1 font-semibold underline">Verificar e-mail</Link>
            </p>

            <div class="mt-8 rounded-2xl bg-emerald-50 p-6">
                <p class="text-3xl" aria-hidden="true">🐾</p>
                <h2 class="mt-3 text-xl font-semibold">Cuide dos seus companheiros</h2>
                <p class="mt-2 text-sm leading-6 text-stone-600">
                    Cadastre e organize as informações dos seus pets em um só lugar.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <Link href="/pets" class="inline-flex rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
                        Meus pets
                    </Link>
                    <Link href="/pets/create" class="inline-flex rounded-xl border border-emerald-700 px-4 py-2.5 text-sm font-semibold text-emerald-800 hover:bg-emerald-100">
                        Cadastrar pet
                    </Link>
                    <Link href="/tasks" class="inline-flex rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-white">
                        Organizar tarefas
                    </Link>
                    <Link href="/task-progress" class="inline-flex rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-white">
                        Progresso
                    </Link>
                    <Link href="/profile" class="inline-flex rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-white">
                        Gerenciar perfil
                    </Link>
                </div>
            </div>
        </section>
    </main>
</template>
