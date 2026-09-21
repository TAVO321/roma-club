<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { formatCartLines, shareLink, waLink } from '../../composables/useWhatsApp';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import ProductCard from '../../Components/ProductCard.vue';
import AppIcon from '../../Components/AppIcon.vue';
import CategoryIcon from '../../Components/CategoryIcon.vue';
import { useFavorites, addRecentlyViewed } from '../../composables/useLocal';

const props = defineProps({
    product: Object,
    state: { type: String, default: 'available' },
    reviews: Array,
    reviewStats: Object,
    myReview: Object,
    related: Array,
});

const page = usePage();
const user = () => page.props.auth?.user ?? null;

const { isFav, toggleFav } = useFavorites();
const { money } = useMoney();

const unavailable = computed(() => props.state !== 'available');
const stateLabel = computed(() => (props.state === 'reserved' ? 'Apartado' : 'Agotado'));

const hasDiscount = computed(() => {
    const price = Number(props.product?.price ?? 0);
    const compare = Number(props.product?.compare_at_price ?? 0);

    return compare > price && compare > 0;
});

const discountPercent = computed(() => {
    if (!hasDiscount.value) {
        return 0;
    }

    const price = Number(props.product.price);
    const compare = Number(props.product.compare_at_price);

    return Math.round((1 - price / compare) * 100);
});

const galleryItems = computed(() => (props.product?.images ?? []).filter((i) => i.url));

const categoryChips = computed(() => {
    const chips = [];
    const add = (name, icon) => {
        if (!name) {
            return;
        }

        const existing = chips.find((c) => c.name === name);

        if (existing) {
            if (!existing.icon && icon) {
                existing.icon = icon;
            }

            return;
        }

        chips.push({ name, icon: icon ?? null });
    };

    if (props.product?.category) {
        add(props.product.category, props.product.category_icon);
    }

    (props.product?.categories ?? []).forEach((c) => add(c.name, c.icon));

    return chips;
});

const MAX_CATEGORY_CHIPS = 3;

const shownCategories = computed(() => categoryChips.value.slice(0, MAX_CATEGORY_CHIPS));
const hiddenCategoryCount = computed(() => categoryChips.value.length - shownCategories.value.length);

const images = computed(() => {
    if (galleryItems.value.length) {
        return galleryItems.value;
    }

    return props.product?.image
        ? [{
            url: props.product.image,
            url_large: props.product.image_large || props.product.image,
            url_webp: props.product.image_webp || props.product.image,
        }]
        : [];
});

const currentImageIndex = ref(0);

const mainImage = computed(() => {
    if (images.value.length) {
        return images.value[currentImageIndex.value]?.url_large || images.value[currentImageIndex.value]?.url || props.product?.image_large || props.product?.image || '';
    }
    return props.product?.image_large || props.product?.image || '';
});

const preloadLinks = ref([]);

function preloadImages() {
    preloadLinks.value.forEach((link) => link.remove());
    preloadLinks.value = [];

    [0, 1].forEach((i) => {
        const img = images.value[i];
        const src = img?.url_large || img?.url;
        if (src) {
            const link = document.createElement('link');
            link.rel = 'preload';
            link.as = 'image';
            link.href = src;
            document.head.appendChild(link);
            preloadLinks.value.push(link);
        }
    });
}

onMounted(() => {
    preloadImages();
});

function setImage(url) {
    const idx = images.value.findIndex((i) => i.url === url);
    if (idx !== -1) {
        currentImageIndex.value = idx;
    }
}

function prevImage() {
    if (images.value.length < 2) return;
    currentImageIndex.value = (currentImageIndex.value - 1 + images.value.length) % images.value.length;
}

function nextImage() {
    if (images.value.length < 2) return;
    currentImageIndex.value = (currentImageIndex.value + 1) % images.value.length;
}

const swipeStartX = ref(0);
const swipeStartY = ref(0);
const swipeActive = ref(false);

function onSwipeStart(e) {
    if (images.value.length < 2) return;
    const touch = e.touches?.[0] ?? e;
    swipeStartX.value = touch.clientX;
    swipeStartY.value = touch.clientY;
    swipeActive.value = true;
}

function onSwipeEnd(e) {
    if (!swipeActive.value) return;
    swipeActive.value = false;
    const touch = e.changedTouches?.[0] ?? e;
    const dx = touch.clientX - swipeStartX.value;
    const dy = touch.clientY - swipeStartY.value;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.5) {
        if (dx < 0) {
            nextImage();
        } else {
            prevImage();
        }
    }
}

const seoDesc = computed(() => (props.product?.description || `Comprá ${props.product?.name} en ROM'A CLUB.`)
    .replace(/\s+/g, ' ')
    .slice(0, 160));

const zoomOpen = ref(false);
const zoomRef = ref(null);
const zoomOrigin = ref({ x: 50, y: 50 });

const zoomScale = ref(1);
const zoomPan = ref({ x: 0, y: 0 });
const touchActive = ref(false);
const pointers = ref(new Map());
const pinchStart = ref(null);

let zoomRect = null;

function openZoom() {
    zoomOpen.value = true;
    touchActive.value = false;
    nextTick(() => {
        zoomRect = zoomRef.value ? zoomRef.value.getBoundingClientRect() : null;
        zoomOrigin.value = { x: 50, y: 50 };
    });
}
function closeZoom() {
    zoomOpen.value = false;
    zoomRect = null;
    resetZoom();
}
function resetZoom() {
    zoomOrigin.value = { x: 50, y: 50 };
    zoomScale.value = 1;
    zoomPan.value = { x: 0, y: 0 };
    touchActive.value = false;
    pointers.value.clear();
    pinchStart.value = null;
}
function onZoomPointerDown(event) {
    touchActive.value = event.pointerType !== 'mouse';
    zoomRef.value?.setPointerCapture(event.pointerId);
    if (event.pointerType !== 'mouse') {
        touchActive.value = true;
    }
    pointers.value.set(event.pointerId, {
        x: event.clientX,
        y: event.clientY,
        startX: event.clientX,
        startY: event.clientY,
        moved: false,
    });
    if (pointers.value.size === 2) {
        const [a, b] = [...pointers.value.values()];
        pinchStart.value = { dist: Math.hypot(a.x - b.x, a.y - b.y), scale: zoomScale.value };
    }
}
function onZoomPointerMove(event) {
    if (pointers.value.has(event.pointerId)) {
        const prev = pointers.value.get(event.pointerId);
        const dx = event.clientX - prev.x;
        const dy = event.clientY - prev.y;
        if (Math.hypot(event.clientX - prev.startX, event.clientY - prev.startY) > 8) {
            prev.moved = true;
        }
        prev.x = event.clientX;
        prev.y = event.clientY;

        if (pointers.value.size === 2 && pinchStart.value) {
            const [a, b] = [...pointers.value.values()];
            const dist = Math.hypot(a.x - b.x, a.y - b.y);
            zoomScale.value = Math.min(3, Math.max(1, pinchStart.value.scale * (dist / pinchStart.value.dist)));
        } else if (pointers.value.size === 1 && zoomScale.value > 1) {
            zoomPan.value.x += dx;
            zoomPan.value.y += dy;
        }

        return;
    }

    if (event.pointerType === 'mouse') {
        if (!zoomRect) {
            zoomRect = zoomRef.value ? zoomRef.value.getBoundingClientRect() : null;
            if (!zoomRect) return;
        }
        zoomOrigin.value = {
            x: ((event.clientX - zoomRect.left) / zoomRect.width) * 100,
            y: ((event.clientY - zoomRect.top) / zoomRect.height) * 100,
        };
    }
}
function onZoomPointerUp(event) {
    if (pointers.value.has(event.pointerId)) {
        const p = pointers.value.get(event.pointerId);
        pointers.value.delete(event.pointerId);

        if (event.pointerType !== 'mouse' && pointers.value.size === 0) {
            if (!p.moved) {
                zoomScale.value = zoomScale.value > 1 ? 1 : 2;
                if (zoomScale.value === 1) {
                    zoomPan.value = { x: 0, y: 0 };
                }
            }
        }
        if (pointers.value.size < 2) {
            pinchStart.value = null;
        }
    }
}
function zoomImageStyle() {
    if (touchActive.value) {
        return {
            transform: `scale(${zoomScale.value}) translate(${zoomPan.value.x}px, ${zoomPan.value.y}px)`,
            transformOrigin: 'center center',
        };
    }

    return {
        transform: 'scale(1.8)',
        transformOrigin: `${zoomOrigin.value.x}% ${zoomOrigin.value.y}%`,
    };
}
function onKeydown(event) {
    if (event.key === 'Escape' && zoomOpen.value) {
        closeZoom();
    }
    if (!zoomOpen.value && images.value.length > 1) {
        if (event.key === 'ArrowLeft') {
            prevImage();
        } else if (event.key === 'ArrowRight') {
            nextImage();
        }
    }
}

onMounted(() => {
    addRecentlyViewed(props.product?.id);
    window.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    preloadLinks.value.forEach((link) => link.remove());
});

const sizeEntries = computed(() => Object.entries(props.product?.sizes ?? {}).filter(([s]) => s !== ''));

const selectedSize = ref(null);
const inStock = computed(() => selectedSize.value
    ? props.product?.sizes?.[selectedSize.value] ?? 0
    : props.product?.stock_total ?? 0);
const maxQty = computed(() => Math.min(Math.max(1, inStock.value), 99));
const qty = ref(1);

watch([selectedSize, inStock, qty], () => {
    if (qty.value > maxQty.value) {
        qty.value = maxQty.value;
    }
});

function stars(n) {
    return '★'.repeat(Math.max(0, Math.round(n ?? 0)));
}

function compartir() {
    return shareLink(`Mirá este artículo de ROM'A CLUB: ${props.product?.name} — ${window.location.href}`);
}

function pedirWhatsapp() {
    const size = sizeEntries.value.length ? selectedSize.value : null;
    const item = [{ name: props.product?.name, size, qty: qty.value }];
    const lines = formatCartLines(item, () => money((props.product?.price ?? 0) * qty.value));
    const msg = `Hola ROM'A CLUB! Quiero pedir:\n${lines}\n\n${window.location.href}`;
    return waLink(msg);
}

function addToCart() {
    router.post(route('cart.store'), {
        product_id: props.product.id,
        size: sizeEntries.value.length ? selectedSize.value : null,
        qty: qty.value,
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
            <title>{{ product.name }} · ROM'A CLUB</title>
            <meta name="description" :content="seoDesc" />
            <meta property="og:title" :content="`${product.name} · ROM'A CLUB`" />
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
                        <div class="relative select-none"
                             @touchstart.passive="onSwipeStart" @touchend="onSwipeEnd">
                            <button type="button" @click="openZoom" class="block w-full cursor-zoom-in" aria-label="Ampliar imagen">
                                <img :key="currentImageIndex" :src="mainImage" :alt="product.name" fetchpriority="high" decoding="async" width="1200" height="1200" class="img-fade aspect-square w-full object-cover" />
                            </button>
                            <button v-if="images.length > 1" @click.stop="prevImage"
                                    class="absolute left-2 top-1/2 z-10 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full bg-ink/50 text-ivory backdrop-blur transition hover:bg-ink/70"
                                    :aria-label="'Imagen anterior'">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <button v-if="images.length > 1" @click.stop="nextImage"
                                    class="absolute right-2 top-1/2 z-10 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full bg-ink/50 text-ivory backdrop-blur transition hover:bg-ink/70"
                                    :aria-label="'Imagen siguiente'">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 5l7 7-7 7"/></svg>
                            </button>
                            <div v-if="images.length > 1" class="absolute bottom-2 left-1/2 z-10 flex -translate-x-1/2 gap-1.5">
                                <span v-for="(_, i) in images" :key="i"
                                      class="h-1.5 rounded-full transition-all"
                                      :class="i === currentImageIndex ? 'w-4 bg-ivory' : 'w-1.5 bg-ivory/50'"></span>
                            </div>
                            <template v-if="hasDiscount">
                                <svg class="pointer-events-none absolute bottom-0 right-0 z-10 h-[32%] w-[32%]" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                                    <polygon points="100,100 0,100 100,0" fill="#dc1414" />
                                </svg>
                                <span class="pointer-events-none absolute bottom-[10%] right-[10%] z-30 flex translate-x-1/2 translate-y-1/2 rotate-[-45deg] flex-col items-center text-2xl font-black leading-none tracking-wide text-white"
                                      style="text-shadow: 0 2px 4px rgba(0,0,0,0.35);">
                                    <span>OFERTA</span>
                                    <span>-{{ discountPercent }}%</span>
                                </span>
                            </template>
                        </div>
                        <button @click="toggleFav(product.id)"
                                :class="isFav(product.id) ? 'bg-ink text-ivory' : 'bg-ivory/90 text-stone-500 hover:text-ink'"
                                class="absolute right-3 top-3 grid h-10 w-10 place-items-center rounded-full shadow-lg z-20"
                                :title="isFav(product.id) ? 'Quitar de favoritos' : 'Agregar a favoritos'"
                                :aria-label="isFav(product.id) ? 'Quitar de favoritos' : 'Agregar a favoritos'">
                            <AppIcon name="heart" :filled="isFav(product.id)" />
                        </button>
                    </div>
                    <div v-if="images.length > 1" class="mt-3 flex flex-wrap gap-2">
                        <button v-for="(img, i) in images" :key="i" type="button" @click="setImage(img.url)"
                                class="overflow-hidden rounded-lg border transition"
                                :class="currentImageIndex === i ? 'border-ink ring-2 ring-ink' : 'border-stone-200 opacity-80 hover:opacity-100'">
                            <img :src="img.url_webp || img.url" :alt="`${product.name} ${i + 1}`" loading="lazy" decoding="async" class="h-16 w-16 object-cover" />
                        </button>
                    </div>
                </div>

                <div>
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="w-24 shrink-0 text-xs font-bold uppercase tracking-widest text-stone-400">Marca:</span>
                            <Link :href="route('products.index', { brand: product.brand })"
                                  class="inline-flex items-center rounded-full bg-ink px-4 py-1.5 text-sm font-black uppercase tracking-widest text-ivory transition hover:bg-verde-dark">
                                {{ product.brand }}
                            </Link>
                        </div>

                        <div v-if="shownCategories.length" class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="w-24 shrink-0 text-xs font-bold uppercase tracking-widest text-stone-400">Categoría:</span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span v-for="c in shownCategories" :key="c.name"
                                      class="inline-flex items-center gap-1.5 rounded-full bg-ivory px-3 py-1 text-xs font-bold text-ink shadow-sm"
                                      :title="c.name">
                                    <span v-if="c.icon" class="grid h-6 w-6 place-items-center overflow-hidden rounded-full bg-verde/10 text-verde">
                                        <CategoryIcon :icon="c.icon" size="h-6 w-6" icon-size="h-6 w-6" />
                                    </span>
                                    {{ c.name }}
                                </span>
                                <span v-if="hiddenCategoryCount" class="rounded-full bg-ink px-2.5 py-1 text-xs font-bold text-ivory shadow"
                                      :title="categoryChips.slice(MAX_CATEGORY_CHIPS).map((c) => c.name).join(', ')">
                                    +{{ hiddenCategoryCount }}
                                </span>
                            </div>
                        </div>

                        <div v-if="product.gender" class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="w-24 shrink-0 text-xs font-bold uppercase tracking-widest text-stone-400">Género:</span>
                            <span class="rounded-full bg-stone-200 px-3 py-1 text-xs font-bold uppercase text-stone-600 capitalize">{{ product.gender }}</span>
                        </div>

                        <div v-if="product.color_swatches?.length" class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="w-24 shrink-0 text-xs font-bold uppercase tracking-widest text-stone-400">Color:</span>
                            <span v-for="c in product.color_swatches" :key="c.name" class="flex items-center gap-1.5 capitalize">
                                <span v-if="c.hex" class="h-6 w-6 rounded-full border border-stone-300/60"
                                      :style="{ backgroundColor: c.hex }" :title="c.name" :aria-label="c.name"></span>
                                <span v-if="!c.hex" class="rounded-full bg-stone-200 px-3 py-1 text-xs font-bold uppercase text-stone-600">{{ c.name }}</span>
                                <span v-if="c.hex" class="text-sm font-semibold text-stone-600">{{ c.name }}</span>
                            </span>
                        </div>
                    </div>

                    <p class="mt-5 text-xs font-bold uppercase tracking-widest text-stone-400">Modelo:</p>
                    <h1 class="mt-0.5 text-4xl font-black tracking-tight">{{ product.name }}</h1>
                    <div class="mt-4 flex items-baseline gap-3">
                        <p class="text-4xl font-black">{{ money(product.price) }}</p>
                        <p v-if="product.compare_at_price" class="text-lg text-stone-400 line-through">{{ money(product.compare_at_price) }}</p>
                    </div>
                    <div v-if="unavailable" class="mt-3">
                        <span class="inline-block rounded-full px-3 py-1 text-xs font-bold uppercase tracking-widest text-ivory" :class="state === 'reserved' ? 'bg-amber-600' : 'bg-ink/80'">{{ stateLabel }}</span>
                    </div>
                    <p class="mt-2 text-sm text-stone-500">
                        <span class="text-amber-500">{{ stars(reviewStats.avg) }}</span>
                        <span class="ml-1">{{ reviewStats.count ? reviewStats.avg + ' (' + reviewStats.count + ' reseñas)' : 'Sin reseñas todavía' }}</span>
                    </p>
                    <p class="mt-5 whitespace-pre-line break-words leading-relaxed text-stone-600">{{ product.description }}</p>

                    <div v-if="!unavailable && sizeEntries.length" class="mt-7">
                        <p class="mb-2 text-sm font-bold">Medida</p>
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
                                    <template v-if="selectedSize">Stock de la medida {{ selectedSize }}: <b :class="inStock > 0 ? 'text-green-600' : 'text-red-600'">{{ inStock }}</b></template>
                            <template v-else>Seleccioná una medida para ver stock.</template>
                        </p>
                    </div>

                    <div v-if="!unavailable" class="mt-7 flex items-center gap-3">
                        <select v-model="qty" :disabled="sizeEntries.length && !selectedSize"
                                class="w-24 rounded-xl border border-stone-300 px-3 py-2.5 font-bold">
                            <option v-for="n in maxQty" :key="n" :value="n">{{ n }}</option>
                        </select>
                        <button @click="addToCart"
                                :disabled="sizeEntries.length && !selectedSize || inStock < 1"
                                class="flex-1 rounded-full bg-ink py-3 font-bold text-ivory transition hover:bg-verde-dark disabled:cursor-not-allowed disabled:opacity-40">
                            Agregar al carrito
                        </button>
                    </div>
                    <p v-if="!unavailable" class="mt-4 text-xs text-stone-500">¿Sos cliente? Apartá tus artículos sin pagar y retiralos en hasta 2 días.</p>

                    <div v-if="unavailable" class="mt-7 rounded-2xl border border-stone-200 bg-ivory p-5">
                        <p class="text-sm text-stone-600">
                            {{ state === 'reserved'
                                ? 'Este artículo está apartado: no quedan unidades disponibles por ahora.'
                                : 'Este artículo está agotado: no quedan unidades disponibles por ahora.' }}
                            Escribinos y te avisamos si vuelve a entrar.
                        </p>
                    </div>

                    <div v-if="!user()" class="mt-4 space-y-2">
                        <a :href="pedirWhatsapp()" target="_blank" rel="noopener"
                           class="flex items-center justify-center gap-2 rounded-full bg-green-600 py-3 font-bold text-ivory transition hover:bg-green-700">
                            <AppIcon name="whatsapp" filled />
                            Pedir por WhatsApp
                        </a>
                        <a :href="compartir()" target="_blank" rel="noopener"
                           class="flex items-center justify-center gap-2 rounded-full border border-emerald-500 py-2.5 text-sm font-bold text-emerald-600 transition hover:bg-emerald-50">
                            Compartir por WhatsApp
                        </a>
                        <p class="pt-1 text-center text-xs text-stone-500">Sin cuenta podés pedirlo así. Con cuenta: apartados en 48 h y descuentos.</p>
                    </div>
                    <a v-else :href="compartir()" target="_blank" rel="noopener"
                       class="mt-4 block rounded-full border border-emerald-500 py-2.5 text-center text-sm font-bold text-emerald-600 transition hover:bg-emerald-50">
                        Compartir por WhatsApp
                    </a>
                </div>
            </div>

            <!-- Reseñas -->
            <section class="mt-16 grid gap-8 lg:grid-cols-2">
                <div>
                    <h2 class="text-2xl font-black tracking-tight">Reseñas <span class="text-base font-normal text-stone-400">({{ reviewStats.count }})</span></h2>
                    <div v-if="reviews.length" class="mt-4 space-y-3">
                        <div v-for="r in reviews" :key="r.id" class="rounded-2xl border border-stone-200 bg-ivory p-4 shadow-sm">
                            <div class="flex items-center justify-between">
                                <p class="flex items-center gap-2 text-sm font-bold text-stone-900">
                                    {{ r.user?.name }}
                                    <span v-if="r.verified" class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700">Compra verificada</span>
                                </p>
                                <p class="text-sm text-amber-500">{{ stars(r.rating) }}</p>
                            </div>
                            <p v-if="r.comment" class="mt-2 break-words text-sm text-stone-600">{{ r.comment }}</p>
                        </div>
                    </div>
                    <p v-else class="mt-4 text-sm text-stone-500">Todavía no hay reseñas para este artículo.</p>
                </div>

                <div>
                    <h2 class="text-2xl font-black tracking-tight">Contanos tu experiencia</h2>
                    <form v-if="canReview" class="mt-4 space-y-3 rounded-2xl border border-stone-200 bg-ivory p-5 shadow-sm" @submit.prevent="submitReview">
                        <div>
                            <p class="mb-1 text-sm font-bold">Puntuación</p>
                            <div class="flex gap-1 text-2xl">
                                <button v-for="n in 5" :key="n" type="button" @click="rating = n"
                                        class="grid h-10 w-10 place-items-center text-amber-500" :class="n <= rating ? '' : 'opacity-25'">★</button>
                            </div>
                        </div>
                        <textarea v-model="comment" rows="3" placeholder="¿Cómo te fue con la medida, el material, la durabilidad?"
                                  class="w-full resize-y rounded-xl border border-stone-300 px-3 focus:border-ink focus:ring-black"></textarea>
                        <button type="submit" class="rounded-full bg-ink px-6 py-2.5 font-bold text-ivory transition hover:bg-verde-dark">Publicar reseña</button>
                        <p class="text-xs text-stone-500">Tu reseña se publicará cuando la revisemos.</p>
                    </form>
                    <div v-else class="mt-4 rounded-2xl border border-stone-200 bg-ivory p-6 text-center text-sm shadow-sm">
                        <p v-if="user()" class="text-stone-500">Ya dejaste tu reseña para este artículo.</p>
                        <template v-else>
                            <p class="text-stone-600">¿Lo probaste? Dejá tu opinión para ayudar a otros.</p>
                            <Link :href="route('login')" class="mt-3 inline-block rounded-full bg-ink px-6 py-2.5 font-bold text-ivory transition hover:bg-verde-dark">Ingresar para reseñar</Link>
                        </template>
                    </div>
                </div>
            </section>

            <section v-if="related.length" class="mt-16 pb-8">
                <h2 class="mb-4 text-2xl font-black tracking-tight">También te puede gustar</h2>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <ProductCard v-for="p in related" :key="p.id" :product="p" />
                </div>
            </section>
        </div>

        <Teleport to="body">
            <div v-if="zoomOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-ink/90 p-4 sm:p-8" @click.self="closeZoom">
                <div class="relative w-full max-w-4xl">
                    <button @click="closeZoom" class="absolute right-2 top-2 z-10 grid h-10 w-10 place-items-center rounded-full bg-ivory/10 text-sm text-ivory transition hover:bg-ivory/20" aria-label="Cerrar zoom">✕</button>
                    <div ref="zoomRef" class="touch-none select-none overflow-hidden rounded-2xl"
                         @pointerdown="onZoomPointerDown" @pointermove="onZoomPointerMove" @pointerup="onZoomPointerUp" @pointercancel="onZoomPointerUp">
                        <img :src="mainImage" :alt="product.name" draggable="false" class="max-h-[85vh] w-full object-contain"
                             :style="zoomImageStyle()" />
                    </div>
                    <p class="mt-3 text-center text-xs text-stone-400">Mové el cursor o tocá para ampliar · Arrastrá para mover · Esc para cerrar</p>
                </div>
            </div>
        </Teleport>
    </StoreLayout>
</template>