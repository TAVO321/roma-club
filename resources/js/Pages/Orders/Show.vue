<script setup>
import { Link } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { useOrderStatuses } from '../../composables/useOrderStatuses.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { formatCartLines, waLink } from '../../composables/useWhatsApp';
import AppIcon from '../../Components/AppIcon.vue';

const props = defineProps({ order: Object });

const { money } = useMoney();

const { statusEs, statusClass } = useOrderStatuses();

function consultar() {
    const items = formatCartLines(props.order.items, (it) => money(it.qty * it.price));
    return waLink(`Hola ROM'A CLUB! Mi apartado es ${props.order.code} (${statusEs(props.order.status)}):\n${items}\n\nTotal: ${money(props.order.total)}`);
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
                    <span class="rounded-full px-3 py-1 text-sm font-bold" :class="statusClass(order.status)">{{ statusEs(order.status) }}</span>
                </div>

                <p v-if="order.expires_at" class="mt-3 rounded-lg bg-amber-50 p-3 text-sm font-semibold text-amber-800">
                    Apartado válido hasta el {{ new Date(order.expires_at).toLocaleString('es-ES') }}
                </p>
                <p v-if="order.notes" class="mt-3 break-words text-sm text-stone-600">{{ order.notes }}</p>

                <div class="mt-6 divide-y divide-stone-200">
                    <div v-for="it in order.items" :key="it.id" class="flex items-center gap-4 py-3">
                        <img :src="it.image_webp || it.image" :alt="it.product_name" loading="lazy" decoding="async" class="h-16 w-16 rounded-xl bg-stone-100 object-cover" />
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
                    <AppIcon name="whatsapp" filled />
                    Consultar por WhatsApp
                </a>
            </div>
        </div>
    </StoreLayout>
</template>