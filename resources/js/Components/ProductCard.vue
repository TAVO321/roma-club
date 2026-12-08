<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useMoney } from '../composables/useMoney.js';
import { useProductState } from '../composables/useProductState.js';
import AppIcon from './AppIcon.vue';
import CategoryIcon from './CategoryIcon.vue';
import { useFestivity } from '../composables/useFestivity.js';

const props = defineProps({
    product: { type: Object, required: true },
    showFav: { type: Boolean, default: false },
    isFav: { type: Boolean, default: false },
    tone: { type: String, default: 'ivory' },
    state: { type: String, default: 'available' },
});

const { moneyTrim } = useMoney();
const { active: festivityActive, imageUrl } = useFestivity();

const cardOverlay = computed(() => {
    if (!festivityActive.value) return null;
    return imageUrl('card-overlay');
});

const {
    unavailable,
    isReserved,
    isSoldOut,
    stateLabel,
    hasDiscount,
    discountPercent,
} = useProductState(() => props.product, () => props.state);

const primaryCategory = computed(() => props.product?.categories?.[0] ?? null);

const MAX_COLORS = 3;

const swatches = computed(() => [...(props.product?.color_swatches ?? [])]);
const dotSwatches = computed(() => swatches.value.filter((c) => c.hex));
const textSwatches = computed(() => swatches.value.filter((c) => !c.hex));
const shownDots = computed(() => dotSwatches.value.slice(0, MAX_COLORS));
const hiddenDotCount = computed(() => dotSwatches.value.length - shownDots.value.length);

const emit = defineEmits(['toggleFav']);

const cardEl = ref(null);
let revealObserver = null;

onMounted(() => {
    const el = cardEl.value?.$el ?? cardEl.value;
    if (!(el instanceof Element)) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        el.classList.add('is-visible');
        return;
    }
    revealObserver = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;
                const target = entry.target;
                const rect = target.getBoundingClientRect();
                const column = Math.max(0, Math.round(rect.left / Math.max(rect.width, 1)));
                target.style.setProperty('--reveal-delay', `${Math.min(column * 70, 280)}ms`);
                target.classList.add('is-visible');
                revealObserver.unobserve(target);
            }
        },
        { threshold: 0.1, rootMargin: '0px 0px -24px 0px' },
    );
    revealObserver.observe(el);
});

onBeforeUnmount(() => revealObserver?.disconnect());
</script>

<template>
    <Link ref="cardEl" :href="route('products.show', product.slug)" prefetch
          class="content-visibility-auto reveal-card group relative overflow-hidden rounded-2xl border border-black/[0.04] outline-none hover:border-black/[0.07] hover:shadow-[0_12px_40px_-12px_rgba(8,11,9,0.18)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
          :class="[
              tone === 'bone' ? 'bg-bone' : 'bg-ivory',
              { 'hween-card': festivityActive },
          ]">
        <div class="relative overflow-hidden" :class="tone === 'bone' ? 'bg-ivory/60' : 'bg-bone/60'">
            <img :src="product.image_webp || product.image" :alt="product.name" loading="lazy" decoding="async" width="480" height="480" :class="unavailable ? 'opacity-60 saturate-[0.85]' : ''" class="aspect-square w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04]" />
            <img
                v-if="cardOverlay"
                :src="cardOverlay"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 z-[5] h-full w-full object-contain opacity-100"
            />
            <span class="card-glare pointer-events-none absolute inset-0" aria-hidden="true" />
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/[0.06] to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100" />
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/[0.06] to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100" />
            <img v-if="isSoldOut" src="/stamps/agotado.webp" alt="Agotado"
                 class="pointer-events-none absolute inset-0 m-auto h-[70%] w-[70%] -rotate-[15deg] object-contain" />
            <img v-else-if="isReserved" src="/stamps/apartado.webp" alt="Apartado"
                 class="pointer-events-none absolute inset-0 m-auto h-[70%] w-[70%] -rotate-[15deg] object-contain" />
            <div class="absolute left-3 top-3 z-10 flex flex-col items-start gap-1.5">
                <span v-if="hasDiscount" class="rounded-full bg-[#b42318] px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-white shadow-sm sm:text-[11px]">
                    −{{ discountPercent }}%
                </span>
                <span v-if="product.gender" class="rounded-full border border-white/50 bg-ink/70 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-ivory capitalize backdrop-blur-md sm:text-[11px]">{{ product.gender }}</span>
            </div>
        </div>
        <div class="space-y-2 p-4 sm:p-5">
            <p class="flex min-w-0 items-center gap-2">
                <img v-if="product.brand_logo" :src="product.brand_logo" :alt="product.brand"
                     loading="lazy" decoding="async" width="160" height="64"
                     class="h-4 w-auto shrink-0 object-contain opacity-80 transition-opacity group-hover:opacity-100 md:h-5" />
                <span v-if="product.brand" class="truncate text-[11px] font-semibold uppercase tracking-[0.18em] text-stone-400">{{ product.brand }}</span>
            </p>
            <p class="truncate font-display text-[17px] font-semibold leading-snug tracking-tight text-ink md:text-lg"
               :title="product.name"
               :class="unavailable ? 'text-stone-400 line-through decoration-stone-300 decoration-1' : ''">{{ product.name }}</p>
            <div class="flex items-baseline gap-2 pt-0.5">
                <p class="text-[17px] font-semibold tabular-nums leading-none tracking-tight text-ink md:text-lg"
                   :class="unavailable ? 'text-stone-400 line-through decoration-stone-300 decoration-1' : ''">{{ moneyTrim(product.price) }}</p>
                <p v-if="product.compare_at_price" class="text-xs tabular-nums text-stone-400 line-through">{{ moneyTrim(product.compare_at_price) }}</p>
            </div>
            <div v-if="unavailable" class="flex flex-wrap items-center gap-1.5 pt-0.5">
                <span v-if="isReserved" class="rounded-full bg-amber-700/90 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-ivory">{{ stateLabel }}</span>
                <span v-else-if="isSoldOut" class="rounded-full bg-ink/75 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-ivory backdrop-blur-sm">{{ stateLabel }}</span>
            </div>
            <div v-if="swatches.length" class="flex flex-wrap items-center gap-1.5 pt-0.5">
                <span v-for="c in shownDots" :key="c.name" class="h-3.5 w-3.5 rounded-full ring-1 ring-black/10 transition-transform duration-200"
                      :style="{ backgroundColor: c.hex }" :title="c.name" :aria-label="c.name"></span>
                <span v-if="hiddenDotCount" class="grid h-3.5 min-w-3.5 place-items-center rounded-full bg-ink px-1 text-[8px] font-semibold leading-none text-ivory"
                      :title="dotSwatches.slice(MAX_COLORS).map((c) => c.name).join(', ')"
                      :aria-label="`+${hiddenDotCount} más`">
                    +{{ hiddenDotCount }}
                </span>
                <span v-for="c in textSwatches" :key="c.name" class="rounded-full border border-stone-200 bg-stone-50 px-2 py-0.5 text-[10px] font-medium leading-none text-stone-500 capitalize" :title="c.name">{{ c.name }}</span>
            </div>

            <span v-if="primaryCategory?.icon" class="absolute bottom-4 right-4 z-20 grid h-10 w-10 shrink-0 place-items-center rounded-full border border-black/[0.05] bg-ivory/85 text-ink shadow-[0_2px_12px_rgba(8,11,9,0.08)] backdrop-blur-md transition-transform duration-300 group-hover:scale-105 sm:h-12 sm:w-12"
                  :title="primaryCategory.name" :aria-label="primaryCategory.name">
                <CategoryIcon :icon="primaryCategory.icon" size="h-7 w-7 sm:h-9 sm:w-9" icon-size="h-7 w-7 sm:h-9 sm:w-9" />
            </span>
            <span v-else-if="primaryCategory" class="absolute bottom-4 right-4 z-20 rounded-full border border-black/[0.05] bg-ivory/85 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.1em] leading-none text-stone-500 capitalize shadow-sm backdrop-blur-md sm:px-4 sm:py-2 sm:text-[11px]"
                  :title="primaryCategory.name">{{ primaryCategory.name }}</span>
        </div>
        <button v-if="showFav" @click.prevent="emit('toggleFav', product.id)"
                :class="[isFav ? 'bg-ink text-ivory ring-ink/20 fav-pop' : 'bg-ivory/85 text-stone-400 hover:text-ink ring-black/[0.06]']"
                class="absolute right-3 top-3 z-10 grid h-9 w-9 place-items-center rounded-full ring-1 shadow-sm backdrop-blur-md transition-colors duration-200 sm:h-10 sm:w-10"
                :title="isFav ? 'Quitar de favoritos' : 'Agregar a favoritos'"
                :aria-label="isFav ? 'Quitar de favoritos' : 'Agregar a favoritos'">
            <AppIcon name="heart" :filled="isFav" />
        </button>
    </Link>
</template>

<style scoped>
.reveal-card {
    opacity: 0;
    transform: translateY(16px);
    transition:
        opacity 0.6s cubic-bezier(0.22, 1, 0.36, 1) var(--reveal-delay, 0ms),
        transform 0.6s cubic-bezier(0.22, 1, 0.36, 1) var(--reveal-delay, 0ms),
        box-shadow 0.3s ease,
        border-color 0.3s ease;
}

.reveal-card.is-visible {
    opacity: 1;
    transform: translateY(0);
}

.reveal-card.is-visible:hover {
    transform: translateY(-2px);
}

.card-glare {
    overflow: hidden;
}

.card-glare::after {
    content: '';
    position: absolute;
    inset: -40%;
    background: linear-gradient(
        105deg,
        transparent 38%,
        rgba(255, 255, 255, 0.14) 46%,
        rgba(255, 255, 255, 0.38) 50%,
        rgba(255, 255, 255, 0.14) 54%,
        transparent 62%
    );
    transform: translateX(-130%) rotate(0.001deg);
    pointer-events: none;
    opacity: 0;
}

.group:hover .card-glare::after {
    animation: card-sweep 0.95s cubic-bezier(0.4, 0, 0.2, 1) forwards;
}

@keyframes card-sweep {
    0% {
        opacity: 0;
        transform: translateX(-130%) rotate(0.001deg);
    }
    12% {
        opacity: 1;
    }
    100% {
        opacity: 0;
        transform: translateX(130%) rotate(0.001deg);
    }
}

.fav-pop {
    animation: fav-pop 0.45s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes fav-pop {
    0% {
        transform: scale(1);
    }
    35% {
        transform: scale(1.22);
    }
    60% {
        transform: scale(0.92);
    }
    100% {
        transform: scale(1);
    }
}

@media (prefers-reduced-motion: reduce) {
    .reveal-card {
        opacity: 1;
        transform: none;
        transition: none;
    }

    .group:hover .card-glare::after,
    .fav-pop {
        animation: none;
    }
}
</style>
