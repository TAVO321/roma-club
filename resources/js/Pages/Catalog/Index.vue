<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useDebouncedSearch } from '../../composables/useDebouncedSearch';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import ProductCard from '../../Components/ProductCard.vue';
import Pagination from '../../Components/Pagination.vue';
import { useFavorites } from '../../composables/useLocal';
import { useFestivity } from '../../composables/useFestivity.js';

const { active } = useFestivity();

const props = defineProps({
    products: Object,
    filters: Object,
    brands: Array,
    categories: Array,
    genders: Array,
    colors: Array,
    sizes: Array,
});

const { isFav, toggleFav } = useFavorites();

const brand = ref(props.filters?.brand ?? '');
const category = ref(props.filters?.category ?? '');
const gender = ref(props.filters?.gender ?? '');
const color = ref(props.filters?.color ?? '');
const size = ref(props.filters?.size ?? '');
const sort = ref(props.filters?.sort ?? 'latest');
const dir = ref(props.filters?.dir ?? 'desc');
const isFiltering = ref(false);

function apply() {
    isFiltering.value = true;
    router.get(route('products.index'), {
        search: search.value || undefined,
        brand: brand.value || undefined,
        category: category.value || undefined,
        gender: gender.value || undefined,
        color: color.value || undefined,
        size: size.value || undefined,
        sort: sort.value,
        dir: dir.value,
    }, { preserveState: true, replace: true, only: ['products', 'filters'] });
}

function clear() {
    search.value = ''; brand.value = ''; category.value = '';
    gender.value = ''; color.value = ''; size.value = '';
    sort.value = 'latest'; dir.value = 'desc';
    cancel();
    apply();
}

const { search, cancel } = useDebouncedSearch(props.filters?.search ?? '', apply);

watch(() => props.products.data, () => { isFiltering.value = false; });

function dirLabel() { return dir.value === 'asc' ? '↑' : '↓'; }
</script>

<template>
    <StoreLayout>
        <div class="min-h-screen" :class="{ 'hween-difuso': active }">
        <div class="mx-auto max-w-7xl px-4 py-8">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Todos los modelos</p>
                    <h1 class="text-4xl font-black tracking-tight" :class="{ 'text-ivory': active }">
                        Catálogo
                    </h1>
                </div>
                <span class="text-sm" :class="active ? 'text-stone-300' : 'text-stone-500'">{{ products.total }} artículos</span>
            </div>

            <div class="mb-8 flex flex-col gap-3 pb-6 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-4 lg:flex-nowrap"
                 :class="active ? 'rounded-2xl border border-stone-200 bg-ivory p-4 shadow-sm' : 'border-b border-stone-200'">
                <input v-model="search" type="text" placeholder="Buscar por nombre, marca..."
                       class="w-full border-0 border-b-2 border-stone-200 bg-transparent pb-1 text-base focus:border-ink focus:outline-none focus:ring-0 sm:w-52 md:text-sm" />
                <select v-model="brand" @change="apply" class="cursor-pointer border-0 border-b-2 border-stone-200 bg-transparent pb-1 text-base focus:border-ink focus:outline-none focus:ring-0 md:text-sm">
                    <option value="">Marca</option>
                    <option v-for="b in brands" :key="b" :value="b">{{ b }}</option>
                </select>
                <select v-model="category" @change="apply" class="cursor-pointer border-0 border-b-2 border-stone-200 bg-transparent pb-1 text-base focus:border-ink focus:outline-none focus:ring-0 md:text-sm">
                    <option value="">Categoría</option>
                    <option v-for="c in categories" :key="c.id" :value="c.name">{{ c.name }}</option>
                </select>
                <select v-model="gender" @change="apply" class="cursor-pointer capitalize border-0 border-b-2 border-stone-200 bg-transparent pb-1 text-base focus:border-ink focus:outline-none focus:ring-0 md:text-sm">
                    <option value="">Género</option>
                    <option v-for="g in genders" :key="g" :value="g">{{ g }}</option>
                </select>
                <select v-model="color" @change="apply" class="cursor-pointer capitalize border-0 border-b-2 border-stone-200 bg-transparent pb-1 text-base focus:border-ink focus:outline-none focus:ring-0 md:text-sm">
                    <option value="">Color</option>
                    <option v-for="c in colors" :key="c" :value="c">{{ c }}</option>
                </select>
                <select v-model="size" @change="apply" class="cursor-pointer border-0 border-b-2 border-stone-200 bg-transparent pb-1 text-base focus:border-ink focus:outline-none focus:ring-0 md:text-sm">
                    <option value="">Talla</option>
                    <option v-for="s in sizes" :key="s" :value="s">{{ s }}</option>
                </select>
                <div class="flex items-center gap-2">
                    <select v-model="sort" @change="apply" class="cursor-pointer border-0 border-b-2 border-stone-200 bg-transparent pb-1 text-base focus:border-ink focus:outline-none focus:ring-0 md:text-sm">
                        <option value="latest">Más nuevos</option>
                        <option value="price">Precio</option>
                        <option value="name">Nombre</option>
                    </select>
                    <button @click="dir = dir === 'asc' ? 'desc' : 'asc'; apply()" class="rounded-full border border-stone-300 px-3 py-0.5 text-sm hover:bg-stone-100">{{ dirLabel() }}</button>
                    <button v-if="search || brand || category || gender || color || size || sort !== 'latest' || dir !== 'desc'" @click="clear" class="rounded-full border border-stone-300 px-3 py-0.5 text-sm hover:bg-stone-100">Limpiar</button>
                </div>
            </div>

            <div class="relative">
                <div :aria-busy="isFiltering" class="transition-opacity duration-200"
                     :class="isFiltering ? 'pointer-events-none opacity-40' : 'opacity-100'">
                    <div v-if="products.data.length" class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                        <ProductCard v-for="p in products.data" :key="p.id" :product="p" :state="p.state" :show-fav="true" :is-fav="isFav(p.id)" @toggle-fav="toggleFav" />
                    </div>

                    <div v-else class="rounded-2xl border border-stone-200 bg-ivory py-20 text-center">
                        <p class="text-lg font-bold">No encontramos artículos con esos filtros</p>
                        <p class="text-sm text-stone-500">Probá quitar algún filtro o cambiar la búsqueda.</p>
                    </div>
                </div>

                <div v-if="isFiltering" class="pointer-events-none absolute inset-x-0 top-6 flex justify-center">
                    <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-ink border-t-transparent"></div>
                </div>
            </div>

            <Pagination
                v-if="products.last_page > 1"
                :last-page="products.last_page"
                :current-page="products.current_page"
                :links="products.links"
                active-class="border-ink bg-ink text-ivory"
                inactive-class="border-stone-300 hover:border-ink"
            />
        </div>
        </div>
    </StoreLayout>
</template>