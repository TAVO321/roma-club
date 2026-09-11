<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({
    whatsapp_number: String,
    store_name: String,
});

const form = useForm({
    whatsapp_number: props.whatsapp_number,
    store_name: props.store_name || '',
});

function save() {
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
                    <p class="mt-0.5 text-xs text-stone-500">Con código de país. Se usa en todos los botones de contacto (wa.me).</p>
                    <input v-model="form.whatsapp_number" type="tel" inputmode="tel" placeholder="+59163951262"
                           class="mt-2 w-full rounded-xl border-stone-300 bg-ivory" />
                    <p v-if="form.errors.whatsapp_number" class="mt-1 text-sm text-red-600">{{ form.errors.whatsapp_number }}</p>
                </div>

                <div>
                    <label class="block text-sm font-bold text-stone-700">Nombre de la tienda</label>
                    <p class="mt-0.5 text-xs text-stone-500">Se usa en mensajes y en el reporte.</p>
                    <input v-model="form.store_name" type="text" maxlength="60"
                           class="mt-2 w-full rounded-xl border-stone-300 bg-ivory" />
                    <p v-if="form.errors.store_name" class="mt-1 text-sm text-red-600">{{ form.errors.store_name }}</p>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <span v-if="form.recentlySuccessful" class="text-sm font-semibold text-green-600">Guardado.</span>
                    <button type="submit" :disabled="form.processing"
                            class="rounded-full bg-bordeaux px-6 py-2.5 font-semibold text-ivory hover:bg-bordeaux-dark disabled:opacity-50">
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </StoreLayout>
</template>