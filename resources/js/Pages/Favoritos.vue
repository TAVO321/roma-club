<script setup>
import { ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useMoney } from '../composables/useMoney.js';
import StoreLayout from '../Layouts/StoreLayout.vue';
import { useFavorites } from '../composables/useLocal';

const { favorites, toggleFav } = useFavorites();
const { money } = useMoney();
const products = ref([]);
const loading = ref(true);
const empty = ref(false);

async function load() {
    const ids = favorites.value;
    if (!ids.length) {
        products.value = [];
        empty.value = true;
        loading.value = false;
        return;
    }
    loading.value = true;
    empty.value = false;
    try {
        const res = await fetch('/api/favoritos?ids=' + encodeURIComponent(ids.join(',')));
        const data = await res.json();
        products.value = data.products ?? [];
        empty.value = products.value.length === 0;
    } catch {
        products.value = [];
        empty.value = true;
    } finally {
        loading.value = false;
    }
}

watch(favorites, load, { deep: true });
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-5xl px-4 py-10">
            <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Guardados en tu navegador</p>
            <h1 class="text-4xl font-black tracking-tight">Mis favoritos</h1>
            <p class="mt-1 text-sm text-stone-500">Se guardan en tu navegador para acceder rápido.</p>

            <p v-if="loading" class="mt-10 text-center text-stone-500">Cargando…</p>

            <div v-else-if="empty" class="mt-10 rounded-2xl border border-stone-200 bg-ivory p-10 text-center shadow-sm">
                <p class="text-stone-500">Todavía no tenés favoritos. Tocá el corazón en un calzado para guardarlo acá.</p>
                <Link :href="route('products.index')" class="mt-4 inline-block rounded-full bg-ink px-6 py-2.5 font-bold text-ivory transition hover:bg-bordeaux-dark">
                    Ver catálogo
                </Link>
            </div>

            <div v-else class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
                <div v-for="p in products" :key="p.id" class="group relative overflow-hidden rounded-xl border border-stone-200 bg-ivory transition hover:-translate-y-1 hover:shadow-xl">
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
                        <span v-if="p.in_stock && p.stock_total <= 5" class="w-max rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-bold text-ink">¡Últimas {{ p.stock_total }}!</span>
                        <span v-if="!p.in_stock" class="w-max rounded-full bg-ink/80 px-2 py-0.5 text-[10px] font-bold text-ivory">Sin stock</span>
                    </div>
                    <button @click="toggleFav(p.id)"
                            class="absolute right-3 top-3 grid h-8 w-8 place-items-center rounded-full bg-ink text-ivory shadow" title="Quitar de favoritos">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.3 12.7l7.1 7.1a1 1 0 001.4 0l7.1-7.1a5 5 0 00-7.1-7.1l-.7.7-.7-.7a5 5 0 00-7.1 7.1z"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </StoreLayout>
</template>