<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const props = defineProps({
    email: { type: String, default: '' },
    token: { type: String, required: true },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-700">Quase lá</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Criar nova senha</h1>
        <p class="mt-2 text-sm text-stone-600">Escolha uma senha segura para sua conta.</p>
    </div>

    <form class="space-y-4" @submit.prevent="submit">
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium">E-mail</label>
            <input id="email" v-model="form.email" type="email" autocomplete="email" required
                class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                :aria-invalid="Boolean(form.errors.email)" aria-describedby="email-error">
            <p v-if="form.errors.email" id="email-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.email }}</p>
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium">Nova senha</label>
            <input id="password" v-model="form.password" type="password" autocomplete="new-password" required
                class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                :aria-invalid="Boolean(form.errors.password)" aria-describedby="password-error">
            <p v-if="form.errors.password" id="password-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.password }}</p>
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-sm font-medium">Confirmar nova senha</label>
            <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" required
                class="w-full rounded-xl border border-stone-300 px-4 py-3 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                :aria-invalid="Boolean(form.errors.password_confirmation)" aria-describedby="password-confirmation-error">
            <p v-if="form.errors.password_confirmation" id="password-confirmation-error" class="mt-1.5 text-sm text-red-700">{{ form.errors.password_confirmation }}</p>
        </div>

        <button type="submit" :disabled="form.processing"
            class="w-full rounded-xl bg-emerald-700 px-4 py-3 font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-60">
            {{ form.processing ? 'Salvando...' : 'Redefinir senha' }}
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-600">
        <Link href="/login" class="font-semibold text-emerald-700 hover:text-emerald-900">Voltar ao login</Link>
    </p>
</template>
