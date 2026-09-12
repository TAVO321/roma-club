<script setup>
import { ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import AppIcon from '../../Components/AppIcon.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import { useMoney } from '../../composables/useMoney.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({ products: Object, filters: Object, brands: Array, categories: Array });

const { money } = useMoney();

const search = ref(props.filters?.search ?? '');
let timeout = null;
watch(search, () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('admin.products'), { search: search.value || undefined }, { preserveState: true, replace: true });
    }, 350);
});

const confirmState = ref({ open: false, message: '', action: null });
function askConfirm(message, action) {
    confirmState.value = { open: true, message, action };
}
function runConfirm() {
    confirmState.value.action?.();
    confirmState.value.open = false;
}
function cancelConfirm() {
    confirmState.value = { open: false, message: '', action: null };
}

function totalStock(p) { return Object.values(p.sizes ?? {}).reduce((a, b) => a + Number(b), 0); }
function destroy(p) {
    askConfirm(`¿Eliminar «${p.name}»? Esta acción no se puede deshacer.`, () => {
        router.delete(route('admin.products.destroy', p.id));
    });
}

const restockOpen = ref(false);
const restockProduct = ref(null);
const restockRows = ref([]);
const restockError = ref('');
const restockPosting = ref(false);

function openRestock(p) {
    restockProduct.value = p;
    restockError.value = '';
    const sizes = p.sizes ?? {};
    restockRows.value = Object.keys(sizes).length
        ? Object.keys(sizes).map((size) => ({ size, qty: 0, current: sizes[size] ?? 0 }))
        : [{ size: '', qty: 0, current: p.stock_total ?? 0 }];
    restockOpen.value = true;
}

function sizeLabel(size) { return size === '' ? 'Stock general' : size; }

function submitRestock() {
    const stocks = restockRows.value
        .filter((r) => Number(r.qty) > 0)
        .map((r) => ({ size: r.size, qty: Number(r.qty) }));
    if (!stocks.length || !restockProduct.value) return;
    restockError.value = '';
    router.post(route('admin.products.restock', restockProduct.value.id), { stocks }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { restockPosting.value = true; },
        onSuccess: () => { restockOpen.value = false; },
        onError: (errors) => { restockError.value = Object.values(errors).flat().join(' '); },
        onFinish: () => { restockPosting.value = false; },
    });
}

const brandModalOpen = ref(false);
const brandForm = useForm({ name: '' });
function submitBrand() {
    if (!brandForm.name.trim()) return;
    brandForm.post(route('admin.catalog.brands.store'), {
        preserveState: true,
        onSuccess: () => { brandForm.reset(); brandModalOpen.value = false; },
    });
}

const catModalOpen = ref(false);
const catForm = useForm({ name: '' });
function submitCat() {
    if (!catForm.name.trim()) return;
    catForm.post(route('admin.catalog.categories.store'), {
        preserveState: true,
        onSuccess: () => { catForm.reset(); catModalOpen.value = false; },
    });
}

function destroyBrand(b) {
    askConfirm(`¿Eliminar la marca «${b.name}»? Solo se puede si no tiene productos.`, () => {
        router.delete(route('admin.catalog.brands.destroy', b.id), { preserveScroll: true });
    });
}

function destroyCategory(c) {
    askConfirm(`¿Eliminar la categoría «${c.name}»? Solo se puede si no está en uso.`, () => {
        router.delete(route('admin.catalog.categories.destroy', c.id), { preserveScroll: true });
    });
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>
                    <h1 class="mt-1 text-3xl font-black">Productos</h1>
                </div>
                                <div class="flex flex-wrap items-center justify-end gap-2">
                    <button @click="brandModalOpen = true" class="rounded-full border border-stone-300 px-3 py-2 text-xs font-semibold hover:border-stone-400 sm:px-4 sm:py-2.5 sm:text-sm">+ Marca</button>
                    <button @click="catModalOpen = true" class="rounded-full border border-stone-300 px-3 py-2 text-xs font-semibold hover:border-stone-400 sm:px-4 sm:py-2.5 sm:text-sm">+ Categoría</button>
                    <a :href="route('admin.export.products')" class="rounded-full border border-emerald-600/50 px-3 py-2 text-xs font-semibold text-emerald-600 hover:bg-emerald-600/10 sm:px-4 sm:py-2.5 sm:text-sm">Exportar CSV</a>
                    <Link :href="route('admin.products.create')" class="rounded-full bg-bordeaux px-3 py-2 text-xs font-semibold hover:bg-bordeaux-dark sm:px-5 sm:py-2.5 sm:text-sm">+ Nuevo producto</Link>
                </div>
            </div>

            <input v-model="search" type="text" placeholder="Buscar por nombre o marca..."
                   class="mt-6 w-full max-w-sm rounded-xl border-stone-300 bg-ivory text-stone-900" />

            <div class="mt-6 overflow-x-auto rounded-2xl border border-stone-200">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-100 text-stone-500">
                        <tr>
                            <th class="p-3">Producto</th>
                            <th class="p-3">Marca</th>
                            <th class="p-3">Categoría</th>
                            <th class="p-3">Género</th>
                            <th class="p-3">Color</th>
                            <th class="p-3">Precio</th>
                            <th class="p-3">Stock</th>
                            <th class="p-3">Estado</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        <tr v-for="p in products.data" :key="p.id">
                            <td class="p-3">
                                <div class="flex items-center gap-3">
                                    <img :src="p.image" :alt="p.name" loading="lazy" decoding="async" class="h-10 w-10 rounded-lg object-cover" />
                                    <span class="font-semibold">{{ p.name }}</span>
                                </div>
                            </td>
                            <td class="p-3 text-stone-500">{{ p.brand }}</td>
                            <td class="p-3">
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="c in p.categories" :key="c.id" class="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-600">{{ c.name }}</span>
                                    <span v-if="!p.categories?.length" class="text-stone-400">—</span>
                                </div>
                            </td>
                            <td class="p-3 text-stone-500 capitalize">{{ p.gender ?? '—' }}</td>
                            <td class="p-3 text-stone-500 capitalize">{{ p.color ?? '—' }}</td>
                            <td class="p-3 font-bold">{{ money(p.price) }}</td>
                            <td class="p-3">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="totalStock(p) > 0 ? 'bg-green-50 text-green-700' : 'bg-stone-100 text-stone-500'">
                                    {{ totalStock(p) }}
                                </span>
                            </td>
                            <td class="p-3">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="p.active ? 'bg-green-50 text-green-700' : 'bg-stone-100 text-stone-500'">
                                    {{ p.active ? 'Activo' : 'Oculto' }}
                                </span>
                            </td>
                            <td class="p-3">
                                <div class="flex gap-2">
                                    <button @click="openRestock(p)" class="rounded-lg border border-amber-600/50 px-3 py-1 text-amber-700 hover:bg-amber-600/10">Recargar</button>
                                    <Link :href="route('admin.products.edit', p.id)" class="rounded-lg border border-stone-300 px-3 py-1 hover:border-stone-400">Editar</Link>
                                    <button @click="destroy(p)" class="rounded-lg border border-bordeaux/50 px-3 py-1 text-bordeaux hover:bg-bordeaux-dark/10">Eliminar</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!products.data.length"><td colspan="9" class="p-6 text-center text-stone-500">Sin productos.</td></tr>
                    </tbody>
                </table>
            </div>

            <div v-if="products.last_page > 1" class="mt-6 flex justify-center gap-2">
                <Link v-for="page in products.last_page" :key="page" :href="products.links[page]?.url ?? '#'"
                      class="grid h-9 w-9 place-items-center rounded-full border text-sm"
                      :class="page === products.current_page ? 'border-bordeaux bg-bordeaux text-ivory' : 'border-stone-300 hover:border-stone-400'">
                    {{ page }}
                </Link>
            </div>

            <div v-if="restockOpen" class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4" @click.self="restockOpen = false">
                <div class="w-full max-w-lg rounded-2xl border border-stone-200 bg-ivory p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-black">Recargar stock</h2>
                            <p class="mt-0.5 text-sm text-stone-500">«{{ restockProduct?.name }}»</p>
                        </div>
                        <button @click="restockOpen = false" class="rounded-full px-2 py-0.5 text-stone-400 hover:bg-stone-100 hover:text-ink">✕</button>
                    </div>

                    <p class="mt-4 text-xs text-stone-500">Sumá unidades a cada medida. Se suman al stock actual (no reemplazan) y no afectan el reporte de ventas. Para agregar una medida nueva, usá «Editar».</p>

                    <div class="mt-4 space-y-2">
                        <div v-for="(row, i) in restockRows" :key="i" class="flex items-center gap-3 rounded-xl border border-stone-200 p-3">
                            <div class="flex-1">
                                <p class="text-sm font-bold">{{ sizeLabel(row.size) }}</p>
                                <p class="mt-0.5 text-xs text-stone-400">Actual: {{ row.current }}</p>
                            </div>
                            <input v-model.number="row.qty" type="number" min="0" placeholder="Agregar" class="w-24 rounded-lg border border-stone-300 px-2 py-1.5 text-right text-sm" />
                        </div>
                    </div>

                    <p v-if="restockError" class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-600">{{ restockError }}</p>

                    <div class="mt-6 flex justify-end gap-2">
                        <button @click="restockOpen = false" class="rounded-full border border-stone-300 px-5 py-2 text-sm font-semibold hover:bg-stone-100">Cancelar</button>
                        <button @click="submitRestock" :disabled="restockPosting"
                                class="rounded-full bg-bordeaux px-5 py-2 text-sm font-semibold text-ivory hover:bg-bordeaux-dark disabled:opacity-50">Recargar stock</button>
                    </div>
                </div>
            </div>

            <div v-if="brandModalOpen" class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4" @click.self="brandModalOpen = false">
                <div class="w-full max-w-sm rounded-2xl border border-stone-200 bg-ivory p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="text-lg font-black">Nueva marca</h2>
                        <button @click="brandModalOpen = false" class="rounded-full px-2 py-0.5 text-stone-400 hover:bg-stone-100 hover:text-ink">✕</button>
                    </div>
                    <input v-model="brandForm.name" type="text" placeholder="Nombre de la marca" class="mt-4 w-full rounded-xl border-stone-300 bg-ivory text-sm"
                           @keyup.enter="submitBrand" autofocus />
                    <InputError class="mt-1" :message="brandForm.errors.name" />
                    <div class="mt-4 flex justify-end gap-2">
                        <button @click="brandModalOpen = false" class="rounded-full border border-stone-300 px-4 py-1.5 text-sm font-semibold hover:bg-stone-100">Cancelar</button>
                        <button @click="submitBrand" :disabled="brandForm.processing" class="rounded-full bg-bordeaux px-4 py-1.5 text-sm font-semibold text-ivory hover:bg-bordeaux-dark">Agregar</button>
                    </div>
                    <div v-if="brands.length" class="mt-4 max-h-56 overflow-y-auto border-t border-stone-200 pt-3">
                        <p class="px-1 pb-1 text-xs font-bold uppercase tracking-wider text-stone-400">Marcas existentes</p>
                        <div v-for="b in brands" :key="b.id" class="flex items-center justify-between gap-2 px-1 py-1.5">
                            <span class="truncate text-sm text-stone-700">{{ b.name }}</span>
                            <button @click="destroyBrand(b)" aria-label="Eliminar marca {{ b.name }}"
                                    class="rounded-full p-1.5 text-stone-400 transition hover:bg-bordeaux/10 hover:text-bordeaux">
                                <AppIcon name="trash" size="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="catModalOpen" class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4" @click.self="catModalOpen = false">
                <div class="w-full max-w-sm rounded-2xl border border-stone-200 bg-ivory p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="text-lg font-black">Nueva categoría</h2>
                        <button @click="catModalOpen = false" class="rounded-full px-2 py-0.5 text-stone-400 hover:bg-stone-100 hover:text-ink">✕</button>
                    </div>
                    <input v-model="catForm.name" type="text" placeholder="Nombre de la categoría" class="mt-4 w-full rounded-xl border-stone-300 bg-ivory text-sm"
                           @keyup.enter="submitCat" autofocus />
                    <InputError class="mt-1" :message="catForm.errors.name" />
                    <div class="mt-4 flex justify-end gap-2">
                        <button @click="catModalOpen = false" class="rounded-full border border-stone-300 px-4 py-1.5 text-sm font-semibold hover:bg-stone-100">Cancelar</button>
                        <button @click="submitCat" :disabled="catForm.processing" class="rounded-full bg-bordeaux px-4 py-1.5 text-sm font-semibold text-ivory hover:bg-bordeaux-dark">Agregar</button>
                    </div>
                    <div v-if="categories.length" class="mt-4 max-h-56 overflow-y-auto border-t border-stone-200 pt-3">
                        <p class="px-1 pb-1 text-xs font-bold uppercase tracking-wider text-stone-400">Categorías existentes</p>
                        <div v-for="c in categories" :key="c.id" class="flex items-center justify-between gap-2 px-1 py-1.5">
                            <span class="truncate text-sm text-stone-700">{{ c.name }}</span>
                            <button @click="destroyCategory(c)" aria-label="Eliminar categoría {{ c.name }}"
                                    class="rounded-full p-1.5 text-stone-400 transition hover:bg-bordeaux/10 hover:text-bordeaux">
                                <AppIcon name="trash" size="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <ConfirmDialog :open="confirmState.open" title="Eliminar" :message="confirmState.message"
                           @confirm="runConfirm" @cancel="cancelConfirm" />
        </div>
    </StoreLayout>
</template>