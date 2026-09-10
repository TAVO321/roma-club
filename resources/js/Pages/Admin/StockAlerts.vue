<script setup>
import { router } from '@inertiajs/vue3';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { waLink } from '../../composables/useWhatsApp';

const props = defineProps({
    alerts: Object,
});

function notify(a) {
    router.patch(route('admin.stock-alerts.notify', a.id), {}, { preserveScroll: true });
}

function contact(a) {
    const msg = `Hola! Te avisamos que la talla ${a.size} de «${a.product}» ya está disponible en Roma Club.`;
    return waLink(msg, a.whatsapp);
}

function fmt(d) {
    if (!d) return '';
    return new Date(d).toLocaleString('es-ES', { dateStyle: 'short', timeStyle: 'short' });
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
            <h1 class="text-2xl font-bold">Avisos de stock</h1>
            <p class="mt-1 text-sm text-stone-500">Clientes que pidieron que les avisemos cuando una talla vuelva a estar disponible.</p>

            <div class="mt-6 grid gap-4 md:grid-cols-2">
                <div v-for="a in alerts.data" :key="a.id" class="rounded-2xl border border-stone-200 bg-ivory p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold">
                                <a v-if="a.slug" :href="route('products.show', a.slug)" target="_blank" class="hover:text-bordeaux">{{ a.product }}</a>
                                <span v-else>{{ a.product }}</span>
                            </p>
                            <p class="mt-1 text-sm text-stone-500">Talla <b class="text-stone-600">{{ a.size }}</b></p>
                        </div>
                        <span :class="a.status === 'notificado' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-600/20 text-amber-400'"
                              class="rounded-full px-3 py-1 text-xs font-bold whitespace-nowrap">
                            {{ a.status === 'notificado' ? 'Notificado' : 'Pendiente' }}
                        </span>
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-2">
                        <div class="text-left">
                            <template v-if="a.whatsapp">
                                <a :href="contact(a)" target="_blank" rel="noopener" class="text-sm text-emerald-600 hover:underline">{{ a.whatsapp }}</a>
                            </template>
                            <span v-else class="text-sm text-stone-600">Sin contacto</span>
                            <p class="mt-0.5 text-xs text-stone-600">{{ fmt(a.created_at) }}</p>
                        </div>
                        <div v-if="a.status !== 'notificado'" class="flex gap-2">
                            <a :href="contact(a)" target="_blank" rel="noopener"
                               class="rounded-lg border border-emerald-600/50 px-3 py-1.5 text-xs font-bold text-emerald-600 hover:bg-emerald-600/10">
                                Contactar
                            </a>
                            <button @click="notify(a)" class="rounded-lg bg-stone-200 px-3 py-1.5 text-xs font-bold hover:bg-stone-600">Marcar hecho</button>
                        </div>
                        <span v-else class="text-xs text-stone-600">✓ avisado</span>
                    </div>
                </div>
            </div>

            <p v-if="!alerts.data.length" class="mt-10 text-center text-sm text-stone-500">No hay avisos de stock todavía.</p>
        </div>
    </StoreLayout>
</template>