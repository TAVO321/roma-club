<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { useOrderStatuses } from '../../composables/useOrderStatuses.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({
    month: String,
    summary: Object,
    daily: Array,
    topSold: Array,
    pedidos: Array,
    ofertas: Array,
});

const { money } = useMoney();

const { statusEs, statusClass } = useOrderStatuses();

const monthInput = ref(props.month ?? '');
const fromInput = ref('');
const toInput = ref('');

function changeMonth() {
    if (monthInput.value) {
        router.get(route('admin.report'), { month: monthInput.value }, { preserveState: true, replace: true });
    }
}

const exportUrl = computed(() => {
    if (fromInput.value && toInput.value) {
        return route('admin.report.export', { from: fromInput.value, to: toInput.value });
    }
    return route('admin.report.export', { month: monthInput.value });
});

const maxMonto = computed(() => Math.max(1, ...props.daily.map((d) => d.monto)));
function barHeight(d) {
    if (d.monto <= 0) return '4px';
    return Math.max(6, Math.round((d.monto / maxMonto.value) * 120)) + 'px';
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>
                    <h1 class="mt-1 text-3xl font-black">Reporte mensual</h1>
                    <p class="mt-1 text-sm text-stone-500">Ventas, apartados y ofertas del período.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <input v-model="monthInput" type="month" @change="changeMonth"
                           class="rounded-xl border-stone-300 bg-ivory px-4 py-2.5 text-base md:text-sm" />
                    <div class="flex flex-wrap items-center gap-1 text-sm text-stone-500">
                        <span>o rango:</span>
                        <input v-model="fromInput" type="date" title="Desde"
                               class="min-w-0 flex-1 rounded-xl border-stone-300 bg-ivory px-2 py-2 text-base md:text-sm sm:flex-none" />
                        <span>→</span>
                        <input v-model="toInput" type="date" title="Hasta"
                               class="min-w-0 flex-1 rounded-xl border-stone-300 bg-ivory px-2 py-2 text-base md:text-sm sm:flex-none" />
                    </div>
                    <a :href="exportUrl"
                       class="rounded-full border border-emerald-600/50 px-4 py-2.5 text-sm font-semibold text-emerald-600 hover:bg-emerald-600/10">
                        Exportar CSV
                    </a>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="min-w-0 rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Vendido</p>
                    <p class="mt-1 break-words text-xl font-black sm:text-2xl text-green-700">{{ money(summary.soldMoney) }}</p>
                    <p class="mt-1 break-words text-[10px] text-stone-500 sm:text-xs">{{ summary.soldOrders }} pedidos · {{ summary.soldUnits }} unidades</p>
                </div>
                <div class="min-w-0 rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Apartado</p>
                    <p class="mt-1 break-words text-xl font-black sm:text-2xl text-stone-900">{{ money(summary.apartadoMoney) }}</p>
                    <p class="mt-1 break-words text-[10px] text-stone-500 sm:text-xs">{{ summary.apartadoCount }} apartados · {{ summary.apartadoUnits }} unidades</p>
                </div>
                <div class="min-w-0 rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Ventas perdidas</p>
                    <p class="mt-1 break-words text-xl font-black sm:text-2xl text-stone-900">{{ summary.lostCount }} cancelados/vencidos</p>
                    <p class="mt-1 break-words text-[10px] text-stone-500 sm:text-xs">{{ money(summary.lostMoney) }} no concretados</p>
                </div>
                <div class="min-w-0 rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Ofertas</p>
                    <p class="mt-1 break-words text-xl font-black sm:text-2xl text-verde">{{ summary.offerCount }} productos</p>
                    <p class="mt-1 break-words text-[10px] text-stone-500 sm:text-xs">Ahorro estimado {{ money(summary.offerSaved) }}</p>
                </div>
                <div class="min-w-0 rounded-2xl border border-stone-200 bg-ivory p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Crecimiento</p>
                    <p class="mt-1 break-words text-xl font-black sm:text-2xl text-stone-900">{{ summary.newProducts }} productos nuevos</p>
                    <p class="mt-1 break-words text-[10px] text-stone-500 sm:text-xs">agregados al catálogo</p>
                </div>
            </div>

            <section class="mt-4 grid gap-4 rounded-2xl border border-emerald-200 bg-emerald-50/40 p-5 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Costo de lo vendido</p>
                    <p class="mt-1 text-xl font-black sm:text-2xl text-stone-900">{{ money(summary.soldCost ?? 0) }}</p>
                    <p class="mt-1 text-xs text-stone-500">Según el precio de compra cargado en cada producto.</p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Ganancia estimada</p>
                    <p class="mt-1 text-xl font-black sm:text-2xl" :class="(summary.soldProfit ?? 0) >= 0 ? 'text-emerald-700' : 'text-red-700'">
                        {{ money(summary.soldProfit ?? 0) }}
                    </p>
                    <p class="mt-1 text-xs text-stone-500">Ventas menos costo de los productos vendidos.</p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Margen</p>
                    <p class="mt-1 text-xl font-black sm:text-2xl text-stone-900">
                        {{ summary.soldMargin !== null && summary.soldMargin !== undefined ? `${summary.soldMargin}%` : '—' }}
                    </p>
                    <p v-if="summary.costMissingUnits > 0" class="mt-1 text-xs text-amber-700">
                        {{ summary.costMissingUnits }} unidades vendidas sin costo cargado.
                    </p>
                    <p v-else class="mt-1 text-xs text-stone-500">
                        Calculado sobre {{ summary.costedUnits }} unidades con costo.
                    </p>
                </div>
            </section>

            <section class="mt-10 max-w-full overflow-hidden rounded-2xl border border-stone-200">
                <div class="border-b border-stone-200 px-5 py-4">
                    <h2 class="text-lg font-black">Ventas diarias del período</h2>
                    <p class="text-xs text-stone-500">Monto vendido por día ({{ daily.filter(d => d.monto > 0).length }} días con ventas).</p>
                </div>
                <div class="flex items-end gap-[3px] overflow-x-auto px-5 py-6">
                    <div v-for="d in daily" :key="d.date" class="flex min-w-4 flex-1 flex-col items-center gap-1">
                        <p class="text-[9px] font-bold text-stone-500">{{ d.pedidos > 0 ? d.pedidos : '' }}</p>
                        <div :title="`${d.date}: ${money(d.monto)} (${d.pedidos} pedidos)`"
                             class="w-full rounded-t-md transition hover:opacity-80"
                             :style="{ height: barHeight(d), backgroundColor: d.monto > 0 ? '#4ade80' : '#e7e5e4' }"></div>
                        <p class="text-[10px] text-stone-400">{{ d.label }}</p>
                    </div>
                </div>
            </section>

            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                <section class="min-w-0 max-w-full rounded-2xl border border-stone-200">
                    <div class="border-b border-stone-200 px-5 py-4">
                        <h2 class="text-lg font-black">Lo más vendido del mes</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[560px] text-left text-sm">
                            <thead class="text-stone-400">
                                <tr>
                                    <th class="px-5 py-2 font-semibold">Producto</th>
                                    <th class="px-2 py-2 font-semibold text-right">Cantidad</th>
                                    <th class="px-2 py-2 font-semibold text-right">Monto</th>
                                    <th class="px-2 py-2 font-semibold text-right">Costo</th>
                                    <th class="px-2 py-2 font-semibold text-right">Ganancia</th>
                                    <th class="px-5 py-2 font-semibold text-right">Margen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                <tr v-for="item in topSold" :key="item.name">
                                    <td class="px-5 py-2.5 font-semibold">{{ item.name }}</td>
                                    <td class="px-2 py-2.5 text-right">{{ item.qty }}</td>
                                    <td class="px-2 py-2.5 text-right">{{ money(item.total) }}</td>
                                    <td class="px-2 py-2.5 text-right text-stone-500">
                                        {{ item.cost !== null && item.cost !== undefined ? money(item.cost) : '—' }}
                                    </td>
                                    <td class="px-2 py-2.5 text-right font-semibold" :class="item.profit !== null && item.profit !== undefined ? (item.profit >= 0 ? 'text-emerald-700' : 'text-red-700') : 'text-stone-400'">
                                        {{ item.profit !== null && item.profit !== undefined ? money(item.profit) : '—' }}
                                    </td>
                                    <td class="px-5 py-2.5 text-right text-stone-500">
                                        {{ item.margin !== null && item.margin !== undefined ? `${item.margin}%` : '—' }}
                                    </td>
                                </tr>
                                <tr v-if="!topSold.length">
                                    <td colspan="6" class="px-5 py-6 text-center text-stone-500">Sin ventas en el período.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="min-w-0 max-w-full rounded-2xl border border-stone-200 lg:col-span-2">
                    <div class="border-b border-stone-200 px-5 py-4">
                        <h2 class="text-lg font-black">Ofertas activas</h2>
                        <p class="text-xs text-stone-500">Productos con precio anterior publicado.</p>
                    </div>
                    <div class="overflow-x-auto">
                    <table class="w-full min-w-[420px] text-left text-sm">
                        <thead class="text-stone-400">
                            <tr>
                                <th class="px-5 py-2 font-semibold">Producto</th>
                                <th class="px-2 py-2 font-semibold text-right">Hoy</th>
                                <th class="px-2 py-2 font-semibold text-right">Antes</th>
                                <th class="px-5 py-2 font-semibold text-right">Descuento</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="o in ofertas" :key="o.name">
                                <td class="px-5 py-2.5 font-semibold">{{ o.name }} <span class="text-xs text-stone-400">· {{ o.brand }}</span></td>
                                <td class="px-2 py-2.5 text-right">{{ money(o.price) }}</td>
                                <td class="px-2 py-2.5 text-right text-stone-400 line-through">{{ money(o.compare) }}</td>
                                <td class="px-5 py-2.5 text-right font-bold text-verde">-{{ money(o.discount) }}</td>
                            </tr>
                            <tr v-if="!ofertas.length">
                                <td colspan="4" class="px-5 py-6 text-center text-stone-500">No hay productos en oferta.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                </section>

                <section class="min-w-0 max-w-full rounded-2xl border border-stone-200 lg:col-span-2">
                    <div class="border-b border-stone-200 px-5 py-4">
                        <h2 class="text-lg font-black">Pedidos del período</h2>
                        <p class="text-xs text-stone-500">Todos los pedidos creados (apartados y vendidos).</p>
                    </div>
                    <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-sm">
                        <thead class="text-stone-400">
                            <tr>
                                <th class="px-5 py-2 font-semibold">Código</th>
                                <th class="px-2 py-2 font-semibold">Cliente</th>
                                <th class="px-2 py-2 font-semibold">Estado</th>
                                <th class="px-2 py-2 font-semibold text-right">Ítems</th>
                                <th class="px-2 py-2 font-semibold text-right">Total</th>
                                <th class="px-5 py-2 font-semibold text-right">Creado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="o in pedidos" :key="o.code">
                                <td class="px-5 py-2.5 font-semibold">{{ o.code }}</td>
                                <td class="px-2 py-2.5 text-stone-600">{{ o.user ?? '—' }}</td>
                                <td class="px-2 py-2.5">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="statusClass(o.status)">
                                        {{ statusEs(o.status) }}
                                    </span>
                                </td>
                                <td class="px-2 py-2.5 text-right">{{ o.items }}</td>
                                <td class="px-2 py-2.5 text-right font-bold">{{ money(o.total) }}</td>
                                <td class="px-5 py-2.5 text-right text-stone-500">{{ o.created }}</td>
                            </tr>
                            <tr v-if="!pedidos.length">
                                <td colspan="6" class="px-5 py-6 text-center text-stone-500">Sin pedidos en el período.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                </section>
            </div>
        </div>
    </StoreLayout>
</template>