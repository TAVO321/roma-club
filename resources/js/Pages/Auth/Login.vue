<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PhoneInput from '@/Components/PhoneInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useCountrySelector } from '../../composables/useCountrySelector';
import { waLink } from '../../composables/useWhatsApp';

const props = defineProps({
    status: {
        type: String,
    },
    rememberedLogin: {
        type: String,
        default: '',
    },
    rememberMe: {
        type: Boolean,
        default: false,
    },
    countries: {
        type: Array,
        default: () => [],
    },
    defaultCountryCode: {
        type: String,
        default: '',
    },
});

const rememberedLogin = (props.rememberedLogin ?? '').toString();
const rememberedIsEmail = rememberedLogin.includes('@');

const { COUNTRIES, country, parseRememberedPhone } = useCountrySelector({
    ...props,
    defaultCountryCode: rememberedIsEmail ? props.defaultCountryCode : '',
});

const rememberedPhone = rememberedIsEmail
    ? { countryCode: '', phoneNumber: '' }
    : parseRememberedPhone(rememberedLogin);

if (!rememberedIsEmail && rememberedPhone.countryCode) {
    country.value = rememberedPhone.countryCode;
}

const mode = ref(rememberedIsEmail ? 'email' : 'phone');

const form = useForm({
    mode: mode.value,
    email: rememberedIsEmail ? rememberedLogin : '',
    country_code: mode.value === 'phone' ? country.value : '',
    phone_number: rememberedPhone.phoneNumber,
    password: '',
    remember: props.rememberMe,
});

watch(mode, (value) => {
    form.mode = value;
    if (value === 'email') {
        form.country_code = '';
        form.phone_number = '';
    } else {
        form.country_code = country.value;
        form.email = '';
    }
});

watch(country, (value) => {
    if (mode.value === 'phone') {
        form.country_code = value;
    }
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
            <div class="mb-2 grid grid-cols-2 gap-2 rounded-xl bg-stone-100 p-1">
                <button
                    type="button"
                    @click="mode = 'email'"
                    :class="mode === 'email' ? 'bg-white text-verde-dark shadow-sm' : 'text-stone-500 hover:text-stone-700'"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition"
                >
                    Correo electrónico
                </button>
                <button
                    type="button"
                    @click="mode = 'phone'"
                    :class="mode === 'phone' ? 'bg-white text-verde-dark shadow-sm' : 'text-stone-500 hover:text-stone-700'"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition"
                >
                    Número de teléfono
                </button>
            </div>
            <p class="mb-6 text-center text-xs text-stone-500">
                Elegí cómo querés iniciar sesión. Los clientes usan teléfono; los administradores usan correo.
            </p>

            <div v-if="mode === 'email'">
                <InputLabel for="email" value="Correo electrónico" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="admin@roma.club"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-else>
                <PhoneInput
                    :countries="COUNTRIES"
                    v-model:country-code="country"
                    v-model:phone-number="form.phone_number"
                    :country-code-error="form.errors.country_code"
                    :phone-number-error="form.errors.phone_number"
                    required
                    autofocus
                />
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