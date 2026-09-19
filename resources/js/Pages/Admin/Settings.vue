<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({
    whatsapp_code: String,
    whatsapp_number: String,
    store_name: String,
    currency: Object,
    countries: {
        type: Array,
        default: () => [],
    },
});

const COUNTRIES = Array.isArray(props.countries) ? props.countries : [];

const known = COUNTRIES.some((c) => c.code === props.whatsapp_code);
const country = ref(known ? props.whatsapp_code : 'custom');
const customCode = ref(known ? '' : props.whatsapp_code);

const form = useForm({
    whatsapp_code: props.whatsapp_code,
    whatsapp_number: props.whatsapp_number,
    store_name: props.store_name || '',
});

function save() {
    form.whatsapp_code = country.value === 'custom' ? customCode.value.trim() : country.value;
    form.patch(route('admin.settings.update'));
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-2xl px-4 py-8">
            <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>
            <h1 class="mt-1 text-3xl font-black">Configuración</h1>
            <p class="mt-1 text-sm text-stone-500">Datos de tu tienda y contacto.</p>

            <form @submit.prevent="save" class="mt-8 space-y-6 rounded-2xl border border-stone-200 bg-ivory p-6">
                <div>
                    <label class="block text-sm font-bold text-stone-700">Número de WhatsApp</label>
                    <p class="mt-0.5 text-xs text-stone-500">Elegí el país (código) y poné solo tu número, sin el código. Se usa en los botones de contacto (wa.me).</p>
                    <div class="mt-2 flex gap-2">
                        <label class="w-48">
                            <span class="mb-1 block text-[11px] font-semibold uppercase text-stone-400">País</span>
                            <select v-model="country" class="w-full rounded-xl border-stone-300 bg-ivory">
                                <option v-for="c in COUNTRIES" :key="c.code" :value="c.code">{{ c.name }} ({{ c.code }})</option>
                                <option value="custom">Otro…</option>
                            </select>
                        </label>
                        <label class="flex-1">
                            <span class="mb-1 block text-[11px] font-semibold uppercase text-stone-400">Número</span>
                            <input v-model="form.whatsapp_number" type="tel" inputmode="tel" placeholder="63951262"
                                   class="w-full rounded-xl border-stone-300 bg-ivory" />
                        </label>
                    </div>
                    <div v-if="country === 'custom'" class="mt-2">
                        <label class="block text-[11px] font-semibold uppercase text-stone-400">Código de país (ej: +593)</label>
                        <input v-model="customCode" type="tel" inputmode="tel" placeholder="+593"
                               class="mt-1 w-full max-w-48 rounded-xl border-stone-300 bg-ivory" />
                    </div>
                    <p v-if="form.errors.whatsapp_code || form.errors.whatsapp_number"
                       class="mt-1 text-sm text-red-600">{{ form.errors.whatsapp_code || form.errors.whatsapp_number }}</p>
                </div>

                <div>
                    <label class="block text-sm font-bold text-stone-700">Nombre de la tienda</label>
                    <p class="mt-0.5 text-xs text-stone-500">Se usa en mensajes y en el reporte.</p>
                    <input v-model="form.store_name" type="text" maxlength="60"
                           class="mt-2 w-full rounded-xl border-stone-300 bg-ivory" />
                    <p v-if="form.errors.store_name" class="mt-1 text-sm text-red-600">{{ form.errors.store_name }}</p>
                </div>

                <div>
                    <label class="block text-sm font-bold text-stone-700">Moneda</label>
                    <p class="mt-0.5 text-xs text-stone-500">
                        Se usa en toda la tienda. Configurada: <strong>{{ currency?.code ?? 'BOB' }}</strong>
                        ({{ currency?.symbol ?? 'Bs' }} · {{ currency?.locale ?? 'es-BO' }}).
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <span v-if="form.recentlySuccessful" class="text-sm font-semibold text-green-600">Guardado.</span>
                    <button type="submit" :disabled="form.processing"
                            class="rounded-full bg-verde px-6 py-2.5 font-semibold text-ivory hover:bg-verde-dark disabled:opacity-50">
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </StoreLayout>
</template>