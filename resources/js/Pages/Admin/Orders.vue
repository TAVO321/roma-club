<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { useOrderStatuses } from '../../composables/useOrderStatuses.js';
import { useDebouncedSearch } from '../../composables/useDebouncedSearch';
import { formatCartLines, waLink } from '../../composables/useWhatsApp';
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

function contactLink(o) {
    const items = formatCartLines(o.items);
    const message = `Hola ${o.user?.name ?? ''}! Soy de ROM'A CLUB. Veo tu apartado ${o.code}:\n${items}\n\n¿Cómo te gustaría coordinar la compra o prueba de el/los artículo/s?`;
    return waLink(message, o.user?.phone ?? '');
}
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
                            <a v-if="o.user?.phone" :href="contactLink(o)" target="_blank" rel="noopener"
                               class="mt-1 inline-flex items-center gap-1 rounded-full border border-green-500 px-2 py-0.5 text-[10px] font-bold text-green-700 transition hover:bg-green-50">
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                Hablar con {{ o.user.name }}
                            </a>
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