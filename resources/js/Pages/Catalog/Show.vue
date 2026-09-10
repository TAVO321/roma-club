<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { waLink } from '../../composables/useWhatsApp';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { useFavorites, addRecentlyViewed } from '../../composables/useLocal';

const props = defineProps({
    product: Object,
    reviews: Array,
    reviewStats: Object,
    myReview: Object,
    related: Array,
});

const page = usePage();
const user = () => page.props.auth?.user ?? null;

const { isFav, toggleFav } = useFavorites();
const { money } = useMoney();

const images = computed(() => {
    const urls = (props.product?.images ?? []).map((i) => i.url).filter(Boolean);
    return urls.length ? urls : props.product?.image ? [props.product.image] : [];
});

const mainImage = ref(images.value[0] ?? props.product?.image ?? '');
const seoDesc = computed(() => (props.product?.description || `Comprá ${props.product?.name} en Roma Club.`)
    .replace(/\s+/g, ' ')
    .slice(0, 160));

function setImage(url) {
    mainImage.value = url;
}

onMounted(() => addRecentlyViewed(props.product?.id));

const sizeEntries = computed(() => Object.entries(props.product?.sizes ?? {}));
const outOfStockSizes = computed(() => sizeEntries.value.filter(([, s]) => s < 1).map(([s]) => s));

const selectedSize = ref(null);
const inStock = computed(() => selectedSize.value
    ? props.product?.sizes?.[selectedSize.value] ?? 0
    : props.product?.stock_total ?? 0);
const qty = ref(1);

function stars(n) {
    return '★'.repeat(Math.max(0, Math.round(n ?? 0)));
}

function compartir() {
    return waLink(`Mirá este calzado de Roma Club: ${props.product?.name} — ${window.location.href}`);
}

function consultar() {
    return waLink(`Hola! Consulta sobre ${props.product?.name} (${window.location.href})`);
}

function pedirWhatsapp() {
    const size = sizeEntries.value.length ? selectedSize.value : null;
    const msg = `Hola Roma Club! Quiero pedir:\n- ${props.product?.name}${size ? ` (Talla ${size})` : ''} x${qty.value} — ${money((props.product?.price ?? 0) * qty.value)}\n\n${window.location.href}`;
    return waLink(msg);
}

function addToCart() {
    router.post(route('cart.store'), {
        product_id: props.product.id,
        size: sizeEntries.value.length ? selectedSize.value : null,
        qty: qty.value,
    });
}

const alertSize = ref(null);
const alertWhatsapp = ref('');

function pedirAviso(s) {
    alertSize.value = s;
    alertWhatsapp.value = '';
}

function submitAviso() {
    router.post(route('stock-alerts.store'), {
        product_id: props.product.id,
        size: alertSize.value,
        whatsapp: alertWhatsapp.value,
    });
}

const rating = ref(0);
const comment = ref('');
const canReview = computed(() => !!user() && !props.myReview);

function submitReview() {
    router.post(route('reviews.store', props.product.id), {
        rating: rating.value,
        comment: comment.value,
    });
}
</script>

<template>
    <StoreLayout>
        <Head>
            <title>{{ product.name }} · Roma Club</title>
            <meta name="description" :content="seoDesc" />
            <meta property="og:title" :content="`${product.name} · Roma Club`" />
            <meta property="og:description" :content="seoDesc" />
            <meta property="og:image" :content="mainImage || product.image" />
            <meta property="og:type" content="product" />
        </Head>

        <div class="mx-auto max-w-7xl px-4 py-8">
            <nav class="mb-8 text-sm text-stone-500">
                <Link :href="route('home')" class="hover:text-ink">Inicio</Link>
                <span class="mx-2">/</span>
                <Link :href="route('products.index')" class="hover:text-ink">Catálogo</Link>
                <span class="mx-2">/</span>
                <span class="font-medium text-stone-900">{{ product.name }}</span>
            </nav>

            <div class="grid gap-8 lg:grid-cols-2">
                <div>
                    <div class="relative overflow-hidden rounded-2xl border border-stone-200 bg-ivory shadow-sm">
                        <img :src="mainImage" :alt="product.name" class="aspect-square w-full object-cover" />
                        <button @click="toggleFav(product.id)"
                                :class="isFav(product.id) ? 'bg-ink text-ivory' : 'bg-ivory/90 text-stone-500 hover:text-ink'"
                                class="absolute right-3 top-3 grid h-10 w-10 place-items-center rounded-full shadow-lg" title="Favorito">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" :fill="isFav(product.id) ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.3 12.7l7.1 7.1a1 1 0 001.4 0l7.1-7.1a5 5 0 00-7.1-7.1l-.7.7-.7-.7a5 5 0 00-7.1 7.1z"/>
                            </svg>
                        </button>
                    </div>
                    <div v-if="images.length > 1" class="mt-3 flex gap-2">
                        <button v-for="(img, i) in images" :key="i" type="button" @click="setImage(img)"
                                class="overflow-hidden rounded-lg border transition"
                                :class="mainImage === img ? 'border-ink ring-2 ring-ink' : 'border-stone-200 opacity-80 hover:opacity-100'">
                            <img :src="img" :alt="`${product.name} ${i + 1}`" class="h-16 w-16 object-cover" />
                        </button>
                    </div>
                    <div class="mt-4 flex gap-3">
                        <a :href="compartir()" target="_blank" rel="noopener" class="flex-1 rounded-full border border-emerald-500 py-2.5 text-center text-sm font-bold text-emerald-600 transition hover:bg-emerald-50">
                            Compartir por WhatsApp
                        </a>
                        <a :href="consultar()" target="_blank" rel="noopener" class="flex-1 rounded-full border border-stone-300 py-2.5 text-center text-sm font-bold transition hover:bg-stone-100">
                            Consultar
                        </a>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">{{ product.brand }} · {{ product.category }}</p>
                    <h1 class="mt-1 text-4xl font-black tracking-tight">{{ product.name }}</h1>
                    <div class="mt-4 flex items-baseline gap-3">
                        <p class="text-4xl font-black">{{ money(product.price) }}</p>
                        <p v-if="product.compare_at_price" class="text-lg text-stone-400 line-through">{{ money(product.compare_at_price) }}</p>
                    </div>
                    <p class="mt-2 text-sm text-stone-500">
                        <span class="text-amber-500">{{ stars(reviewStats.avg) }}</span>
                        <span class="ml-1">{{ reviewStats.count ? reviewStats.avg + ' (' + reviewStats.count + ' reseñas)' : 'Sin reseñas todavía' }}</span>
                    </p>
                    <p class="mt-5 leading-relaxed text-stone-600">{{ product.description }}</p>

                    <div v-if="sizeEntries.length" class="mt-7">
                        <p class="mb-2 text-sm font-bold">Talla</p>
                        <div class="flex flex-wrap gap-2">
                            <button v-for="[s, stock] in sizeEntries" :key="s"
                                    @click="selectedSize = s"
                                    :disabled="stock < 1"
                                    class="min-w-11 rounded-xl border px-3 py-2 text-sm font-bold transition"
                                    :class="selectedSize === s
                                        ? 'border-ink bg-ink text-ivory'
                                        : stock < 1
                                            ? 'cursor-not-allowed border-stone-200 text-stone-300 line-through'
                                            : 'border-stone-300 hover:border-ink'">
                                {{ s }}<span v-if="stock < 1" class="ml-1 text-xs">✕</span>
                            </button>
                        </div>
                        <p class="mt-2 text-xs text-stone-500">
                            <template v-if="selectedSize">Stock de la talla {{ selectedSize }}: <b :class="inStock > 0 ? 'text-green-600' : 'text-bordeaux'">{{ inStock }}</b></template>
                            <template v-else>Seleccioná una talla para ver stock.</template>
                        </p>
                    </div>

                    <div v-if="outOfStockSizes.length" class="mt-6 rounded-xl border border-stone-200 bg-ivory p-4">
                        <p class="text-sm font-bold">¿No está tu talla?</p>
                        <p class="text-xs text-stone-500">Dejanos tu WhatsApp y te avisamos cuando llegue.</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button v-for="s in outOfStockSizes" :key="s" @click="pedirAviso(s)"
                                    class="rounded-full border px-3 py-1 text-xs font-bold"
                                    :class="alertSize === s ? 'border-ink bg-ink text-ivory' : 'border-stone-300 hover:border-ink'">
                                {{ s }}
                            </button>
                        </div>
                        <div v-if="alertSize" class="mt-3 flex gap-2">
                            <input v-model="alertWhatsapp" type="text" placeholder="Tu WhatsApp (ej: 59163951262)"
                                   class="flex-1 rounded-lg border border-stone-300 px-3" />
                            <button @click="submitAviso" class="rounded-lg bg-ink px-4 text-sm font-bold text-ivory transition hover:bg-bordeaux-dark">Avisarme</button>
                        </div>
                    </div>

                    <div class="mt-7 flex items-center gap-3">
                        <select v-model="qty" :disabled="sizeEntries.length && !selectedSize"
                                class="w-24 rounded-xl border border-stone-300 px-3 py-2.5 font-bold">
                            <option v-for="n in 5" :key="n" :value="n">{{ n }}</option>
                        </select>
                        <button @click="addToCart"
                                :disabled="sizeEntries.length && !selectedSize || inStock < 1"
                                class="flex-1 rounded-full bg-ink py-3 font-bold text-ivory transition hover:bg-bordeaux-dark disabled:cursor-not-allowed disabled:opacity-40">
                            Agregar al carrito
                        </button>
                    </div>
                    <p class="mt-4 text-xs text-stone-500">¿Sos cliente? Apartá tus calzados sin pagar y retiralos en hasta 2 días.</p>

                    <div v-if="!user()" class="mt-4">
                        <a :href="pedirWhatsapp()" target="_blank" rel="noopener"
                           class="flex items-center justify-center gap-2 rounded-full bg-green-600 py-3 font-bold text-ivory transition hover:bg-green-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 2.1.55 4.05 1.6 5.82L2.04 22l4.44-1.63a9.86 9.86 0 0 0 5.56 1.7h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm4.52 11.99c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.13-.16.24-.63.8-.77.97-.14.16-.29.18-.54.06-.25-.13-1.05-.39-2-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.13-.56-1.35-.77-1.84-.2-.48-.4-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.28z"/>
                            </svg>
                            Pedir por WhatsApp
                        </a>
                        <p class="mt-2 text-center text-xs text-stone-500">Sin cuenta podés pedirlo así. Con cuenta: apartados en 48 h y descuentos.</p>
                    </div>
                </div>
            </div>

            <!-- Reseñas -->
            <section class="mt-16 grid gap-8 lg:grid-cols-2">
                <div>
                    <h2 class="text-2xl font-black tracking-tight">Reseñas <span class="text-base font-normal text-stone-400">({{ reviewStats.count }})</span></h2>
                    <div v-if="reviews.length" class="mt-4 space-y-3">
                        <div v-for="r in reviews" :key="r.id" class="rounded-2xl border border-stone-200 bg-ivory p-4 shadow-sm">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-bold text-stone-900">{{ r.user?.name }}</p>
                                <p class="text-sm text-amber-500">{{ stars(r.rating) }}</p>
                            </div>
                            <p v-if="r.comment" class="mt-2 text-sm text-stone-600">{{ r.comment }}</p>
                        </div>
                    </div>
                    <p v-else class="mt-4 text-sm text-stone-500">Todavía no hay reseñas para este calzado.</p>
                </div>

                <div>
                    <h2 class="text-2xl font-black tracking-tight">Contanos tu experiencia</h2>
                    <form v-if="canReview" class="mt-4 space-y-3 rounded-2xl border border-stone-200 bg-ivory p-5 shadow-sm" @submit.prevent="submitReview">
                        <div>
                            <p class="mb-1 text-sm font-bold">Puntuación</p>
                            <div class="flex gap-1 text-2xl">
                                <button v-for="n in 5" :key="n" type="button" @click="rating = n"
                                        class="text-amber-500" :class="n <= rating ? '' : 'opacity-25'">★</button>
                            </div>
                        </div>
                        <textarea v-model="comment" rows="3" placeholder="¿Cómo te fue con la talla, el material, el confort?"
                                  class="w-full rounded-xl border border-stone-300 px-3 focus:border-ink focus:ring-black"></textarea>
                        <button type="submit" class="rounded-full bg-ink px-6 py-2.5 font-bold text-ivory transition hover:bg-bordeaux-dark">Publicar reseña</button>
                        <p class="text-xs text-stone-500">Tu reseña se publicará cuando la revisemos.</p>
                    </form>
                    <div v-else class="mt-4 rounded-2xl border border-stone-200 bg-ivory p-6 text-center text-sm shadow-sm">
                        <p v-if="user()" class="text-stone-500">Ya dejaste tu reseña para este calzado.</p>
                        <template v-else>
                            <p class="text-stone-600">¿Lo probaste? Dejá tu opinión para ayudar a otros.</p>
                            <Link :href="route('login')" class="mt-3 inline-block rounded-full bg-ink px-6 py-2.5 font-bold text-ivory transition hover:bg-bordeaux-dark">Ingresar para reseñar</Link>
                        </template>
                    </div>
                </div>
            </section>

            <section v-if="related.length" class="mt-16 pb-8">
                <h2 class="mb-4 text-2xl font-black tracking-tight">También te puede gustar</h2>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <Link v-for="p in related" :key="p.id" :href="route('products.show', p.slug)"
                          class="group overflow-hidden rounded-xl border border-stone-200 bg-ivory transition hover:-translate-y-1 hover:shadow-xl">
                        <div class="overflow-hidden bg-bone">
                            <img :src="p.image" :alt="p.name" class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105" />
                        </div>
                        <div class="p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">{{ p.brand }}</p>
                            <p class="mt-0.5 truncate font-bold">{{ p.name }}</p>
                            <p class="mt-1 text-sm font-black">{{ money(p.price) }}</p>
                        </div>
                    </Link>
                </div>
            </section>
        </div>
    </StoreLayout>
</template>