<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { useFavorites } from '../../composables/useLocal';

const props = defineProps({
    products: Object,
    filters: Object,
    brands: Array,
    categories: Array,
});

const { isFav, toggleFav } = useFavorites();
const { money } = useMoney();

const search = ref(props.filters?.search ?? '');
const brand = ref(props.filters?.brand ?? '');
const category = ref(props.filters?.category ?? '');
const gender = ref(props.filters?.gender ?? '');
const sort = ref(props.filters?.sort ?? 'latest');
const dir = ref(props.filters?.dir ?? 'desc');
const isFiltering = ref(false);

let timeout = null;

function apply() {
    isFiltering.value = true;
    router.get(route('products.index'), {
        search: search.value || undefined,
        brand: brand.value || undefined,
        category: category.value || undefined,
        gender: gender.value || undefined,
        sort: sort.value,
        dir: dir.value,
    }, { preserveState: true, replace: true });
}

function clear() {
    search.value = ''; brand.value = ''; category.value = ''; gender.value = '';
    sort.value = 'latest'; dir.value = 'desc';
    apply();
}

watch(search, () => { clearTimeout(timeout); timeout = setTimeout(apply, 350); });

watch(() => props.products.data, () => { isFiltering.value = false; });

function dirLabel() { return dir.value === 'asc' ? '↑' : '↓'; }
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Todos los modelos</p>
                    <h1 class="text-4xl font-black tracking-tight">Catálogo</h1>
                </div>
                <span class="text-sm text-stone-500">{{ products.total }} calzados disponibles</span>
            </div>

            <div class="mb-8 grid gap-3 border-b border-stone-200 pb-6 md:grid-cols-6">
                <input v-model="search" type="text" placeholder="Buscar por nombre, marca... "
                       class="md:col-span-2 border-0 border-b-2 border-stone-200 bg-transparent pb-1 focus:border-ink focus:ring-0 focus:outline-none" />
                <select v-model="brand" @change="apply" class="cursor-pointer border-0 border-b-2 border-stone-200 bg-transparent pb-1 focus:border-ink focus:ring-0 focus:outline-none">
                    <option value="">Todas las marcas</option>
                    <option v-for="b in brands" :key="b" :value="b">{{ b }}</option>
                </select>
                <select v-model="category" @change="apply" class="cursor-pointer border-0 border-b-2 border-stone-200 bg-transparent pb-1 focus:border-ink focus:ring-0 focus:outline-none">
                    <option value="">Todas las categorías</option>
                    <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                </select>
                <select v-model="gender" @change="apply" class="cursor-pointer border-0 border-b-2 border-stone-200 bg-transparent pb-1 focus:border-ink focus:ring-0 focus:outline-none">
                    <option value="">Género</option>
                    <option value="hombre">Hombre</option>
                    <option value="mujer">Mujer</option>
                    <option value="unisex">Unisex</option>
                </select>
                <div class="flex gap-2">
                    <select v-model="sort" @change="apply" class="cursor-pointer border-0 border-b-2 border-stone-200 bg-transparent pb-1 focus:border-ink focus:ring-0 focus:outline-none">
                        <option value="latest">Más nuevos</option>
                        <option value="price">Precio</option>
                        <option value="name">Nombre</option>
                    </select>
                    <button @click="dir = dir === 'asc' ? 'desc' : 'asc'; apply()" class="rounded-full border border-stone-300 px-3 py-0.5 text-sm hover:bg-stone-100">{{ dirLabel() }}</button>
                    <button v-if="search || brand || category || gender || size" @click="clear" class="rounded-full border border-stone-300 px-3 py-0.5 text-sm hover:bg-stone-100">Limpiar</button>
                </div>
            </div>

            <div v-if="isFiltering" class="py-20 text-center text-stone-500">
                <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-ink border-t-transparent"></div>
            </div>

            <div v-else-if="products.data.length" class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                <div v-for="p in products.data" :key="p.id" class="group relative overflow-hidden rounded-xl border border-stone-200 bg-ivory transition hover:-translate-y-1 hover:shadow-xl">
                    <Link :href="route('products.show', p.slug)" class="block">
                        <div class="overflow-hidden bg-bone">
                            <img :src="p.image" :alt="p.name" class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105" />
                        </div>
                        <div class="p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">{{ p.brand }}</p>
                            <p class="mt-0.5 truncate font-bold">{{ p.name }}</p>
                            <div class="mt-1 flex items-center gap-2">
                                <p class="text-sm font-black">{{ money(p.price) }}</p>
                                <p v-if="p.compare_at_price" class="text-xs text-stone-400 line-through">{{ money(p.compare_at_price) }}</p>
                            </div>
                        </div>
                    </Link>
                    <div class="absolute left-3 top-3 flex flex-col gap-1.5">
                        <span v-if="p.compare_at_price" class="w-max rounded-full bg-bordeaux px-2 py-0.5 text-[10px] font-bold text-ivory">Oferta</span>
                        <span v-if="p.stock_total > 0 && p.stock_total <= 5" class="w-max rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-bold text-ink">¡Últimas {{ p.stock_total }}!</span>
                        <span v-if="p.stock_total <= 0" class="w-max rounded-full bg-ink/80 px-2 py-0.5 text-[10px] font-bold text-ivory">Sin stock</span>
                    </div>
                    <button @click="toggleFav(p.id)"
                            :class="isFav(p.id) ? 'bg-ink text-ivory' : 'bg-ivory/90 text-stone-500 hover:text-ink'"
                            class="absolute right-3 top-3 grid h-8 w-8 place-items-center rounded-full shadow"
                            title="Agregar a favoritos">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" :fill="isFav(p.id) ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.3 12.7l7.1 7.1a1 1 0 001.4 0l7.1-7.1a5 5 0 00-7.1-7.1l-.7.7-.7-.7a5 5 0 00-7.1 7.1z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div v-else class="rounded-2xl border border-stone-200 bg-ivory py-20 text-center">
                <p class="text-lg font-bold">No encontramos calzados con esos filtros</p>
                <p class="text-sm text-stone-500">Probá quitar algún filtro o cambiar la búsqueda.</p>
            </div>

            <div v-if="products.last_page > 1" class="mt-10 flex justify-center gap-2">
                <Link v-for="page in products.last_page" :key="page"
                      :href="products.links[page]?.url ?? '#'"
                      class="grid h-9 w-9 place-items-center rounded-full border text-sm"
                      :class="page === products.current_page ? 'border-ink bg-ink text-ivory' : 'border-stone-300 hover:border-ink'">
                    {{ page }}
                </Link>
            </div>
        </div>
    </StoreLayout>
</template>