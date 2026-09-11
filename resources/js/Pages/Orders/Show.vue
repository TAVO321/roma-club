<script setup>
import { Link } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { waLink } from '../../composables/useWhatsApp';

const props = defineProps({ order: Object });

const { money } = useMoney();

const STATUS_ES = {
    apartado: 'Apartado', confirmado: 'Confirmado', enviado: 'Enviado',
    entregado: 'Entregado', cancelado: 'Cancelado', expirado: 'Expirado',
};

function consultar() {
    const items = props.order.items.map(it => `- ${it.product_name}${it.size ? ` (medida ${it.size})` : ''} x${it.qty} — ${money(it.qty * it.price)}`).join('\n');
    return waLink(`Hola Roma Club! Mi apartado es ${props.order.code} (${STATUS_ES[props.order.status] ?? props.order.status}):\n${items}\n\nTotal: ${money(props.order.total)}`);
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-3xl px-4 py-10">
            <Link :href="route('orders.mine')" class="text-sm font-medium text-stone-500 hover:text-ink">← Mis apartados</Link>

            <div class="mt-4 rounded-2xl border border-stone-200 bg-ivory p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 class="text-3xl font-black tracking-tight">{{ order.code }}</h1>
                        <p class="text-sm text-stone-500">{{ new Date(order.created_at).toLocaleString('es-ES') }}</p>
                    </div>
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-bold text-amber-700">{{ STATUS_ES[order.status] ?? order.status }}</span>
                </div>

                <p v-if="order.expires_at" class="mt-3 rounded-lg bg-amber-50 p-3 text-sm font-semibold text-amber-800">
                    Apartado válido hasta el {{ new Date(order.expires_at).toLocaleString('es-ES') }}
                </p>
                <p v-if="order.notes" class="mt-3 text-sm text-stone-600">{{ order.notes }}</p>

                <div class="mt-6 divide-y divide-stone-200">
                    <div v-for="it in order.items" :key="it.id" class="flex items-center gap-4 py-3">
                        <img :src="it.image" :alt="it.product_name" class="h-16 w-16 rounded-xl bg-stone-100 object-cover" />
                        <div class="flex-1">
                            <p class="font-bold">{{ it.product_name }}</p>
                            <p class="text-xs text-stone-500">{{ it.brand }}{{ it.size ? ` · Medida ${it.size}` : '' }} · {{ it.qty }} × {{ money(it.price) }}</p>
                        </div>
                        <p class="font-black">{{ money(it.qty * it.price) }}</p>
                    </div>
                </div>

                <div class="mt-4 flex justify-between border-t border-stone-200 pt-4 text-xl font-black">
                    <span>Total</span>
                    <span>{{ money(order.total) }}</span>
                </div>

                <a :href="consultar()" target="_blank" rel="noopener"
                   class="mt-6 flex items-center justify-center gap-2 rounded-full bg-green-600 py-3 font-bold text-ivory transition hover:bg-green-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 2.1.55 4.05 1.6 5.82L2.04 22l4.44-1.63a9.86 9.86 0 0 0 5.56 1.7h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm4.52 11.99c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.13-.16.24-.63.8-.77.97-.14.16-.29.18-.54.06-.25-.13-1.05-.39-2-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.13-.56-1.35-.77-1.84-.2-.48-.4-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.28z"/>
                    </svg>
                    Consultar por WhatsApp
                </a>
            </div>
        </div>
    </StoreLayout>
</template>