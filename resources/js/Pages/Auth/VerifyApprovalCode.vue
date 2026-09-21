<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    code: '',
});

const submit = () => {
    form.post(route('verification.code.store'), {
        onFinish: () => form.reset('code'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Verificar cuenta" />

        <div class="mb-6 text-center">
            <h2 class="text-2xl font-bold text-verde-dark">Verificá tu cuenta</h2>
            <p class="mt-2 text-sm text-stone-600">
                Tu cuenta aún está pendiente de aprobación. Ingresá el código de 6 dígitos que te enviamos por WhatsApp.
            </p>
            <p class="mt-2 text-xs text-stone-500">
                Podés cerrar sesión y volver más tarde. Cuando ingreses de nuevo te pediremos el código para continuar.
            </p>
        </div>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="code" value="Código de aprobación" />

                <TextInput
                    id="code"
                    type="text"
                    inputmode="numeric"
                    maxlength="6"
                    class="mt-1 block w-full text-center text-2xl tracking-[0.5em]"
                    v-model="form.code"
                    required
                    autofocus
                    autocomplete="one-time-code"
                    placeholder="000000"
                />

                <InputError class="mt-2 text-center" :message="form.errors.code" />
            </div>

            <div class="mt-6">
                <PrimaryButton
                    class="w-full justify-center"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Verificar
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-6 text-center text-sm text-stone-600">
            ¿No recibiste el código?
            <Link
                :href="route('verification.code.resend')"
                method="post"
                as="button"
                type="button"
                class="font-semibold text-verde underline hover:text-verde-dark"
                :class="{ 'pointer-events-none opacity-50': form.processing }"
            >
                Solicitar uno nuevo
            </Link>
        </div>
    </GuestLayout>
</template>
