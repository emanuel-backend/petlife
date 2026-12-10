<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const props = defineProps({
    user: { type: Object, required: true },
});

const page = usePage();
const form = useForm({
    name: props.user.name,
    email: props.user.email,
});

function submit() {
    form.put('/profile');
}
</script>

<template>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-700">Sua conta</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Perfil</h1>
        <p class="mt-2 text-sm text-stone-600">Mantenha suas informações atualizadas.</p>
    </div>

    <p v-if="page.props.status === 'profile-updated'" role="status" class="mb-5 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">
        Perfil atualizado.
    </p>
    <p v-if="!user.email_verified_at" class="mb-5 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
        Seu e-mail ainda não foi confirmado.
        <Link href="/email/verify" class="font-semibold underline">Confirmar agora</Link>
    </p>

    <form class="space-y-5" @submit.prevent="submit">
        <div>
            <label for="name" class="mb-1.5 block text-sm font-medium">Nome</label>
            <input id="name" v-model="form.name" type="text" autocomplete="name" required
                class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                :aria-invalid="Boolean(form.errors.name)" aria-describedby="name-error">
            <p v-if="form.errors.name" id="name-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.name }}</p>
        </div>

        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium">E-mail</label>
            <input id="email" v-model="form.email" type="email" autocomplete="email" required
                class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                :aria-invalid="Boolean(form.errors.email)" aria-describedby="email-error">
            <p v-if="form.errors.email" id="email-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.email }}</p>
        </div>

        <div class="flex items-center justify-between gap-3">
            <Link href="/dashboard" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">Voltar</Link>
            <button type="submit" :disabled="form.processing"
                class="rounded-xl bg-emerald-700 px-5 py-3 font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-60">
                {{ form.processing ? 'Salvando...' : 'Salvar alterações' }}
            </button>
        </div>
    </form>
</template>
