<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const page = usePage();
const form = useForm({});

function resend() {
    form.post('/email/verification-notification');
}
</script>

<template>
    <div class="mb-7">
        <p class="text-4xl" aria-hidden="true">📬</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">Confirme seu e-mail</h1>
        <p class="mt-2 text-sm leading-6 text-stone-600">
            Enviamos um link de confirmação. Você já pode conhecer o PetLife; confirme seu endereço quando puder.
        </p>
    </div>

    <p v-if="page.props.status === 'verification-link-sent'" role="status" class="mb-5 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">
        Um novo link de confirmação foi enviado.
    </p>

    <form @submit.prevent="resend">
        <button type="submit" :disabled="form.processing"
            class="w-full rounded-xl bg-emerald-700 px-4 py-3 font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-60">
            {{ form.processing ? 'Enviando...' : 'Reenviar e-mail de confirmação' }}
        </button>
    </form>

    <Link href="/dashboard" class="mt-5 block text-center text-sm font-semibold text-emerald-700 hover:text-emerald-900">
        Continuar para o PetLife
    </Link>
</template>
