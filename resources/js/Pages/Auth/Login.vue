<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-700">Que bom ter você de volta</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Entrar no PetLife</h1>
        <p class="mt-2 text-sm text-stone-600">Continue sua jornada ao lado do seu companheiro.</p>
    </div>

    <form class="space-y-5" @submit.prevent="submit">
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium">E-mail</label>
            <input id="email" v-model="form.email" type="email" autocomplete="email" required autofocus
                class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                :aria-invalid="Boolean(form.errors.email)" aria-describedby="email-error">
            <p v-if="form.errors.email" id="email-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.email }}</p>
        </div>

        <div>
            <div class="mb-1.5 flex items-center justify-between gap-3">
                <label for="password" class="text-sm font-medium">Senha</label>
                <Link href="/forgot-password" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">Esqueceu?</Link>
            </div>
            <input id="password" v-model="form.password" type="password" autocomplete="current-password" required
                class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                :aria-invalid="Boolean(form.errors.password)" aria-describedby="password-error">
            <p v-if="form.errors.password" id="password-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.password }}</p>
        </div>

        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input v-model="form.remember" type="checkbox" class="rounded border-stone-300 text-emerald-700 focus:ring-emerald-600">
            Manter minha sessão
        </label>

        <button type="submit" :disabled="form.processing"
            class="w-full rounded-xl bg-emerald-700 px-4 py-3 font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-60">
            {{ form.processing ? 'Entrando...' : 'Entrar' }}
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-600">
        Ainda não tem uma conta?
        <Link href="/register" class="font-semibold text-emerald-700 hover:text-emerald-900">Criar conta</Link>
    </p>
</template>
