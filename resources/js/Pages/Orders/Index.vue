<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { useOrderStatuses } from '../../composables/useOrderStatuses.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { formatCartLines, waLink } from '../../composables/useWhatsApp';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import { useFestivity } from '../../composables/useFestivity.js';

const props = defineProps({ orders: Array });

const { money } = useMoney();
const { active } = useFestivity();

const { statusEs, statusClass } = useOrderStatuses();

const cancelTarget = ref(null);

function isActive(o) {
    return o.status === 'apartado' && (!o.expires_at || new Date(o.expires_at) > new Date());
}
function askCancel(o) {
    cancelTarget.value = o;
}
function doCancel() {
    const id = cancelTarget.value?.id;
    cancelTarget.value = null;
    if (id) {
        router.delete(route('orders.cancel', id), { preserveScroll: true });
    }
}

function contactar(o) {
    const items = formatCartLines(o.items);
    return waLink(`Hola ROM'A CLUB! Mi apartado es ${o.code}. Quiero coordinar la compra o prueba de el/los artículo/s:\n${items}`);
}
</script>

<template>
    <StoreLayout>
        <div class="min-h-screen" :class="{ 'hween-difuso': active }">
        <div class="mx-auto max-w-4xl px-4 py-10">
            <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Reservas en 48 h</p>
            <h1 class="mb-8 text-4xl font-black tracking-tight" :class="{ 'text-ivory': active }">
                Mis apartados
            </h1>

            <div v-if="orders.length === 0" class="rounded-2xl border border-stone-200 bg-ivory py-20 text-center shadow-sm">
                <p class="text-lg font-bold">Todavía no apartaste artículos</p>
                <p class="mt-1 text-sm text-stone-500">Mirá el catálogo y apartá los que querés sin pagar.</p>
                <Link :href="route('products.index')" class="mt-4 inline-block rounded-full bg-ink px-6 py-3 font-bold text-ivory transition hover:bg-verde-dark">Ver catálogo</Link>
            </div>

            <div v-else class="space-y-4">
                <div v-for="o in orders" :key="o.id" class="rounded-2xl border border-stone-200 bg-ivory p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-black">{{ o.code }}</p>
                            <p class="text-xs text-stone-500">{{ new Date(o.created_at).toLocaleString('es-ES') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-3 py-1 text-xs font-bold" :class="statusClass(o.status)">{{ statusEs(o.status) }}</span>
                            <div class="text-right">
                                <p v-if="o.discount > 0" class="text-xs text-stone-400 line-through">{{ money(Number(o.total) + Number(o.discount)) }}</p>
                                <p class="font-black" :class="o.discount > 0 ? 'text-emerald-600' : ''">{{ money(o.total) }}</p>
                            </div>
                        </div>
                    </div>

                    <p v-if="o.coupon_code" class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-bone px-3 py-1 text-xs font-semibold text-stone-600">
                        <span class="text-verde">✓</span> Cupón {{ o.coupon_code }} aplicado (−{{ money(o.discount) }})
                    </p>

                    <div class="mt-3 flex flex-wrap gap-3">
                        <div v-for="it in o.items" :key="it.id" class="flex items-center gap-3 rounded-xl border border-stone-200 p-2 pr-4">
                            <img :src="it.image_webp || it.image" :alt="it.product_name" loading="lazy" decoding="async" class="h-12 w-12 rounded-lg bg-stone-100 object-cover" />
                            <div class="text-sm">
                                <p class="font-bold">{{ it.product_name }} <span class="text-stone-400">×{{ it.qty }}</span></p>
                                <p class="text-xs text-stone-500">{{ it.brand }}{{ it.size ? ` · Medida ${it.size}` : '' }}</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="isActive(o)" class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-50 p-3 text-sm">
                        <p class="font-semibold text-amber-800">Vence el {{ new Date(o.expires_at).toLocaleString('es-ES') }}</p>
                        <div class="flex gap-2">
                            <a :href="contactar(o)" target="_blank" rel="noopener" class="rounded-full border border-green-500 px-4 py-1.5 font-semibold text-green-700 transition hover:bg-green-50">Coordinar compra o prueba</a>
                            <Link :href="route('orders.show', o.id)" class="rounded-full border border-amber-500 px-4 py-1.5 font-semibold text-amber-700 transition hover:bg-amber-50">Ver detalle</Link>
                            <button @click="askCancel(o)" class="rounded-full border border-verde px-4 py-1.5 font-semibold text-verde transition hover:bg-verde/5" aria-label="Cancelar apartado {{ o.code }}">Cancelar apartado</button>
                        </div>
                    </div>
                    <Link v-else :href="route('orders.show', o.id)" class="mt-4 inline-block text-sm font-medium text-stone-500 hover:text-ink">Ver detalle →</Link>
                </div>
            </div>
        </div>
        </div>

        <ConfirmDialog
            :open="!!cancelTarget"
            title="Cancelar apartado"
            :message="cancelTarget ? `¿Cancelar el apartado ${cancelTarget.code}? Se libera el stock.` : ''"
            confirm-text="Sí, cancelar"
            @confirm="doCancel"
            @cancel="cancelTarget = null" />
    </StoreLayout>
</template>