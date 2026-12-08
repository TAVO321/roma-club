<script setup>
import { Link } from '@inertiajs/vue3';
import { Head } from '@inertiajs/vue3';
import StoreLayout from '../Layouts/StoreLayout.vue';
import ProductCard from '../Components/ProductCard.vue';
import CategoryCarousel from '../Components/CategoryCarousel.vue';
import { useFestivity } from '../composables/useFestivity.js';

const { active } = useFestivity();

defineProps({
    featured: Array,
    latest: Array,
    soldOut: Array,
    offers: Array,
    stats: Object,
});

const categoryBannerSet = (slug, alt) => [1, 2, 3].map((n) => ({
    id: `${slug}-${n}`,
    image: `/banners/${slug}-${n}-pc.jpg`,
    image_mobile: `/banners/${slug}-${n}-mobile.jpg`,
    alt,
}));

const previewCategories = [
    {
        id: 'trekking',
        name: 'Trekking',
        eyebrow: 'Colección outdoor',
        title: 'Botines y zapatillas para terreno exigente.',
        description: 'Agarre, soporte y cómodo para rutas de montaña.',
        link: route('products.index', { category: 'Trekking' }),
        banners: categoryBannerSet('trekking', 'Trekking'),
    },
    {
        id: 'trail',
        name: 'Trail running',
        eyebrow: 'Rendimiento',
        title: 'Ligereza y tracción para correr en la montaña.',
        description: 'Calzado con máxima amortiguación para el trail.',
        link: route('products.index', { category: 'Trail running' }),
        banners: categoryBannerSet('trail', 'Trail running'),
    },
    {
        id: 'running',
        name: 'Running',
        eyebrow: 'Para cada día',
        title: 'Comodidad para tus kilómetros diarios.',
        description: 'Zapatillas livianas y duraderas para entrenar.',
        link: route('products.index', { category: 'Running' }),
        banners: categoryBannerSet('running', 'Running'),
    },
];

const categories = [
    'Trekking',
    'Trail running',
    'Running',
    'Botin',
    'Casual',
    'Urbano',
    'Cuero',
    'Waterproof',
    'Sandalias',
    'Caza',
];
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
        <CategoryCarousel :categories="previewCategories" />

        <div :class="{ 'hween-discreto': active }">
        <section class="mx-auto max-w-7xl px-4 pb-10 pt-4 md:pt-5">
            <div class="mb-4 flex items-end justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Explorá por</p>
                    <h2 class="text-2xl font-black tracking-tight">
                        Categorías
                    </h2>
                </div>
                <Link :href="route('products.index')" class="text-sm font-semibold text-ink underline-offset-4 hover:underline">Ver todas →</Link>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <Link
                    v-for="(category, index) in categories"
                    :key="category"
                    :href="route('products.index', { category })"
                    class="reveal group items-center gap-2 rounded-full border border-ink/10 px-4 py-2 text-sm font-semibold text-ink shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-verde hover:bg-verde"
                    :class="[
                        index >= 5 ? 'hidden sm:inline-flex' : 'inline-flex',
                        active ? 'hween-card' : 'bg-ivory',
                    ]"
                    :style="{ animationDelay: `${index * 45}ms` }"
                >
                    {{ category }}
                    <svg class="h-3.5 w-3.5 opacity-40 transition duration-300 group-hover:translate-x-0.5 group-hover:opacity-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                </Link>
            </div>
        </section>

        <section class="bg-ink text-ivory">
            <div class="mx-auto flex max-w-7xl flex-wrap gap-8 px-4 py-6 text-sm text-stone-400">
                <span><b class="text-xl text-ivory">{{ stats.products }}</b> productos</span>
                <span><b class="text-xl text-ivory">{{ stats.brands }}</b> marcas</span>
                <span><b class="text-xl text-ivory">Apartados</b> sin pago online</span>
            </div>
        </section>

        <section class="border-y border-ink/5 bg-ivory py-14">
            <div class="mx-auto max-w-7xl px-4">
                <div class="mb-6 flex items-end justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Lo más pedido</p>
                        <h2 class="text-3xl font-black tracking-tight">
                            Destacados
                        </h2>
                    </div>
                    <Link :href="route('products.index')" class="text-sm font-semibold text-ink underline-offset-4 hover:underline">Ver todos →</Link>
                </div>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <ProductCard v-for="p in featured" :key="p.id" :product="p" />
                </div>
            </div>
        </section>

        <section :class="active ? 'py-14' : 'bg-ivory py-14'">
            <div class="mx-auto max-w-7xl px-4">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-red-700">
                            <span class="inline-block h-2 w-2 rounded-full bg-red-600"></span>
                            <span class="rounded-md bg-red-600 px-2 py-0.5 text-[10px] font-black tracking-widest text-ivory">Sin stock</span>
                        </p>
                        <h2 class="mt-2 text-3xl font-black tracking-tight">
                            Agotados
                        </h2>
                        <p class="mt-1 text-sm text-stone-500">Estos artículos ya no tienen unidades disponibles. Escribinos y te avisamos si vuelven.</p>
                    </div>
                    <Link :href="route('sold-out')" class="text-sm font-semibold text-red-700 underline-offset-4 hover:underline">Ver agotados →</Link>
                </div>

                <div v-if="soldOut.length" class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <ProductCard v-for="p in soldOut" :key="p.id" :product="p" :state="p.state" />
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
                    <h2 class="text-3xl font-black tracking-tight">
                        Novedades
                    </h2>
                </div>
                <Link :href="route('products.index')" class="text-sm font-semibold text-ink underline-offset-4 hover:underline">Ver todos →</Link>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <ProductCard v-for="p in latest" :key="p.id" :product="p" tone="bone" />
            </div>
        </section>

        <section class="border-y border-verde/15 bg-[#EDF7F4] py-14">
            <div class="mx-auto max-w-7xl px-4">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-verde">
                            <span class="inline-block h-2 w-2 rounded-full bg-verde"></span>
                            <span class="rounded-md bg-verde px-2 py-0.5 text-[10px] font-black tracking-widest text-ivory">Descuentos</span>
                        </p>
                        <h2 class="mt-2 text-3xl font-black tracking-tight">
                            Ofertas
                        </h2>
                        <p class="mt-1 text-sm text-stone-500">Aprovechá estos precios especiales por tiempo limitado.</p>
                    </div>
                    <Link :href="route('offers')" class="text-sm font-semibold text-verde underline-offset-4 hover:underline">Ver ofertas →</Link>
                </div>

                <div v-if="offers.length" class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <ProductCard v-for="p in offers" :key="p.id" :product="p" />
                </div>

                <div v-else class="rounded-2xl border border-dashed border-stone-300 bg-bone/60 px-6 py-12 text-center">
                    <p class="text-2xl font-black tracking-tight text-stone-600">No hay ofertas activas</p>
                    <p class="mx-auto mt-1 max-w-md text-sm text-stone-500">Por ahora no tenemos descuentos. Mirá el catálogo completo.</p>
                    <Link :href="route('products.index')" class="mt-5 inline-block rounded-full bg-ink px-6 py-3 font-bold text-ivory transition hover:bg-verde-dark">Ver catálogo</Link>
                </div>
            </div>
        </section>
        </div>
    </StoreLayout>
</template>

<style scoped>
@keyframes revealUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.reveal {
    animation: revealUp 0.5s ease both;
}

@media (prefers-reduced-motion: reduce) {
    .reveal {
        animation: none;
    }
}
</style>

