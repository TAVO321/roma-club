<script setup>
import { Link } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { useOrderStatuses } from '../../composables/useOrderStatuses.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const { money, moneyK } = useMoney();

const { statusEs, statusClass } = useOrderStatuses();

defineProps({
    stats: Object,
    recentOrders: Array,
    outOfStock: Array,
    pendingUsersCount: {
        type: Number,
        default: 0,
    },
});
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-3xl font-black">Panel de administración</h1>
                <Link :href="route('products.index')" class="text-sm text-stone-500 hover:text-ink">Ver tienda →</Link>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                <div class="min-w-0 rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs text-stone-500">Productos totales</p>
                    <p class="mt-1 text-2xl font-black sm:text-3xl">{{ stats.products }}</p>
                    <p class="text-xs text-green-400">{{ stats.active }} activos</p>
                </div>
                <div class="min-w-0 rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs text-stone-500">Apartados activos</p>
                    <p class="mt-1 text-2xl font-black text-amber-700 sm:text-3xl">{{ stats.apartadosActivos }}</p>
                    <p class="text-xs text-stone-500">{{ stats.apartados }} totales</p>
                </div>
                <div class="min-w-0 rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs text-stone-500">Pedidos (total)</p>
                    <p class="mt-1 text-2xl font-black sm:text-3xl">{{ stats.ordersTotal }}</p>
                    <p class="text-xs text-stone-500">apartados + confirmados</p>
                </div>
                <div class="min-w-0 rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs text-stone-500">Confirmado/entregado</p>
                    <p class="mt-1 break-words text-2xl font-black text-verde sm:text-3xl">{{ moneyK(stats.revenue) }}</p>
                    <p class="text-xs text-stone-500">sin pagos online</p>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
                <Link :href="route('admin.users')" class="rounded-2xl border p-4" :class="pendingUsersCount ? 'border-red-600/40 bg-red-600/10' : 'border-stone-200 bg-ivory'">
                    <p class="text-xs text-stone-500">Usuarios por aprobar</p>
                    <p class="mt-1 text-2xl font-black" :class="pendingUsersCount ? 'text-red-700' : ''">{{ pendingUsersCount }}</p>
                </Link>
                <Link :href="route('admin.customer-notes')" class="rounded-2xl border p-4" :class="stats.pendingNotes ? 'border-amber-600/40 bg-amber-600/10' : 'border-stone-200 bg-ivory'">
                    <p class="text-xs text-stone-500">Notas de clientes pendientes</p>
                    <p class="mt-1 text-2xl font-black" :class="stats.pendingNotes ? 'text-amber-700' : ''">{{ stats.pendingNotes }}</p>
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
                <Link :href="route('admin.products')" class="rounded-full bg-verde px-5 py-2.5 font-semibold hover:bg-verde-dark">Productos</Link>
                <Link :href="route('admin.customer-notes')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Notas de clientes</Link>
                <Link :href="route('admin.users')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Usuarios</Link>
                <Link :href="route('admin.orders')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Apartados y pedidos</Link>
                <Link :href="route('admin.coupons')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Cupones</Link>
                <Link :href="route('admin.reviews')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Reseñas</Link>
                <Link :href="route('admin.report')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Reporte mensual</Link>
                <Link :href="route('admin.settings')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Configuración</Link>
                <Link :href="route('admin.festivity')" class="rounded-full border border-stone-300 px-5 py-2.5 font-semibold hover:border-stone-400">Festividades</Link>
            </div>

            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                <section>
                    <h2 class="mb-3 text-lg font-bold">Apartados recientes</h2>
                    <div class="divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-ivory">
                        <div v-for="o in recentOrders" :key="o.id" class="flex items-center justify-between gap-2 p-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ o.code }}</p>
                                <p class="truncate text-xs text-stone-500">{{ o.user?.name }} · {{ o.items.length }} ítems</p>
                            </div>
                            <div class="flex flex-wrap items-center justify-end gap-2 text-right">
                                <span class="rounded-full px-2 py-0.5 text-xs font-bold" :class="statusClass(o.status)">{{ statusEs(o.status) }}</span>
                                <span class="font-bold">{{ money(o.total) }}</span>
                            </div>
                        </div>
                        <p v-if="!recentOrders.length" class="p-4 text-sm text-stone-500">Sin apartados todavía.</p>
                    </div>
                </section>

                <section>
                    <h2 class="mb-3 text-lg font-bold text-red-700">Productos en stock 0</h2>
                    <div class="divide-y divide-red-100 rounded-2xl border border-red-200 bg-red-50/40">
                        <div v-for="p in outOfStock" :key="p.id" class="flex items-center justify-between gap-2 p-3 text-sm">
                            <p class="min-w-0 truncate font-semibold">{{ p.name }}</p>
                            <span class="whitespace-nowrap rounded-full bg-red-600 px-2 py-0.5 text-xs font-bold text-ivory">Sin stock</span>
                        </div>
                        <p v-if="!outOfStock.length" class="p-4 text-sm text-stone-500">No hay productos agotados.</p>
                    </div>
                </section>
            </div>
        </div>
    </StoreLayout>
</template>