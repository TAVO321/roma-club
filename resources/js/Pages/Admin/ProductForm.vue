<script setup>
import { computed, reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({
    product: Object,
    brands: Array,
    categories: Array,
});

const form = reactive({
    name: props.product?.name ?? '',
    brand: props.product?.brand ?? '',
    category: props.product?.category ?? '',
    gender: props.product?.gender ?? '',
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    compare_at_price: props.product?.compare_at_price ?? '',
    active: props.product?.active ?? true,
    featured: props.product?.featured ?? false,
});

const imageRows = ref(
    props.product?.images?.length
        ? props.product.images.map((i) => i.url)
        : props.product?.gallery?.length
            ? props.product.gallery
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
const fileInput = ref(null);

async function uploadImage(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    uploading.value = true;
    try {
        const body = new FormData();
        body.append('image', file);
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const res = await fetch(route('admin.images.upload'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
            body,
        });
        const data = await res.json();
        if (data.url) imageRows.value.push(data.url);
    } catch {
        /* ignore */
    } finally {
        uploading.value = false;
    }
}

const TALLAS_CALZADO = ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46'];
const TALLAS_ROPA = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];

function toggleTalla(talla) {
    const idx = sizeRows.value.findIndex((r) => r.size === talla);
    if (idx >= 0) {
        removeSize(idx);
    } else {
        sizeRows.value.push({ size: talla, stock: 0 });
    }
}

const sizeRows = ref(Object.entries(props.product?.sizes ?? {}).map(([size, stock]) => ({ size, stock })));
const isEdit = computed(() => !!props.product);

function addSize() { sizeRows.value.push({ size: '', stock: 0 }); }
function removeSize(i) { sizeRows.value.splice(i, 1); }

function payload() {
    const sizes = {};
    const seen = new Set();
    for (const row of sizeRows.value) {
        if (!row.size || seen.has(row.size)) continue;
        seen.add(row.size);
        sizes[row.size] = row.stock;
    }
    const images = imageRows.value.map((url) => url.trim()).filter(Boolean);
    return { ...form, images, sizes, price: Number(form.price) || 0 };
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
                    <input v-model="form.name" required type="text" placeholder="Zapatilla Roma Runner"
                           class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Marca</label>
                        <input v-model="form.brand" type="text" list="brands-list" placeholder="Elegí o escribí una marca..."
                               class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900" />
                        <datalist id="brands-list">
                            <option v-for="b in brands" :key="b" :value="b"></option>
                        </datalist>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Categoría</label>
                        <input v-model="form.category" type="text" list="categories-list" placeholder="Elegí o escribí una categoría..."
                               class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900" />
                        <datalist id="categories-list">
                            <option v-for="c in categories" :key="c" :value="c"></option>
                        </datalist>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Género</label>
                    <div class="flex gap-2">
                        <button type="button" v-for="g in ['hombre', 'mujer', 'unisex']" :key="g"
                                @click="form.gender = g"
                                class="flex-1 rounded-xl border py-2 text-sm font-semibold"
                                :class="form.gender === g ? 'border-bordeaux bg-bordeaux/10 text-bordeaux-dark' : 'border-stone-300 hover:border-stone-400'">
                            {{ g }}
                        </button>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Descripción</label>
                    <textarea v-model="form.description" rows="3" placeholder="Materiales, estilo, usos..."
                              class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900"></textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Precio ($) *</label>
                        <input v-model="form.price" required type="number" step="0.01" min="0"
                               class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Precio anterior ($)</label>
                        <input v-model="form.compare_at_price" type="number" step="0.01" min="0"
                               class="w-full rounded-xl border-stone-300 bg-ivory text-stone-900" />
                    </div>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="text-sm font-semibold">Imágenes <span class="font-normal text-stone-400">(primera = portada)</span></label>
                        <div class="flex gap-2">
                            <button type="button" @click="fileInput?.click()" :disabled="uploading"
                                    class="rounded-full bg-ink px-3 py-1 text-xs font-bold text-ivory transition hover:bg-bordeaux-dark disabled:opacity-50">
                                {{ uploading ? 'Subiendo…' : '⬆ Subir desde tu PC' }}
                            </button>
                            <button type="button" @click="addImage" class="rounded-full border border-bordeaux/50 px-3 py-1 text-xs text-bordeaux transition hover:bg-bordeaux/10">+ Pegar URL</button>
                        </div>
                        <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="uploadImage" />
                    </div>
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
                                    class="rounded-lg px-2.5 py-1 text-bordeaux-dark transition hover:bg-bordeaux/10">×</button>
                        </div>
                        <p class="text-xs text-stone-500">Subí imágenes desde tu PC (se guardan en el servidor) o pegá URLs externas. Podés ordenarlas con ↑ ↓; la primera es la portada.</p>
                    </div>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="text-sm font-semibold">Tallas y stock</label>
                        <button type="button" @click="addSize" class="rounded-full border border-emerald-600/50 px-3 py-1 text-xs text-emerald-600 hover:bg-emerald-600/10">+ Agregar talla</button>
                    </div>
                    <div class="mb-3 rounded-xl border border-stone-200 bg-bone p-3">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-stone-500">Tocá para agregar:</p>
                        <div class="flex flex-wrap gap-1.5">
                            <button v-for="t in TALLAS_CALZADO" :key="t" type="button" @click="toggleTalla(t)"
                                    class="rounded-full border px-2.5 py-1 text-xs font-bold transition"
                                    :class="sizeRows.some((r) => r.size === t) ? 'border-ink bg-ink text-ivory' : 'border-stone-300 hover:border-ink'">
                                {{ t }}
                            </button>
                            <span class="mx-1 self-center text-xs text-stone-400">|</span>
                            <button v-for="t in TALLAS_ROPA" :key="t" type="button" @click="toggleTalla(t)"
                                    class="rounded-full border px-2.5 py-1 text-xs font-bold transition"
                                    :class="sizeRows.some((r) => r.size === t) ? 'border-ink bg-ink text-ivory' : 'border-stone-300 hover:border-ink'">
                                {{ t }}
                            </button>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div v-for="(row, i) in sizeRows" :key="i" class="flex items-center gap-2">
                            <input v-model="row.size" type="text" placeholder="Talla (ej: 42)"
                                   class="w-32 rounded-lg border-stone-300 bg-ivory text-stone-900" />
                            <input v-model.number="row.stock" type="number" min="0" placeholder="Stock"
                                   class="w-28 rounded-lg border-stone-300 bg-ivory text-stone-900" />
                            <button type="button" @click="removeSize(i)" class="rounded-lg border border-bordeaux/50 px-2 py-1 text-bordeaux hover:bg-bordeaux-dark/10">Quitar</button>
                        </div>
                        <p v-if="!sizeRows.length" class="text-sm text-stone-500">Producto sin tallas (talla única).</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-6">
                    <label class="flex items-center gap-2">
                        <input v-model="form.active" type="checkbox" class="rounded border-stone-300 bg-ivory text-bordeaux focus:ring-bordeaux" />
                        <span class="text-sm">Visible en la tienda</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input v-model="form.featured" type="checkbox" class="rounded border-stone-300 bg-ivory text-bordeaux focus:ring-bordeaux" />
                        <span class="text-sm">Destacado en Home</span>
                    </label>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 rounded-full bg-bordeaux py-3 font-bold hover:bg-bordeaux-dark">
                        {{ isEdit ? 'Guardar cambios' : 'Crear producto' }}
                    </button>
                    <Link :href="route('admin.products')" class="rounded-full border border-stone-300 px-6 py-3 font-semibold hover:border-stone-400">Cancelar</Link>
                </div>
            </form>
        </div>
    </StoreLayout>
</template>