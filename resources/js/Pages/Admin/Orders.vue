<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { useOrderStatuses } from '../../composables/useOrderStatuses.js';
import { useDebouncedSearch } from '../../composables/useDebouncedSearch';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';

const props = defineProps({ orders: Object, filters: Object, overdue: Object });

const { money } = useMoney();

const { STATUS_ES, statusEs, statusClass } = useOrderStatuses();

const ROUTES = ['apartado', 'confirmado', 'enviado', 'entregado'];

const status = ref(props.filters?.status ?? '');

function apply() {
    router.get(route('admin.orders'), {
        search: search.value || undefined,
        status: status.value || undefined,
    }, { preserveState: true, replace: true });
}

const { search } = useDebouncedSearch(props.filters?.search ?? '', apply);

function setStatus(o, s) {
    router.patch(route('admin.orders.status', o.id), { status: s }, { preserveScroll: true });
}

function renew(o) {
    router.patch(route('admin.orders.renew', o.id), {}, { preserveScroll: true });
}

const expireOpen = ref(false);

const overdueCount = computed(() => props.overdue?.orders ?? 0);
const overdueUnits = computed(() => props.overdue?.units ?? 0);

const expireMessage = computed(() => {
    if (!overdueCount.value) {
        return 'No hay apartados vencidos para expirar.';
    }

    const orders = overdueCount.value === 1 ? '1 apartado vencido' : `${overdueCount.value} apartados vencidos`;
    const units = overdueUnits.value === 1 ? '1 unidad' : `${overdueUnits.value} unidades`;

    return `Hay ${orders} (${units} de stock a liberar). ¿Expirar todos?`;
});

function expireAll() {
    if (!overdueCount.value) {
        return;
    }

    expireOpen.value = true;
}

function runExpire() {
    expireOpen.value = false;
    router.post(route('admin.orders.expire'), {}, { preserveScroll: true });
}

function isApartado(o) { return o.status === 'apartado'; }
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
            <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>
            <h1 class="mt-1 text-3xl font-black">Apartados y pedidos</h1>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <input v-model="search" type="text" placeholder="Buscar por código..."
                       class="w-64 rounded-xl border-stone-300 bg-ivory text-stone-900" />
                <select v-model="status" @change="apply" class="rounded-xl border-stone-300 bg-ivory text-stone-900">
                    <option value="">Todos los estados</option>
                    <option v-for="(label, key) in STATUS_ES" :key="key" :value="key">{{ label }}</option>
                </select>
                <button @click="expireAll" type="button" :disabled="!overdueCount"
                        class="rounded-full border border-amber-600/50 px-4 py-2 text-sm font-semibold text-amber-400 hover:bg-amber-600/10 disabled:cursor-not-allowed disabled:opacity-40">
                    Expirar vencidos<span v-if="overdueCount"> ({{ overdueCount }})</span>
                </button>
                <a :href="route('admin.export.orders')" class="ml-auto rounded-full border border-emerald-600/50 px-4 py-2 text-sm font-semibold text-emerald-600 hover:bg-emerald-600/10">
                    Exportar CSV
                </a>
            </div>

            <div class="mt-6 space-y-4">
                <div v-for="o in orders.data" :key="o.id" class="rounded-2xl border border-stone-200 bg-ivory p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-bold">{{ o.code }}</p>
                            <p class="text-xs text-stone-500">
                                {{ o.user?.name ?? 'Sin usuario' }} · {{ new Date(o.created_at).toLocaleString('es-ES') }}
                                <template v-if="o.expires_at && isApartado(o)">
                                    · vence {{ new Date(o.expires_at).toLocaleString('es-ES') }}
                                </template>
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-3 py-1 text-xs font-bold" :class="statusClass(o.status)">{{ statusEs(o.status) }}</span>
                            <div class="text-right">
                                <p class="font-bold text-verde">{{ money(o.total) }}</p>
                                <p v-if="o.discount > 0" class="text-xs text-green-400">−{{ money(o.discount) }}
                                    <span class="text-stone-500">({{ o.coupon ? o.coupon.code : 'cupón' }})</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <div v-for="it in o.items" :key="it.id" class="flex items-center gap-2 rounded-xl border border-stone-200 p-1.5 pr-3 text-sm">
                            <img :src="it.image_webp || it.image" :alt="it.product_name" loading="lazy" decoding="async" class="h-9 w-9 rounded-lg object-cover" />
                            <span>{{ it.product_name }} ×{{ it.qty }}{{ it.size ? ` (t. ${it.size})` : '' }}</span>
                        </div>
                    </div>

                    <p v-if="o.notes" class="mt-3 rounded-xl border border-stone-200 bg-ivory/50 px-3 py-2 text-xs text-stone-600">
                        <span class="font-bold">Nota:</span> {{ o.notes }}
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <span class="text-xs text-stone-500">Cambiar estado:</span>
                        <button v-for="s in ROUTES" :key="s"
                                @click="setStatus(o, s)"
                                :disabled="o.status === s || ['cancelado', 'expirado'].includes(o.status) && s !== o.status"
                                class="rounded-full border px-3 py-1 text-xs font-semibold disabled:cursor-not-allowed disabled:opacity-40"
                                :class="o.status === s ? 'border-verde bg-verde text-ivory' : 'border-stone-300 hover:border-stone-400'">
                            {{ statusEs(s) }}
                        </button>
                        <button v-for="s in ['cancelado', 'expirado']" :key="s"
                                @click="setStatus(o, s)"
                                :disabled="o.status === s"
                                class="rounded-full border border-verde/50 px-3 py-1 text-xs font-semibold text-verde-dark hover:bg-verde-dark/10 disabled:cursor-not-allowed disabled:opacity-40">
                            {{ statusEs(s) }}
                        </button>
                        <span v-if="isApartado(o)" class="ml-2 border-l border-stone-200 pl-3">
                            <button @click="renew(o)" class="rounded-full border border-sky-600/50 px-3 py-1 text-xs font-semibold text-sky-600 hover:bg-sky-600/10">
                                + 48 h (renovar)
                            </button>
                        </span>
                    </div>
                </div>

                <p v-if="!orders.data.length" class="rounded-2xl border border-stone-200 py-16 text-center text-stone-500">Sin apartados para estos filtros.</p>
            </div>

            <Pagination
                v-if="orders.last_page > 1"
                :last-page="orders.last_page"
                :current-page="orders.current_page"
                :links="orders.links"
                :navigate="(url) => router.get(url)"
            />

            <ConfirmDialog :open="expireOpen" title="Expirar vencidos" :message="expireMessage"
                           confirm-text="Aceptar" @confirm="runExpire" @cancel="expireOpen = false" />
        </div>
    </StoreLayout>
</template>