<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { waLink } from '../../composables/useWhatsApp';

const props = defineProps({
    status: {
        type: String,
    },
    rememberedEmail: {
        type: String,
        default: '',
    },
    rememberMe: {
        type: Boolean,
        default: false,
    },
});

const form = useForm({
    email: props.rememberedEmail ?? '',
    password: '',
    remember: props.rememberMe,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Iniciar sesión" />

        <div v-if="status" class="mb-4 text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Correo electrónico" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-4">
                <InputLabel for="password" value="Contraseña" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-1 block w-full"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-4 block">
                <label class="flex items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="ms-2 text-sm text-gray-600"
                        >Recordarme</span
                    >
                </label>
            </div>

            <div class="mt-4 flex items-center justify-end">
                <PrimaryButton
                    class="ms-4"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Iniciar sesión
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-6 rounded-xl border border-verde/30 bg-verde/5 p-4 text-sm text-verde-dark">
            <p class="font-semibold">¿Problemas con tu cuenta?</p>
            <p class="mt-1 text-stone-600">Si olvidaste tus credenciales o no podés iniciar sesión, escribinos y te ayudamos a recuperar tu cuenta.</p>
            <a :href="waLink('¡Hola! Necesito ayuda para recuperar mi cuenta en ROM\'A CLUB.')"
               target="_blank" rel="noopener"
               class="mt-3 inline-flex items-center gap-2 rounded-full bg-verde px-5 py-2 font-bold text-ivory transition hover:bg-verde-dark">
                Contactanos por WhatsApp
            </a>
        </div>
    </GuestLayout>
</template>