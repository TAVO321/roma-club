<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import AppIcon from '../../Components/AppIcon.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import Pagination from '../../Components/Pagination.vue';
import { useMoney } from '../../composables/useMoney.js';
import { useDebouncedSearch } from '../../composables/useDebouncedSearch';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import CategoryIcon from '../../Components/CategoryIcon.vue';

const props = defineProps({ products: Object, filters: Object, brands: Array, categories: Array, colors: Array });

const { money } = useMoney();

const { search } = useDebouncedSearch(props.filters?.search ?? '', () => {
    router.get(route('admin.products'), { search: search.value || undefined }, { preserveState: true, replace: true });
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
const brandForm = useForm({ name: '', logo: '' });
const brandEditId = ref(null);
const brandLogoUploading = ref(false);
const brandLogoInput = ref(null);

function newBrand() {
    brandForm.reset();
    brandEditId.value = null;
    brandModalOpen.value = true;
}

function editBrand(b) {
    brandForm.reset();
    brandForm.name = b.name;
    brandForm.logo = b.logo ?? '';
    brandEditId.value = b.id;
    brandModalOpen.value = true;
}

function submitBrand() {
    if (!brandForm.name.trim()) return;
    const routeName = brandEditId.value ? 'admin.catalog.brands.update' : 'admin.catalog.brands.store';
    const method = brandEditId.value ? 'patch' : 'post';
    brandForm[method](route(routeName, brandEditId.value ?? undefined), {
        preserveState: true,
        onSuccess: () => { brandForm.reset(); brandEditId.value = null; brandModalOpen.value = false; },
    });
}

async function uploadBrandLogo(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const body = new FormData();
    body.append('logo', file);
    brandLogoUploading.value = true;
    try {
        const res = await fetch(route('admin.catalog.brands.logo-upload'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
            body,
        });
        const data = await res.json();
        if (!res.ok || !data.url) throw new Error('upload failed');
        brandForm.logo = data.url;
    } catch (err) {
        brandForm.setError('logo', 'No se pudo subir el logo.');
    } finally {
        brandLogoUploading.value = false;
    }
}

const catModalOpen = ref(false);
const catForm = useForm({ name: '', icon: '' });
const catEditId = ref(null);
const catIconUploading = ref(false);
const catIconInput = ref(null);

function newCat() {
    catForm.reset();
    catEditId.value = null;
    catModalOpen.value = true;
}

function editCat(c) {
    catForm.reset();
    catForm.name = c.name;
    catForm.icon = c.icon ?? '';
    catEditId.value = c.id;
    catModalOpen.value = true;
}

function submitCat() {
    if (!catForm.name.trim()) return;
    const routeName = catEditId.value ? 'admin.catalog.categories.update' : 'admin.catalog.categories.store';
    const method = catEditId.value ? 'patch' : 'post';
    catForm[method](route(routeName, catEditId.value ?? undefined), {
        preserveState: true,
        onSuccess: () => { catForm.reset(); catEditId.value = null; catModalOpen.value = false; },
    });
}

async function uploadCatIcon(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const body = new FormData();
    body.append('icon', file);
    catIconUploading.value = true;
    try {
        const res = await fetch(route('admin.catalog.categories.icon-upload'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
            body,
        });
        const data = await res.json();
        if (!res.ok || !data.url) throw new Error('upload failed');
        catForm.icon = data.url;
    } catch (err) {
        catForm.setError('icon', 'No se pudo subir el icono.');
    } finally {
        catIconUploading.value = false;
    }
}

function destroyBrand(b) {
    askConfirm(`¿Eliminar la marca «${b.name}»? Solo se puede si no tiene productos.`, () => {
        router.delete(route('admin.catalog.brands.destroy', b.id), { preserveScroll: true });
    });
}

const colorModalOpen = ref(false);
const colorForm = useForm({ name: '', hex: '' });
const colorEditId = ref(null);
const colorDefaultHex = ref('#CCCCCC');

function validHex(value) {
    return /^#[0-9a-fA-F]{6}$/.test(value) ? value : '#CCCCCC';
}

function newColor() {
    colorForm.reset();
    colorForm.hex = colorDefaultHex.value;
    colorEditId.value = null;
    colorModalOpen.value = true;
}

function editColor(c) {
    colorForm.reset();
    colorForm.name = c.name;
    colorForm.hex = c.hex ?? '';
    colorEditId.value = c.id;
    colorModalOpen.value = true;
}

function submitColor() {
    if (!colorForm.name.trim()) return;
    const routeName = colorEditId.value ? 'admin.catalog.colors.update' : 'admin.catalog.colors.store';
    const method = colorEditId.value ? 'patch' : 'post';
    colorForm[method](route(routeName, colorEditId.value ?? undefined), {
        preserveState: true,
        onSuccess: () => { colorForm.reset(); colorEditId.value = null; colorModalOpen.value = false; },
    });
}

function destroyColor(c) {
    askConfirm(`¿Eliminar el color «${c.name}»? Solo se puede si no está en uso.`, () => {
        router.delete(route('admin.catalog.colors.destroy', c.id), { preserveScroll: true });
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
                    <button @click="newBrand" class="rounded-full border border-stone-300 px-3 py-2 text-xs font-semibold hover:border-stone-400 sm:px-4 sm:py-2.5 sm:text-sm">+ Marca</button>
                    <button @click="newCat" class="rounded-full border border-stone-300 px-3 py-2 text-xs font-semibold hover:border-stone-400 sm:px-4 sm:py-2.5 sm:text-sm">+ Categoría</button>
                    <button @click="newColor" class="rounded-full border border-stone-300 px-3 py-2 text-xs font-semibold hover:border-stone-400 sm:px-4 sm:py-2.5 sm:text-sm">+ Color</button>
                    <a :href="route('admin.export.products')" class="rounded-full border border-emerald-600/50 px-3 py-2 text-xs font-semibold text-emerald-600 hover:bg-emerald-600/10 sm:px-4 sm:py-2.5 sm:text-sm">Exportar CSV</a>
                    <Link :href="route('admin.products.create')" class="rounded-full bg-verde px-3 py-2 text-xs font-semibold hover:bg-verde-dark sm:px-5 sm:py-2.5 sm:text-sm">+ Nuevo producto</Link>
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
                            <th class="p-3">Costo</th>
                            <th class="p-3">Stock</th>
                            <th class="p-3">Estado</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        <tr v-for="p in products.data" :key="p.id">
                            <td class="p-3">
                                <div class="flex items-center gap-3">
                                    <img :src="p.image_webp || p.image" :alt="p.name" loading="lazy" decoding="async" class="h-10 w-10 rounded-lg object-cover" />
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
                            <td class="p-3">
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="c in (p.color_swatches ?? []).slice(0, 3)" :key="c.name" class="flex items-center gap-1.5 rounded-full bg-stone-100 px-2 py-0.5 text-xs capitalize text-stone-600">
                                        <span class="h-3 w-3 rounded-full border border-stone-300" :class="c.hex ? '' : 'bg-stone-200'" :style="c.hex ? { backgroundColor: c.hex } : {}"></span>
                                        {{ c.name }}
                                    </span>
                                    <span v-if="(p.color_swatches ?? []).length > 3" class="rounded-full bg-ink px-2 py-0.5 text-xs font-bold text-ivory">+{{ p.color_swatches.length - 3 }}</span>
                                    <span v-if="!p.color_swatches?.length" class="text-stone-400">—</span>
                                </div>
                            </td>
                            <td class="p-3 font-bold">{{ money(p.price) }}</td>
                            <td class="p-3 text-stone-500">
                                <span v-if="p.purchase_price !== null && p.purchase_price !== undefined">{{ money(p.purchase_price) }}</span>
                                <span v-else>—</span>
                            </td>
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
                                <div class="flex items-center gap-1.5 whitespace-nowrap">
                                    <button @click="openRestock(p)" class="rounded-lg border border-amber-600/50 px-2 py-1 text-xs text-amber-700 hover:bg-amber-600/10 sm:px-3 sm:text-sm">Recargar</button>
                                    <Link :href="route('admin.products.edit', p.id)" class="rounded-lg border border-stone-300 px-2 py-1 text-xs hover:border-stone-400 sm:px-3 sm:text-sm">Editar</Link>
                                    <button @click="destroy(p)" class="rounded-lg border border-verde/50 px-2 py-1 text-xs text-verde hover:bg-verde-dark/10 sm:px-3 sm:text-sm">Eliminar</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!products.data.length"><td colspan="10" class="p-6 text-center text-stone-500">Sin productos.</td></tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                v-if="products.last_page > 1"
                :last-page="products.last_page"
                :current-page="products.current_page"
                :links="products.links"
            />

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
                                class="rounded-full bg-verde px-5 py-2 text-sm font-semibold text-ivory hover:bg-verde-dark disabled:opacity-50">Recargar stock</button>
                    </div>
                </div>
            </div>

            <div v-if="brandModalOpen" class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4" @click.self="brandModalOpen = false">
                <div class="w-full max-w-sm rounded-2xl border border-stone-200 bg-ivory p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="text-lg font-black">{{ brandEditId ? 'Editar marca' : 'Nueva marca' }}</h2>
                        <button @click="brandModalOpen = false" class="rounded-full px-2 py-0.5 text-stone-400 hover:bg-stone-100 hover:text-ink">✕</button>
                    </div>
                    <input v-model="brandForm.name" type="text" placeholder="Nombre de la marca" class="mt-4 w-full rounded-xl border-stone-300 bg-ivory text-sm"
                           @keyup.enter="submitBrand" autofocus />
                    <InputError class="mt-1" :message="brandForm.errors.name" />

                    <p class="mt-4 text-xs font-bold uppercase tracking-wider text-stone-400">Logo de la marca</p>
                    <p class="mt-1 text-xs text-stone-500">PNG con fondo transparente. Usá una imagen cuadrada (1024×1024) con el logo al 75% del área.</p>

                    <div class="flex items-center gap-2">
                            <input ref="brandLogoInput" type="file" accept="image/png,image/webp,image/svg+xml" class="hidden" @change="uploadBrandLogo" />
                            <button type="button" @click="brandLogoInput?.click()" :disabled="brandLogoUploading"
                                    class="rounded-full border border-stone-300 px-3 py-1.5 text-xs font-semibold hover:bg-stone-100 disabled:opacity-50">
                                {{ brandLogoUploading ? 'Subiendo…' : 'Subir logo' }}
                            </button>
                            <img v-if="brandForm.logo" :src="brandForm.logo" alt="Logo" class="h-8 w-8 rounded bg-bone object-contain" />
                            <DownloadFile v-if="brandForm.logo" :url="brandForm.logo" />
                        </div>
                    <InputError class="mt-1" :message="brandForm.errors.logo" />

                    <div class="mt-4 flex justify-end gap-2">
                        <button @click="brandModalOpen = false" class="rounded-full border border-stone-300 px-4 py-1.5 text-sm font-semibold hover:bg-stone-100">Cancelar</button>
                        <button @click="submitBrand" :disabled="brandForm.processing" class="rounded-full bg-verde px-4 py-1.5 text-sm font-semibold text-ivory hover:bg-verde-dark">
                            {{ brandEditId ? (brandForm.processing ? 'Guardando…' : 'Guardar') : 'Agregar' }}
                        </button>
                    </div>
                    <div v-if="brands.length" class="mt-4 max-h-56 overflow-y-auto border-t border-stone-200 pt-3">
                        <p class="px-1 pb-1 text-xs font-bold uppercase tracking-wider text-stone-400">Marcas existentes</p>
                        <div v-for="b in brands" :key="b.id" class="flex items-center justify-between gap-2 px-1 py-1.5">
                            <span class="flex min-w-0 items-center gap-2">
                                <img v-if="b.logo" :src="b.logo" alt="" class="h-5 w-5 shrink-0 rounded bg-bone object-contain" />
                                <span class="truncate text-sm text-stone-700">{{ b.name }}</span>
                                <DownloadFile v-if="b.logo" :url="b.logo" />
                            </span>
                            <span class="flex shrink-0 items-center gap-1">
                                <button @click="editBrand(b)" aria-label="Editar marca {{ b.name }}"
                                        class="rounded-full p-1.5 text-stone-400 transition hover:bg-verde/10 hover:text-verde">
                                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                </button>
                                <button @click="destroyBrand(b)" aria-label="Eliminar marca {{ b.name }}"
                                        class="rounded-full p-1.5 text-stone-400 transition hover:bg-verde/10 hover:text-verde">
                                    <AppIcon name="trash" size="h-4 w-4" />
                                </button>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="catModalOpen" class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4" @click.self="catModalOpen = false">
                <div class="w-full max-w-sm rounded-2xl border border-stone-200 bg-ivory p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="text-lg font-black">{{ catEditId ? 'Editar categoría' : 'Nueva categoría' }}</h2>
                        <button @click="catModalOpen = false" class="rounded-full px-2 py-0.5 text-stone-400 hover:bg-stone-100 hover:text-ink">✕</button>
                    </div>
                    <input v-model="catForm.name" type="text" placeholder="Nombre de la categoría" class="mt-4 w-full rounded-xl border-stone-300 bg-ivory text-sm"
                           @keyup.enter="submitCat" autofocus />
                    <InputError class="mt-1" :message="catForm.errors.name" />

                    <p class="mt-4 text-xs font-bold uppercase tracking-wider text-stone-400">Icono de uso</p>

                    <div class="mt-3 flex items-center gap-2">
                        <input ref="catIconInput" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="hidden" @change="uploadCatIcon" />
                        <button type="button" @click="catIconInput?.click()" :disabled="catIconUploading"
                                class="rounded-full border border-stone-300 px-3 py-1.5 text-xs font-semibold hover:bg-stone-100 disabled:opacity-50">
                            {{ catIconUploading ? 'Subiendo…' : 'Subir icono propio' }}
                        </button>
                        <CategoryIcon v-if="catForm.icon" :icon="catForm.icon" size="h-8 w-8" icon-size="h-5 w-5" />
                        <DownloadFile v-if="catForm.icon && (catForm.icon.startsWith('/storage') || catForm.icon.startsWith('http'))" :url="catForm.icon" />
                    </div>
                    <InputError class="mt-1" :message="catForm.errors.icon" />

                    <div class="mt-4 flex justify-end gap-2">
                        <button @click="catModalOpen = false" class="rounded-full border border-stone-300 px-4 py-1.5 text-sm font-semibold hover:bg-stone-100">Cancelar</button>
                        <button @click="submitCat" :disabled="catForm.processing" class="rounded-full bg-verde px-4 py-1.5 text-sm font-semibold text-ivory hover:bg-verde-dark">
                            {{ catEditId ? (catForm.processing ? 'Guardando…' : 'Guardar') : 'Agregar' }}
                        </button>
                    </div>

                    <div v-if="categories.length" class="mt-4 max-h-56 overflow-y-auto border-t border-stone-200 pt-3">
                        <p class="px-1 pb-1 text-xs font-bold uppercase tracking-wider text-stone-400">Categorías existentes</p>
                        <div v-for="c in categories" :key="c.id" class="flex items-center justify-between gap-2 px-1 py-1.5">
                            <span class="flex min-w-0 items-center gap-2">
                                <CategoryIcon v-if="c.icon" :icon="c.icon" class="shrink-0 text-verde" />
                                <span class="truncate text-sm text-stone-700">{{ c.name }}</span>
                                <DownloadFile v-if="c.icon && (c.icon.startsWith('/storage') || c.icon.startsWith('http'))" :url="c.icon" />
                            </span>
                            <span class="flex shrink-0 items-center gap-1">
                                <button @click="editCat(c)" aria-label="Editar categoría {{ c.name }}"
                                        class="rounded-full p-1.5 text-stone-400 transition hover:bg-verde/10 hover:text-verde">
                                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                </button>
                                <button @click="destroyCategory(c)" aria-label="Eliminar categoría {{ c.name }}"
                                        class="rounded-full p-1.5 text-stone-400 transition hover:bg-verde/10 hover:text-verde">
                                    <AppIcon name="trash" size="h-4 w-4" />
                                </button>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="colorModalOpen" class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4" @click.self="colorModalOpen = false">
                <div class="w-full max-w-sm rounded-2xl border border-stone-200 bg-ivory p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="text-lg font-black">{{ colorEditId ? 'Editar color' : 'Nuevo color' }}</h2>
                        <button @click="colorModalOpen = false" class="rounded-full px-2 py-0.5 text-stone-400 hover:bg-stone-100 hover:text-ink">✕</button>
                    </div>
                    <input v-model="colorForm.name" type="text" placeholder="Nombre del color" class="mt-4 w-full rounded-xl border-stone-300 bg-ivory text-sm"
                           @keyup.enter="submitColor" autofocus />
                    <InputError class="mt-1" :message="colorForm.errors.name" />

                    <p class="mt-4 text-xs font-bold uppercase tracking-wider text-stone-400">Color de la bolita</p>
                    <p class="mt-1 text-xs text-stone-500">Elegí el color o pegá el código hex (#RRGGBB) para que se vea como puntito en las tarjetas.</p>

                    <div class="mt-3 flex items-center gap-3">
                        <input :value="validHex(colorForm.hex)" @input="colorForm.hex = $event.target.value" type="color" class="h-9 w-12 shrink-0 cursor-pointer rounded-lg border border-stone-300 bg-ivory p-0.5" />
                        <input v-model="colorForm.hex" type="text" placeholder="#CCCCCC" inputmode="url" class="w-full rounded-xl border-stone-300 bg-ivory text-sm font-mono" />
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-stone-300/60" :style="{ backgroundColor: colorForm.hex || '#CCCCCC' }"></span>
                    </div>
                    <InputError class="mt-1" :message="colorForm.errors.hex" />

                    <div class="mt-4 flex justify-end gap-2">
                        <button @click="colorModalOpen = false" class="rounded-full border border-stone-300 px-4 py-1.5 text-sm font-semibold hover:bg-stone-100">Cancelar</button>
                        <button @click="submitColor" :disabled="colorForm.processing" class="rounded-full bg-verde px-4 py-1.5 text-sm font-semibold text-ivory hover:bg-verde-dark">
                            {{ colorEditId ? (colorForm.processing ? 'Guardando…' : 'Guardar') : 'Agregar' }}
                        </button>
                    </div>
                    <div v-if="colors.length" class="mt-4 max-h-56 overflow-y-auto border-t border-stone-200 pt-3">
                        <p class="px-1 pb-1 text-xs font-bold uppercase tracking-wider text-stone-400">Colores existentes</p>
                        <div v-for="c in colors" :key="c.id" class="flex items-center justify-between gap-2 px-1 py-1.5">
                            <span class="flex min-w-0 items-center gap-2">
                                <span class="h-4 w-4 shrink-0 rounded-full border border-stone-300"
                                      :class="c.hex ? '' : 'bg-stone-100'"
                                      :style="c.hex ? { backgroundColor: c.hex } : {}"
                                      :title="c.hex ?? 'Sin color cargado'"></span>
                                <span class="truncate text-sm text-stone-700">{{ c.name }}</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-1">
                                <button @click="editColor(c)" aria-label="Editar color {{ c.name }}"
                                        class="rounded-full p-1.5 text-stone-400 transition hover:bg-verde/10 hover:text-verde">
                                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                </button>
                                <button @click="destroyColor(c)" aria-label="Eliminar color {{ c.name }}"
                                        class="rounded-full p-1.5 text-stone-400 transition hover:bg-verde/10 hover:text-verde">
                                    <AppIcon name="trash" size="h-4 w-4" />
                                </button>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <ConfirmDialog :open="confirmState.open" title="Eliminar" :message="confirmState.message"
                           @confirm="runConfirm" @cancel="cancelConfirm" />
        </div>
    </StoreLayout>
</template>