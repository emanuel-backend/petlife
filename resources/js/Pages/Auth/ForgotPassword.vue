<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const page = usePage();
const form = useForm({ email: '' });

function submit() {
    form.post('/forgot-password');
}
</script>

<template>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-700">Estamos aqui para ajudar</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Recuperar senha</h1>
        <p class="mt-2 text-sm text-stone-600">Informe seu e-mail para receber um link de redefinição.</p>
    </div>

    <p v-if="page.props.status" role="status" class="mb-5 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">
        Se o endereço estiver cadastrado, enviaremos as instruções para redefinir sua senha.
    </p>

    <form class="space-y-5" @submit.prevent="submit">
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium">E-mail</label>
            <input id="email" v-model="form.email" type="email" autocomplete="email" required autofocus
                class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                :aria-invalid="Boolean(form.errors.email)" aria-describedby="email-error">
            <p v-if="form.errors.email" id="email-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.email }}</p>
        </div>

        <button type="submit" :disabled="form.processing"
            class="w-full rounded-xl bg-emerald-700 px-4 py-3 font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-60">
            {{ form.processing ? 'Enviando...' : 'Enviar link de recuperação' }}
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-600">
        <Link href="/login" class="font-semibold text-emerald-700 hover:text-emerald-900">Voltar ao login</Link>
    </p>
</template>
