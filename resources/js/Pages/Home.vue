<script setup>
import { onMounted, onBeforeUnmount, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Head } from '@inertiajs/vue3';
import StoreLayout from '../Layouts/StoreLayout.vue';
import ProductCard from '../Components/ProductCard.vue';

const props = defineProps({
    featured: Array,
    latest: Array,
    soldOut: Array,
    stats: Object,
});

const recentProducts = ref([]);
const recentSentinel = ref(null);
let recentObserver = null;

async function loadRecent() {
    if (recentObserver) {
        recentObserver.disconnect();
        recentObserver = null;
    }
    try {
        const raw = localStorage.getItem('roma_recent');
        const ids = (raw ? JSON.parse(raw) : []).filter(Number).slice(0, 4);
        if (!ids.length) return;
        const res = await fetch('/api/recientes?ids=' + encodeURIComponent(ids.join(',')));
        const data = await res.json();
        recentProducts.value = data.products ?? [];
    } catch {
        /* ignore */
    }
}

onMounted(() => {
    if (!recentSentinel.value) return;
    if (typeof IntersectionObserver === 'undefined') {
        loadRecent();
        return;
    }
    recentObserver = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            loadRecent();
        }
    }, { rootMargin: '400px 0px' });
    recentObserver.observe(recentSentinel.value);
});

onBeforeUnmount(() => {
    if (recentObserver) recentObserver.disconnect();
});
</script>

<template>
    <Head>
        <title>ROM'A CLUB Calzados · Zapatillas y botines para outdoor</title>
        <meta name="description" content="ROM'A CLUB calzados: zapatillas, botines y calzado outdoor en un solo lugar. Apartá el que te guste y retiralo en 48 h sin pago online.">
        <meta property="og:title" content="ROM'A CLUB Calzados · Zapatillas y botines para outdoor">
        <meta property="og:description" content="ROM'A CLUB calzados: zapatillas, botines y calzado outdoor. Apartá el que te guste y retiralo en 48 h sin pago online.">
        <meta property="og:url" content="https://romaclub.com.bo">
        <meta property="og:type" content="website">
        <link rel="canonical" href="https://romaclub.com.bo">
        <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "Store",
            "name": "ROM'A CLUB",
            "description": "Zapatillas, botines y calzado outdoor. Apartados sin pago online.",
            "url": "https://romaclub.com.bo",
            "logo": "https://romaclub.com.bo/logo/roma-club.jpg",
            "image": "https://romaclub.com.bo/logo/roma-club.jpg",
            "telephone": "+591",
            "address": {
                "@type": "PostalAddress",
                "addressCountry": "BO"
            },
            "sameAs": []
        }
        </script>
    </Head>

    <StoreLayout>
        <section class="relative overflow-hidden bg-ink text-ivory">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(65%_45%_at_80%_5%,rgba(8,122,70,0.35),transparent_70%)]"></div>
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(50%_40%_at_8%_110%,rgba(16,201,112,0.22),transparent_70%)]"></div>
            <div class="mx-auto max-w-7xl px-4 py-20 md:py-28">
                <p class="text-sm font-bold uppercase tracking-[0.3em] text-verde-light">Botines · Zapatillas · Calzado</p>
                <h1 class="mt-4 max-w-3xl text-5xl font-black leading-[1.05] tracking-tight md:text-7xl">
                    En un solo lugar:
                    <span class="block text-verde">zapatillas y botines para outdoor.</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg text-stone-300">
                    Encontrá el calzado que necesitás. Apartá el que te guste y retiralo en 48 h sin pago online.
                </p>
                <div class="mt-10 flex flex-wrap gap-3">
                    <Link :href="route('products.index')" class="rounded-full bg-verde px-7 py-3 font-bold text-ivory transition hover:bg-verde-dark">
                        Ver catálogo
                    </Link>
                    <Link :href="route('cart.index')" class="rounded-full border border-ivory/25 px-7 py-3 font-bold transition hover:border-ivory hover:bg-ivory/10">
                        Mi carrito
                    </Link>
                </div>
                <div class="mt-14 flex flex-wrap gap-10 text-sm text-stone-400">
                    <span><b class="text-xl text-ivory">{{ stats.products }}</b> productos</span>
                    <span><b class="text-xl text-ivory">{{ stats.brands }}</b> marcas</span>
                    <span><b class="text-xl text-ivory">Apartados</b> sin pago online</span>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 pb-16 pt-14">
            <div class="mb-6 flex items-end justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Lo más pedido</p>
                    <h2 class="text-3xl font-black tracking-tight">Destacados</h2>
                </div>
                <Link :href="route('products.index')" class="text-sm font-semibold text-ink underline-offset-4 hover:underline">Ver todos →</Link>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <ProductCard v-for="p in featured" :key="p.id" :product="p" badges="minimal" />
            </div>
        </section>

        <section class="bg-ivory py-14">
            <div class="mx-auto max-w-7xl px-4">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-red-700">
                            <span class="inline-block h-2 w-2 rounded-full bg-red-600"></span>
                            <span class="rounded-md bg-red-600 px-2 py-0.5 text-[10px] font-black tracking-widest text-ivory">Sin stock</span>
                        </p>
                        <h2 class="mt-2 text-3xl font-black tracking-tight">Agotados</h2>
                        <p class="mt-1 text-sm text-stone-500">Estos artículos ya no tienen unidades disponibles. Escribinos y te avisamos si vuelven.</p>
                    </div>
                    <Link :href="route('sold-out')" class="text-sm font-semibold text-red-700 underline-offset-4 hover:underline">Ver catálogo →</Link>
                </div>

                <div v-if="soldOut.length" class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <ProductCard v-for="p in soldOut" :key="p.id" :product="p" :state="p.state" badges="minimal" />
                </div>

                <div v-else class="rounded-2xl border border-dashed border-stone-300 bg-bone/60 px-6 py-12 text-center">
                    <p class="text-2xl font-black tracking-tight text-stone-600">Todo en stock</p>
                    <p class="mx-auto mt-1 max-w-md text-sm text-stone-500">No hay artículos agotados en este momento. Mirá el catálogo completo.</p>
                    <Link :href="route('products.index')" class="mt-5 inline-block rounded-full bg-ink px-6 py-3 font-bold text-ivory transition hover:bg-verde-dark">Ver catálogo</Link>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 pb-16 pt-14">
            <div class="mb-6 flex items-end justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Recién llegados</p>
                    <h2 class="text-3xl font-black tracking-tight">Novedades</h2>
                </div>
                <Link :href="route('products.index')" class="text-sm font-semibold text-ink underline-offset-4 hover:underline">Ver todos →</Link>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <ProductCard v-for="p in latest" :key="p.id" :product="p" tone="bone" badges="minimal" />
            </div>
        </section>

        <section ref="recentSentinel" aria-hidden="true" class="h-px"></section>

        <section v-if="recentProducts.length" class="mx-auto max-w-7xl px-4 pb-16 pt-14">
            <div class="mb-6 flex items-end justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Los últimos que viste</p>
                    <h2 class="text-3xl font-black tracking-tight">Recientemente vistos</h2>
                </div>
                <Link :href="route('products.index')" class="text-sm font-semibold text-ink underline-offset-4 hover:underline">Ver todos →</Link>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <ProductCard v-for="p in recentProducts" :key="p.id" :product="p" />
            </div>
        </section>
    </StoreLayout>
</template>
