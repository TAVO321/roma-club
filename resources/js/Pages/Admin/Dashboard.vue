<script setup>
import { Link } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { waLink } from '../../composables/useWhatsApp';

const { money, moneyK } = useMoney();

const props = defineProps({
    stats: Object,
    recentOrders: Array,
    lowStock: Array,
    pendingAlerts: Array,
    expiradosAhora: Number,
});

const STATUS_ES = {
    apartado: 'Apartado', confirmado: 'Confirmado', enviado: 'Enviado',
    entregado: 'Entregado', cancelado: 'Cancelado', expirado: 'Expirado',
};

function totalStock(p) { return Object.values(p.sizes ?? {}).reduce((a, b) => a + Number(b), 0); }
function contactAlert(a) {
    return waLink(`Hola! Te avisamos que la talla ${a.size} de «${a.product}» ya está disponible en Roma Club.`, a.whatsapp);
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-3xl font-black">Panel de administración</h1>
                <Link :href="route('products.index')" class="text-sm text-stone-500 hover:text-ink">Ver tienda →</Link>
            </div>

            <p v-if="expiradosAhora > 0" class="mt-4 rounded-2xl border border-amber-600/40 bg-amber-600/10 px-4 py-3 text-sm text-amber-700">
                Se expiraron automáticamente {{ expiradosAhora }} apartado(s) vencido(s) y se liberó su stock.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                <div class="rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs text-stone-500">Productos totales</p>
                    <p class="mt-1 text-3xl font-black">{{ stats.products }}</p>
                    <p class="text-xs text-green-400">{{ stats.active }} activos</p>
                </div>
                <div class="rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs text-stone-500">Apartados activos</p>
                    <p class="mt-1 text-3xl font-black text-amber-700">{{ stats.apartadosActivos }}</p>
                    <p class="text-xs text-stone-500">{{ stats.apartados }} totales</p>
                </div>
                <div class="rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs text-stone-500">Pedidos (total)</p>
                    <p class="mt-1 text-3xl font-black">{{ stats.ordersTotal }}</p>
                    <p class="text-xs text-stone-500">apartados + confirmados</p>
                </div>
                <div class="rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs text-stone-500">Confirmado/entregado</p>
                    <p class="mt-1 text-3xl font-black text-bordeaux">{{ moneyK(stats.revenue) }}</p>
                    <p class="text-xs text-stone-500">sin pagos online</p>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-3 gap-4 md:grid-cols-3">
                <Link :href="route('admin.stock-alerts')" class="rounded-2xl border p-4" :class="stats.pendingAlerts ? 'border-amber-600/40 bg-amber-600/10' : 'border-stone-200 bg-ivory'">
                    <p class="text-xs text-stone-500">Avisos de stock pendientes</p>
                    <p class="mt-1 text-2xl font-black" :class="stats.pendingAlerts ? 'text-amber-700' : ''">{{ stats.pendingAlerts }}</p>
                </Link>
                <Link :href="route('admin.reviews')" class="rounded-2xl border p-4" :class="stats.pendingReviews ? 'border-sky-600/40 bg-sky-600/10' : 'border-stone-200 bg-ivory'">
                    <p class="text-xs text-stone-500">Reseñas por moderar</p>
                    <p class="mt-1 text-2xl font-black" :class="stats.pendingReviews ? 'text-sky-300' : ''">{{ stats.pendingReviews }}</p>
                </Link>
                <Link :href="route('admin.coupons')" class="rounded-2xl border p-4" :class="stats.activeCoupons ? 'border-emerald-600/40 bg-emerald-600/10' : 'border-stone-200 bg-ivory'">
                    <p class="text-xs text-stone-500">Cupones activos</p>
                    <p class="mt-1 text-2xl font-black" :class="stats.activeCoupons ? 'text-emerald-700' : ''">{{ stats.activeCoupons }}</p>
                </Link>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <Link :href="route('admin.products')" class="rounded-full bg-bordeaux px-5 py-2.5 font-semibold hover:bg-bordeaux-dark">Productos</Link>
                <Link :href="route('admin.orders')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Apartados y pedidos</Link>
                <Link :href="route('admin.coupons')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Cupones</Link>
                <Link :href="route('admin.stock-alerts')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Avisos de stock</Link>
                <Link :href="route('admin.reviews')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Reseñas</Link>
                <Link :href="route('admin.products.create')" class="rounded-full border border-green-600/50 px-5 py-2.5 font-semibold text-green-400 hover:bg-green-600/10">+ Nuevo producto</Link>
            </div>

            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                <section>
                    <h2 class="mb-3 text-lg font-bold">Apartados recientes</h2>
                    <div class="divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-ivory">
                        <div v-for="o in recentOrders" :key="o.id" class="flex items-center justify-between p-3 text-sm">
                            <div>
                                <p class="font-semibold">{{ o.code }}</p>
                                <p class="text-xs text-stone-500">{{ o.user?.name }} · {{ o.items.length }} ítems</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-amber-600/20 px-2 py-0.5 text-xs text-amber-700">{{ STATUS_ES[o.status] ?? o.status }}</span>
                                <span class="font-bold">{{ money(o.total) }}</span>
                            </div>
                        </div>
                        <p v-if="!recentOrders.length" class="p-4 text-sm text-stone-500">Sin apartados todavía.</p>
                    </div>
                </section>

                <section>
                    <h2 class="mb-3 text-lg font-bold">Avisos de stock por contactar</h2>
                    <div class="divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-ivory">
                        <div v-for="a in pendingAlerts" :key="a.id" class="flex items-center justify-between gap-2 p-3 text-sm">
                            <div>
                                <p class="font-semibold">{{ a.product }} <span class="text-xs text-stone-500">talla {{ a.size }}</span></p>
                                <p v-if="a.whatsapp" class="text-xs text-stone-500">WhatsApp: {{ a.whatsapp }}</p>
                                <p v-else class="text-xs text-stone-600">Sin teléfono registrado</p>
                            </div>
                            <a v-if="a.whatsapp" :href="contactAlert(a)" target="_blank" rel="noopener"
                               class="rounded-full border border-emerald-600/50 px-3 py-1 text-xs font-bold text-emerald-600 hover:bg-emerald-600/10">
                                Contactar
                            </a>
                        </div>
                        <p v-if="!pendingAlerts.length" class="p-4 text-sm text-stone-500">Nadie esperando stock.</p>
                    </div>
                    <Link :href="route('admin.stock-alerts')" class="mt-2 inline-block text-xs text-stone-500 hover:text-ink">Ver todos →</Link>
                </section>

                <section>
                    <h2 class="mb-3 text-lg font-bold">Stock bajo</h2>
                    <div class="divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-ivory">
                        <div v-for="p in lowStock" :key="p.id" class="flex items-center justify-between p-3 text-sm">
                            <p class="font-semibold">{{ p.name }}</p>
                            <span class="rounded-full bg-bordeaux/20 px-2 py-0.5 text-xs text-bordeaux-dark">{{ totalStock(p) }} en total</span>
                        </div>
                        <p v-if="!lowStock.length" class="p-4 text-sm text-stone-500">Stock en niveles saludables.</p>
                    </div>
                </section>
            </div>
        </div>
    </StoreLayout>
</template>