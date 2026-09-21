<script setup>
import { Head, Link } from '@inertiajs/vue3';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import ProductCard from '../../Components/ProductCard.vue';
import Pagination from '../../Components/Pagination.vue';

defineProps({
    products: Object,
});
</script>

<template>
    <StoreLayout>
        <Head title="Agotados" />

        <section class="relative overflow-hidden bg-ink py-16 text-ivory">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_40%_at_80%_10%,rgba(180,50,50,0.25),transparent_70%)]"></div>
            <div class="relative mx-auto max-w-7xl px-4 text-center">
                <p class="text-sm font-bold uppercase tracking-[0.3em] text-red-400">Sin stock disponible</p>
                <h1 class="mt-3 text-4xl font-black tracking-tight md:text-6xl">Productos agotados</h1>
                <p class="mx-auto mt-4 max-w-2xl text-lg text-stone-300">
                    Estos artículos se fueron rápido. Si te interesa alguno, escribinos por WhatsApp y te avisamos si vuelven.
                </p>
                <Link :href="route('home')" class="mt-6 inline-block rounded-full bg-verde px-7 py-3 font-bold text-ink transition hover:bg-verde-dark">
                    Volver al inicio
                </Link>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-14">
            <div v-if="products.data.length" class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <ProductCard v-for="p in products.data" :key="p.id" :product="p" :state="p.state" badges="detailed" />
            </div>

            <div v-else class="rounded-2xl border border-dashed border-stone-300 bg-ivory px-6 py-16 text-center">
                <p class="text-2xl font-black tracking-tight text-stone-600">¡Buenas noticias!</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-stone-500">No hay productos agotados en este momento. Mirá el catálogo completo.</p>
                <Link :href="route('products.index')" class="mt-5 inline-block rounded-full bg-ink px-6 py-3 font-bold text-ivory transition hover:bg-verde-dark">
                    Ver catálogo
                </Link>
            </div>

            <Pagination
                v-if="products.last_page > 1"
                :last-page="products.last_page"
                :current-page="products.current_page"
                :links="products.links"
                active-class="border-ink bg-ink text-ivory"
                inactive-class="border-stone-300 hover:border-ink"
            />
        </section>
    </StoreLayout>
</template>
