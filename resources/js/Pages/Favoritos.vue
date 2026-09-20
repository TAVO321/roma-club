<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ProductCard from '../Components/ProductCard.vue';
import StoreLayout from '../Layouts/StoreLayout.vue';
import { useFavorites } from '../composables/useLocal';

const { favorites, toggleFav } = useFavorites();
const products = ref([]);
const loading = ref(true);
const empty = ref(false);
const isUser = () => Boolean(usePage().props.auth?.user);

let loadedKey = null;

function cacheKey(ids) {
    return ids.sort((a, b) => a - b).join(',');
}

function readCache(key) {
    try {
        const raw = sessionStorage.getItem('roma_favorites_' + key);
        return raw ? JSON.parse(raw) : null;
    } catch {
        return null;
    }
}

function writeCache(key, data) {
    try {
        sessionStorage.setItem('roma_favorites_' + key, JSON.stringify(data));
    } catch {
        // ignore
    }
}

async function load() {
    const ids = favorites.value;
    const key = cacheKey(ids);

    if (key === loadedKey) {
        return;
    }

    if (!ids.length) {
        products.value = [];
        empty.value = true;
        loading.value = false;
        loadedKey = key;
        return;
    }

    const cached = readCache(key);
    if (cached) {
        products.value = cached;
        empty.value = products.value.length === 0;
        loading.value = false;
    } else {
        loading.value = true;
    }

    loadedKey = key;
    empty.value = false;

    try {
        const res = await fetch('/api/favoritos?ids=' + encodeURIComponent(key));
        const data = await res.json();
        products.value = data.products ?? [];
        empty.value = products.value.length === 0;
        writeCache(key, products.value);
    } catch {
        if (!cached) {
            products.value = [];
            empty.value = true;
        }
    } finally {
        if (!cached) {
            loading.value = false;
        }
    }
}

let debounceTimer = null;

function scheduleLoad() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(load, 100);
}

onMounted(load);
onBeforeUnmount(() => clearTimeout(debounceTimer));

watch(favorites, scheduleLoad, { deep: true });
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-5xl px-4 py-10">
            <p class="text-xs font-bold uppercase tracking-widest text-stone-400">{{ isUser() ? 'Guardados en tu cuenta' : 'Guardados en tu navegador' }}</p>
            <h1 class="text-4xl font-black tracking-tight">Mis favoritos</h1>
            <p class="mt-1 text-sm text-stone-500">{{ isUser() ? 'Se guardan en tu cuenta, así no los perdés al cambiar de dispositivo.' : 'Se guardan en tu navegador para acceder rápido.' }}</p>

            <p v-if="loading" class="mt-10 text-center text-stone-500">Cargando…</p>

            <div v-else-if="empty" class="mt-10 rounded-2xl border border-stone-200 bg-ivory p-10 text-center shadow-sm">
                <p class="text-stone-500">Todavía no tenés favoritos. Tocá el corazón en un artículo para guardarlo acá.</p>
                <Link :href="route('products.index')" class="mt-4 inline-block rounded-full bg-ink px-6 py-2.5 font-bold text-ivory transition hover:bg-verde-dark">
                    Ver catálogo
                </Link>
            </div>

            <div v-else class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3">
                <ProductCard v-for="p in products" :key="p.id" :product="p" :show-fav="true" :is-fav="true" badges="detailed" @toggle-fav="toggleFav" />
            </div>
        </div>
    </StoreLayout>
</template>