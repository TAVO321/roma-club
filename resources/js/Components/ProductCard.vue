<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useMoney } from '../composables/useMoney.js';
import AppIcon from './AppIcon.vue';
import CategoryIcon from './CategoryIcon.vue';

const props = defineProps({
    product: { type: Object, required: true },
    showFav: { type: Boolean, default: false },
    isFav: { type: Boolean, default: false },
    badges: { type: String, default: 'none' },
    tone: { type: String, default: 'ivory' },
    state: { type: String, default: 'available' },
});

const { money, moneyTrim } = useMoney();

const unavailable = computed(() => props.state !== 'available');
const isReserved = computed(() => props.state === 'reserved');
const isSoldOut = computed(() => props.state === 'soldout');
const stateLabel = computed(() => (isReserved.value ? 'Apartado' : 'Agotado'));

const primaryCategory = computed(() => props.product?.categories?.[0] ?? null);

const MAX_COLORS = 3;

const swatches = computed(() => [...(props.product?.color_swatches ?? [])]);
const dotSwatches = computed(() => swatches.value.filter((c) => c.hex));
const textSwatches = computed(() => swatches.value.filter((c) => !c.hex));
const shownDots = computed(() => dotSwatches.value.slice(0, MAX_COLORS));
const hiddenDotCount = computed(() => dotSwatches.value.length - shownDots.value.length);

const emit = defineEmits(['toggleFav']);
</script>

<template>
    <Link :href="route('products.show', product.slug)" prefetch
          class="content-visibility-auto group relative overflow-hidden rounded-xl border border-stone-200 transition hover:-translate-y-1 hover:shadow-xl"
          :class="tone === 'bone' ? 'bg-bone' : 'bg-ivory'">
        <div class="relative overflow-hidden" :class="tone === 'bone' ? 'bg-ivory' : 'bg-bone'">
            <img :src="product.image_webp || product.image" :alt="product.name" loading="lazy" decoding="async" width="480" height="480" :class="unavailable ? 'opacity-70' : ''" class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105" />
            <img v-if="isSoldOut" src="/stamps/agotado.webp" alt="Agotado"
                 class="pointer-events-none absolute inset-0 m-auto h-[70%] w-[70%] -rotate-[15deg] object-contain" />
            <img v-else-if="isReserved" src="/stamps/apartado.webp" alt="Apartado"
                 class="pointer-events-none absolute inset-0 m-auto h-[70%] w-[70%] -rotate-[15deg] object-contain" />
            <span v-if="product.gender" class="absolute left-3 top-3 rounded-full border border-white/60 bg-ink/80 px-3 py-1 text-[11px] font-black uppercase tracking-wider text-ivory capitalize backdrop-blur-sm">{{ product.gender }}</span>
        </div>
        <div class="p-4">
            <p class="flex min-w-0 items-center gap-1.5">
<img v-if="product.brand_logo" :src="product.brand_logo" :alt="product.brand"
                 loading="lazy" decoding="async" width="160" height="64"
                 class="h-5 w-auto shrink-0 object-contain md:h-6" />
                <span v-if="product.brand" class="text-sm font-black tracking-tight text-ink md:text-lg">{{ product.brand }}</span>
            </p>
            <div class="mt-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Modelo</p>
                <p class="mt-0 truncate text-base font-black leading-tight tracking-tight text-ink md:text-lg" :title="product.name" :class="unavailable ? 'line-through decoration-2' : ''">{{ product.name }}</p>
            </div>
            <div class="mt-0 flex items-center gap-2">
                <p class="text-lg font-black leading-tight tracking-tight text-ink md:text-xl" :class="unavailable ? 'line-through opacity-70' : ''">{{ moneyTrim(product.price) }}</p>
                <p v-if="product.compare_at_price" class="text-sm text-stone-400 line-through">{{ moneyTrim(product.compare_at_price) }}</p>
            </div>
            <div v-if="unavailable || (badges !== 'none' && product.compare_at_price)" class="mt-1 flex flex-wrap items-center gap-1">
                <span v-if="isReserved" class="rounded-full bg-amber-600 px-2 py-0.5 text-[10px] font-bold text-ivory">{{ stateLabel }}</span>
                <span v-else-if="isSoldOut" class="rounded-full bg-ink/80 px-2 py-0.5 text-[10px] font-bold text-ivory">{{ stateLabel }}</span>
                <span v-if="product.compare_at_price" class="rounded-full bg-verde px-2 py-0.5 text-[10px] font-bold text-ivory">Oferta</span>
            </div>
            <div v-if="swatches.length" class="mt-1 flex flex-wrap items-center gap-1.5">
                <span v-for="c in shownDots" :key="c.name" class="h-4 w-4 rounded-full border border-stone-300/60"
                      :style="{ backgroundColor: c.hex }" :title="c.name" :aria-label="c.name"></span>
                <span v-if="hiddenDotCount" class="grid h-4 w-4 place-items-center rounded-full bg-ink text-[9px] font-bold leading-none text-ivory"
                      :title="dotSwatches.slice(MAX_COLORS).map((c) => c.name).join(', ')"
                      :aria-label="`+${hiddenDotCount} más`">
                    +{{ hiddenDotCount }}
                </span>
                <span v-for="c in textSwatches" :key="c.name" class="rounded-full bg-stone-500 px-2.5 py-1 text-[10px] font-bold leading-none text-ivory capitalize" :title="c.name">{{ c.name }}</span>
            </div>

            <span v-if="primaryCategory?.icon" class="absolute bottom-3 right-3 z-10 grid h-12 w-12 shrink-0 place-items-center rounded-full text-ink sm:h-14 sm:w-14"
                  :title="primaryCategory.name" :aria-label="primaryCategory.name">
                <CategoryIcon :icon="primaryCategory.icon" size="h-10 w-10 sm:h-12 sm:w-12" icon-size="h-10 w-10 sm:h-12 sm:w-12" />
            </span>
            <span v-else-if="primaryCategory" class="absolute bottom-3 right-3 z-10 rounded-full px-3.5 py-2 text-xs font-bold leading-none text-stone-600 capitalize sm:px-4 sm:py-2.5 sm:text-sm"
                  :class="tone === 'bone' ? 'bg-bone' : 'bg-ivory'"
                  :title="primaryCategory.name">{{ primaryCategory.name }}</span>
        </div>
        <button v-if="showFav" @click.prevent="emit('toggleFav', product.id)"
                :class="isFav ? 'bg-ink text-ivory' : 'bg-ivory/90 text-stone-500 hover:text-ink'"
                class="absolute right-3 top-3 grid h-10 w-10 place-items-center rounded-full shadow"
                :title="isFav ? 'Quitar de favoritos' : 'Agregar a favoritos'"
                :aria-label="isFav ? 'Quitar de favoritos' : 'Agregar a favoritos'">
            <AppIcon name="heart" :filled="isFav" />
        </button>
    </Link>
</template>
