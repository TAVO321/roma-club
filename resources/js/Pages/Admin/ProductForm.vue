<script setup>
import { computed, reactive, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import CategoryIcon from '../../Components/CategoryIcon.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import AppIcon from '../../Components/AppIcon.vue';

const EU_SIZES = ['35','35.5','36','36.5','37','37.5','38','38.5','39','39.5','40','40.5','41','41.5','42','42.5','43','43.5','44','44.5','45','45.5','46'];

const props = defineProps({
    product: Object,
    brands: Array,
    categories: Array,
    colors: Array,
});

const form = reactive({
    name: props.product?.name ?? '',
    brand: props.product?.brand ?? '',
    gender: props.product?.gender ?? '',
    color: props.product?.color ?? '',
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    compare_at_price: props.product?.compare_at_price ?? '',
    active: props.product?.active ?? true,
    featured: props.product?.featured ?? false,
});

const selectedCategories = ref(props.product?.category_ids ?? []);
const catOpen = ref(false);

const imageRows = ref(
    props.product?.images?.length
        ? props.product.images.map((i) => i.url)
        : props.product?.image
            ? [props.product.image]
            : [],
);

function addImage() { imageRows.value.push(''); }
function removeImage(i) { imageRows.value.splice(i, 1); }
function moveImage(i, dir) {
    const j = i + dir;
    if (j < 0 || j >= imageRows.value.length) return;
    const [img] = imageRows.value.splice(i, 1);
    imageRows.value.splice(j, 0, img);
}

const uploading = ref(false);
const uploadError = ref('');
const fileInput = ref(null);

function resizeImage(file) {
    return new Promise((resolve) => {
        const image = new Image();
        const url = URL.createObjectURL(file);
        image.onload = () => {
            const max = 2200;
            const scale = Math.min(1, max / Math.max(image.naturalWidth, image.naturalHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(image.naturalWidth * scale);
            canvas.height = Math.round(image.naturalHeight * scale);
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
            URL.revokeObjectURL(url);
            canvas.toBlob((blob) => resolve(blob ?? file), 'image/jpeg', 0.85);
        };
        image.onerror = () => {
            URL.revokeObjectURL(url);
            resolve(file);
        };
        image.src = url;
    });
}

const BROWSER_DECODABLE = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

function prepareFile(file) {
    if (BROWSER_DECODABLE.includes(file.type)) {
        return resizeImage(file).then((blob) => {
            if (blob === file) return file;
            return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
        });
    }
    return Promise.resolve(file);
}

async function uploadFile(file) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const body = new FormData();
    body.append('image', file);
    const res = await fetch(route('admin.images.upload'), {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf },
        body,
    });
    const data = await res.json();
    if (!res.ok || !data.url) throw new Error('upload failed');
    return data.url;
}

async function uploadImage(event) {
    const files = Array.from(event.target.files ?? []);
    event.target.value = '';
    if (!files.length) return;

    uploading.value = true;
    uploadError.value = '';
    const total = files.length;
    const queue = files.slice();
    let nextIndex = imageRows.value.length;
    let failures = 0;
    let done = 0;

    const worker = async () => {
        while (queue.length) {
            const file = queue.shift();
            const insertAt = nextIndex++;
            try {
                const prepared = await prepareFile(file);
                const url = await uploadFile(prepared);
                imageRows.value.splice(insertAt, 0, url);
            } catch (err) {
                failures += 1;
            } finally {
                done += 1;
            }
        }
    };

    await Promise.all(Array.from({ length: Math.min(3, total) }, () => worker()));

    uploading.value = false;
    if (failures) {
        uploadError.value = failures === total
            ? 'No se pudieron subir las imágenes. Volvé a intentarlo.'
            : `${failures} de ${total} imágenes no se pudieron subir.`;
    }
}

const sizeRows = ref(Object.entries(props.product?.sizes ?? {}).map(([size, stock]) => ({ size, stock })));
const productSizeKeys = Object.keys(props.product?.sizes ?? {});
const hasSizes = ref(productSizeKeys.some((k) => k !== ''));
const directStock = ref(productSizeKeys.length && productSizeKeys[0] === '' ? (props.product?.sizes ?? {})[''] : 0);

const isEdit = computed(() => !!props.product);

const colorModalOpen = ref(false);
const colorForm = useForm({ name: '' });
const colorEditId = ref(null);
const confirmState = ref({ open: false, message: '', action: null });

function newColor() {
    colorForm.reset();
    colorEditId.value = null;
    colorModalOpen.value = true;
}

function editColor(c) {
    colorForm.reset();
    colorForm.name = c.name;
    colorEditId.value = c.id;
    colorModalOpen.value = true;
}

function submitColor() {
    if (!colorForm.name.trim()) return;
    const routeName = colorEditId.value ? 'admin.catalog.colors.update' : 'admin.catalog.colors.store';
    const method = colorEditId.value ? 'patch' : 'post';
    colorForm[method](route(routeName, colorEditId.value ?? undefined), {
        preserveState: true,
        onSuccess: () => {
            colorForm.reset();
            colorEditId.value = null;
            colorModalOpen.value = false;
            router.reload({ only: ['colors'] });
        },
    });
}

function destroyColor(c) {
    confirmState.value = { open: true, message: `¿Eliminar el color «${c.name}»?`, action: () => {
        router.delete(route('admin.catalog.colors.destroy', c.id), { preserveScroll: true });
    } };
}

function runConfirm() {
    confirmState.value.action?.();
    confirmState.value.open = false;
}

function cancelConfirm() {
    confirmState.value = { open: false, message: '', action: null };
}

function addSize() { sizeRows.value.push({ size: '', stock: 0 }); }
function addQuickSize(size) {
    if (!sizeRows.value.some((r) => r.size === size)) {
        sizeRows.value.push({ size, stock: 0 });
    }
}
function removeSize(i) { sizeRows.value.splice(i, 1); }

function payload() {
    const sizes = {};
    if (hasSizes.value) {
        const seen = new Set();
        for (const row of sizeRows.value) {
            if (!row.size || seen.has(row.size)) continue;
            seen.add(row.size);
            sizes[row.size] = row.stock;
        }
    } else {
        sizes[''] = directStock.value;
    }
    const images = imageRows.value.map((url) => url.trim()).filter(Boolean);
    return { ...form, category_ids: selectedCategories.value, images, sizes, price: Number(form.price) || 0 };
}

function submit() {
    const p = payload();
    if (isEdit.value) {
        router.patch(route('admin.products.update', props.product.id), p);
    } else {
        router.post(route('admin.products.store'), p);
    }
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-3xl px-4 py-8">
            <Link :href="route('admin.products')" class="text-sm text-stone-500 hover:text-ink">← Productos</Link>
            <h1 class="mt-1 text-3xl font-black">{{ isEdit ? 'Editar producto' : 'Nuevo producto' }}</h1>

            <form class="mt-6 space-y-5" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-sm font-semibold">Nombre *</label>
                    <input v-model="form.name" required type="text" placeholder="Air Max 90, Chuck Taylor..."
                           class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Marca</label>
                        <select v-model="form.brand" class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900">
                            <option value="">Sin marca</option>
                            <option v-for="b in brands" :key="b" :value="b">{{ b }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Categorías <span class="font-normal text-stone-400">(podés elegir varias)</span></label>
                        <div class="relative">
                            <button type="button" @click="catOpen = !catOpen"
                                    class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-300 bg-ivory px-3 py-2 text-left text-stone-900">
                                <span v-if="selectedCategories.length" class="flex flex-wrap items-center gap-1.5">
                                    <span v-for="id in selectedCategories" :key="id" class="inline-flex items-center gap-1 rounded-full bg-bone px-2 py-0.5 text-xs">
                                        <CategoryIcon v-if="categories.find((c) => c.id === id)?.icon" :icon="categories.find((c) => c.id === id).icon"
                                                      class="shrink-0 text-verde" icon-size="h-3.5 w-3.5" />
                                        {{ categories.find((c) => c.id === id)?.name }}
                                    </span>
                                </span>
                                <span v-else class="text-stone-400">Elegí un desplegable de categorías…</span>
                                <span class="shrink-0 text-xs text-stone-400">{{ catOpen ? '▲' : '▼' }}</span>
                            </button>
                            <div v-if="catOpen" class="absolute z-10 mt-1 w-full rounded-xl border border-stone-200 bg-white p-2 shadow-lg">
                                <label v-for="c in categories" :key="c.id"
                                       class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-bone">
                                    <input v-model="selectedCategories" type="checkbox" :value="c.id"
                                           class="rounded border-stone-300 text-verde focus:ring-verde" />
                                    <CategoryIcon v-if="c.icon" :icon="c.icon" class="shrink-0 text-verde" icon-size="h-4 w-4" />
                                    {{ c.name }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Género</label>
                        <select v-model="form.gender" class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900">
                            <option value="">Sin género</option>
                            <option value="hombre">Hombre</option>
                            <option value="mujer">Mujer</option>
                            <option value="niños">Niños</option>
                            <option value="unisex">Unisex</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Color</label>
                        <div class="flex gap-2">
                            <select v-model="form.color" class="flex-1 rounded-xl border-stone-300 bg-ivory text-stone-900">
                                <option value="">Sin color</option>
                                <option v-for="c in colors" :key="c.id" :value="c.name">{{ c.name }}</option>
                            </select>
                            <button type="button" @click="newColor" class="shrink-0 rounded-xl border border-stone-300 px-3 text-sm font-semibold hover:border-stone-400">+ Color</button>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Descripción</label>
                    <textarea v-model="form.description" rows="3" placeholder="Material, usos, presentación..."
                              class="w-full resize-y rounded-xl border-stone-300 bg-ivory text-stone-900"></textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Precio ($) *</label>
                        <input v-model="form.price" required type="number" step="0.01" min="0"
                               class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900" />
                    </div>
                    <div v-if="isEdit">
                        <label class="mb-1 block text-sm font-semibold">Precio anterior ($) <span class="font-normal text-stone-400">para ofertas</span></label>
                        <input v-model="form.compare_at_price" type="number" step="0.01" min="0" placeholder="Vacío = sin oferta"
                               class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900" />
                    </div>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="text-sm font-semibold">Imágenes <span class="font-normal text-stone-400">(primera = portada)</span></label>
                        <div class="flex gap-2">
                            <button type="button" @click="fileInput?.click()" :disabled="uploading"
                                    class="rounded-full bg-ink px-3 py-1 text-xs font-bold text-ivory transition hover:bg-verde-dark disabled:opacity-50">
                                {{ uploading ? 'Subiendo…' : '⬆ Subir desde tu PC' }}
                            </button>
                            <button type="button" @click="addImage" class="rounded-full border border-verde/50 px-3 py-1 text-xs text-verde transition hover:bg-verde/10">+ Pegar URL</button>
                        </div>
                        <input ref="fileInput" type="file" accept="image/*" multiple class="hidden" @change="uploadImage" />
                    </div>
                    <p v-if="uploadError" class="mt-2 text-xs font-semibold text-verde" role="alert">{{ uploadError }}</p>
                    <div class="space-y-2">
                        <div v-for="(img, i) in imageRows" :key="i" class="flex items-center gap-2 rounded-xl border border-stone-200 bg-bone p-2">
                            <img v-if="img.trim()" :src="img.trim()" alt="vista previa"
                                 class="h-12 w-12 shrink-0 rounded-lg object-cover" />
                            <div v-else class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-stone-200 text-sm text-stone-400">
                                <span v-text="i + 1"></span>
                            </div>
                            <input v-model="imageRows[i]" type="url" placeholder="https://..." inputmode="url"
                                   class="w-full rounded-lg border-stone-300 bg-ivory text-stone-900" />
                            <button type="button" title="Subir" :disabled="i === 0" @click="moveImage(i, -1)"
                                    class="rounded-lg px-2 py-1 text-stone-500 transition hover:text-ink disabled:opacity-30">↑</button>
                            <button type="button" title="Bajar" :disabled="i === imageRows.length - 1" @click="moveImage(i, 1)"
                                    class="rounded-lg px-2 py-1 text-stone-500 transition hover:text-ink disabled:opacity-30">↓</button>
                            <button type="button" title="Quitar" @click="removeImage(i)"
                                    class="rounded-lg px-2.5 py-1 text-verde-dark transition hover:bg-verde/10">×</button>
                        </div>
                        <p class="text-xs text-stone-500">Subí imágenes desde tu PC (podés elegir varias a la vez, se guardan en el servidor) o pegá URLs externas. Podés ordenarlas con ↑ ↓; la primera es la portada.</p>
                    </div>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="text-sm font-semibold">Stock</label>
                    </div>

                    <div class="mb-3 flex gap-2">
                        <button type="button" @click="hasSizes = true; if (!sizeRows.length) addSize()"
                                class="rounded-full px-4 py-1.5 text-xs font-bold transition"
                                :class="hasSizes ? 'bg-ink text-ivory' : 'border border-stone-300 hover:border-ink'">
                            Tiene medidas / variantes
                        </button>
                        <button type="button" @click="directStock = sizeRows.reduce((a, r) => a + Number(r.stock || 0), 0); hasSizes = false; sizeRows = []"
                                class="rounded-full px-4 py-1.5 text-xs font-bold transition"
                                :class="!hasSizes ? 'bg-ink text-ivory' : 'border border-stone-300 hover:border-ink'">
                            Stock directo (sin variantes)
                        </button>
                    </div>

                    <template v-if="!hasSizes">
                        <div class="max-w-xs">
                            <label class="mb-1 block text-xs text-stone-500">Cantidad en stock</label>
                            <input v-model.number="directStock" type="number" min="0"
                                   class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900" />
                        </div>
                    </template>

                    <template v-else>
                        <div class="mb-3 flex flex-wrap gap-1.5">
                            <span class="text-xs font-semibold text-stone-500">Tallas EU:</span>
                            <button v-for="s in EU_SIZES" :key="s" type="button" @click="addQuickSize(s)"
                                    class="rounded-full px-2 py-0.5 text-[11px] font-bold transition"
                                    :class="sizeRows.some(r => r.size === s) ? 'bg-ink text-ivory' : 'border border-stone-300 hover:border-ink text-stone-600'">
                                {{ s }}
                            </button>
                        </div>
                        <div class="space-y-2">
                            <div v-for="(row, i) in sizeRows" :key="i" class="flex flex-wrap items-center gap-2">
                                <input v-model="row.size" type="text" placeholder="Medida (ej: 1/2')"
                                       class="min-w-0 flex-1 rounded-lg border-stone-300 bg-ivory text-stone-900 sm:w-32 sm:flex-none" />
                                <input v-model.number="row.stock" type="number" min="0" placeholder="Stock"
                                       class="min-w-0 flex-1 rounded-lg border-stone-300 bg-ivory text-stone-900 sm:w-28 sm:flex-none" />
                                <button type="button" @click="removeSize(i)" class="rounded-lg border border-verde/50 px-3 py-2 text-sm text-verde hover:bg-verde-dark/10">Quitar</button>
                            </div>
                            <button type="button" @click="addSize" class="text-xs text-verde hover:underline">+ Agregar medida manual</button>
                        </div>
                    </template>
                </div>

                <div class="flex flex-wrap gap-6">
                    <label class="flex items-center gap-2">
                        <input v-model="form.active" type="checkbox" class="rounded border-stone-300 bg-ivory text-verde focus:ring-verde" />
                        <span class="text-sm">Visible en la tienda</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input v-model="form.featured" type="checkbox" class="rounded border-stone-300 bg-ivory text-verde focus:ring-verde" />
                        <span class="text-sm">Destacado en Home</span>
                    </label>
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
                        <div class="mt-4 flex justify-end gap-2">
                            <button @click="colorModalOpen = false" class="rounded-full border border-stone-300 px-4 py-1.5 text-sm font-semibold hover:bg-stone-100">Cancelar</button>
                            <button @click="submitColor" :disabled="colorForm.processing" class="rounded-full bg-verde px-4 py-1.5 text-sm font-semibold text-ivory hover:bg-verde-dark">
                                {{ colorEditId ? (colorForm.processing ? 'Guardando…' : 'Guardar') : 'Agregar' }}
                            </button>
                        </div>
                        <div v-if="colors.length" class="mt-4 max-h-56 overflow-y-auto border-t border-stone-200 pt-3">
                            <p class="px-1 pb-1 text-xs font-bold uppercase tracking-wider text-stone-400">Colores existentes</p>
                            <div v-for="c in colors" :key="c.id" class="flex items-center justify-between gap-2 px-1 py-1.5">
                                <span class="truncate text-sm text-stone-700 capitalize">{{ c.name }}</span>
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

                <ConfirmDialog :open="confirmState.open" title="Eliminar color" :message="confirmState.message"
                               @confirm="runConfirm" @cancel="cancelConfirm" />

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 rounded-full bg-verde py-3 font-bold hover:bg-verde-dark">
                        {{ isEdit ? 'Guardar cambios' : 'Crear producto' }}
                    </button>
                    <Link :href="route('admin.products')" class="rounded-full border border-stone-300 px-6 py-3 font-semibold hover:border-stone-400">Cancelar</Link>
                </div>
            </form>
        </div>
    </StoreLayout>
</template>