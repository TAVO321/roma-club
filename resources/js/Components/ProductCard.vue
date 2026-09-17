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

const { money } = useMoney();

const unavailable = computed(() => props.state !== 'available');
const stateLabel = computed(() => (props.state === 'reserved' ? 'Apartado' : 'Agotado'));

const withIcons = computed(() => (props.product?.categories ?? []).filter((c) => c.icon));

const MAX_ICONS = 3;
const MAX_COLORS = 3;

const shownIcons = computed(() => withIcons.value.slice(0, MAX_ICONS));
const hiddenIconCount = computed(() => withIcons.value.length - shownIcons.value.length);

const colors = computed(() => [...(props.product?.colors ?? [])]);
const shownColors = computed(() => colors.value.slice(0, MAX_COLORS));
const hiddenColorCount = computed(() => colors.value.length - shownColors.value.length);

const emit = defineEmits(['toggleFav']);
</script>

<template>
    <Link :href="route('products.show', product.slug)" prefetch
          class="content-visibility-auto group relative overflow-hidden rounded-xl border border-stone-200 transition hover:-translate-y-1 hover:shadow-xl"
          :class="tone === 'bone' ? 'bg-bone' : 'bg-ivory'">
        <div class="relative overflow-hidden" :class="tone === 'bone' ? 'bg-ivory' : 'bg-bone'">
            <img :src="product.image_webp || product.image" :alt="product.name" loading="lazy" decoding="async" width="480" height="480" :class="unavailable ? 'opacity-70' : ''" class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105" />
            <img v-if="unavailable" src="/stamps/agotado.png" alt="Agotado"
                 class="pointer-events-none absolute inset-0 m-auto h-[70%] w-[70%] -rotate-[15deg] object-contain" />
        </div>
        <div class="p-4">
            <p class="hidden items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-stone-400 md:flex">
                <span class="shrink-0">Marca:</span>
                <span class="min-w-0 truncate rounded-full bg-ink px-2.5 py-0.5 font-black tracking-widest text-ivory">{{ product.brand }}</span>
            </p>
            <div class="md:hidden">
                <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Marca:</p>
                <span class="mt-1 inline-block max-w-full rounded-full bg-ink px-2.5 py-0.5 text-[10px] font-black tracking-widest text-ivory">{{ product.brand }}</span>
            </div>
            <p class="mt-1.5 hidden items-baseline gap-1 text-sm md:flex">
                <span class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-stone-400">Modelo:</span>
                <span class="min-w-0 flex-1 truncate font-bold" :class="unavailable ? 'line-through decoration-2' : ''">{{ product.name }}</span>
            </p>
            <div class="mt-1.5 md:hidden">
                <p class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Modelo:</p>
                <p class="mt-0.5 break-words text-sm font-bold" :class="unavailable ? 'line-through decoration-2' : ''">{{ product.name }}</p>
            </div>
            <div class="mt-1 flex items-center gap-2">
                <p class="text-sm font-black text-stone-900" :class="unavailable ? 'line-through opacity-70' : ''">{{ money(product.price) }}</p>
                <p v-if="product.compare_at_price" class="text-xs text-stone-400 line-through">{{ money(product.compare_at_price) }}</p>
            </div>
            <div v-if="unavailable || (badges !== 'none' && (product.compare_at_price || product.gender || product.color))" class="mt-2 flex flex-wrap items-center gap-1">
                <span v-if="unavailable" class="rounded-full px-2 py-0.5 text-[10px] font-bold text-ivory" :class="state === 'reserved' ? 'bg-amber-600' : 'bg-ink/80'">{{ stateLabel }}</span>
                <span v-if="product.compare_at_price" class="rounded-full bg-verde px-2 py-0.5 text-[10px] font-bold text-ivory">Oferta</span>
                <span v-if="product.gender" class="rounded-full bg-stone-700 px-2 py-0.5 text-[10px] font-bold text-ivory capitalize">{{ product.gender }}</span>
                <span v-if="colors.length === 1" class="rounded-full bg-stone-500 px-2 py-0.5 text-[10px] font-bold text-ivory capitalize">{{ product.color }}</span>
            </div>
            <div v-if="colors.length > 1" class="mt-2 flex items-center gap-1">
                <span v-for="c in shownColors" :key="c" class="rounded-full bg-stone-500 px-2.5 py-0.5 text-[10px] font-bold text-ivory capitalize" :title="c">{{ c }}</span>
                <span v-if="hiddenColorCount" class="rounded-full bg-ink px-2.5 py-0.5 text-[10px] font-bold text-ivory" :title="colors.slice(MAX_COLORS).join(', ')"
                      :aria-label="`+${hiddenColorCount} más`">
                    +{{ hiddenColorCount }}
                </span>
            </div>
            <div v-if="withIcons.length" class="mt-2 flex items-center gap-1">
                <span v-for="c in shownIcons" :key="c.id"
                      class="grid h-7 w-7 place-items-center rounded-full bg-ivory text-ink shadow-sm"
                      :title="c.name" :aria-label="c.name">
                    <CategoryIcon :icon="c.icon" size="h-6 w-6" icon-size="h-6 w-6" />
                </span>
                <span v-if="hiddenIconCount" class="grid h-7 w-7 place-items-center rounded-full bg-ink text-[10px] font-bold text-ivory shadow-sm"
                      :title="withIcons.slice(MAX_ICONS).map((c) => c.name).join(', ')"
                      :aria-label="`+${hiddenIconCount} más`">
                    +{{ hiddenIconCount }}
                </span>
            </div>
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
