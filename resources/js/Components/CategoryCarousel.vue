<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useFestivity } from '../composables/useFestivity.js';

const { active, imageUrl, theme, year } = useFestivity();

const props = defineProps({
    categories: { type: Array, default: () => [] },
    interval: { type: Number, default: 5000 },
});

const tabs = computed(() => props.categories.filter((c) => c?.banners?.some((b) => b?.image)));
const hasTabs = computed(() => tabs.value.length > 0);

const activeCat = ref(0);
const activeBanner = ref(0);
const paused = ref(false);
const reduceMotion = ref(false);
const progressKey = ref(0);
let timer = null;
let touchX = 0;

const currentCategory = computed(() => tabs.value[activeCat.value] ?? null);
const banners = computed(() => (currentCategory.value?.banners ?? []).filter((b) => b?.image));
const totalBanners = computed(() => banners.value.length);
const currentBanner = computed(() => banners.value[activeBanner.value] ?? null);

const canRotate = computed(() => tabs.value.length > 1 || totalBanners.value > 1);

const clearTimer = () => {
    if (timer) {
        window.clearTimeout(timer);
        timer = null;
    }
};

const schedule = () => {
    clearTimer();

    if (!canRotate.value || reduceMotion.value || paused.value) {
        return;
    }

    progressKey.value += 1;
    timer = window.setTimeout(advance, props.interval);
};

const advance = () => {
    if (!totalBanners.value) {
        return;
    }

    if (activeBanner.value + 1 < totalBanners.value) {
        activeBanner.value += 1;
    } else {
        activeCat.value = (activeCat.value + 1) % tabs.value.length;
        activeBanner.value = 0;
    }

    schedule();
};

const goBanner = (index) => {
    if (!totalBanners.value) {
        return;
    }

    activeBanner.value = (index + totalBanners.value) % totalBanners.value;
    schedule();
};

const selectCategory = (index) => {
    if (index === activeCat.value) {
        return;
    }

    activeCat.value = index;
    activeBanner.value = 0;
    schedule();
};

const selectBanner = (index) => {
    activeBanner.value = index;
    schedule();
};

const pause = () => {
    paused.value = true;
    clearTimer();
};

const resume = () => {
    paused.value = false;
    schedule();
};

const onTouchStart = (event) => {
    touchX = event.changedTouches[0].clientX;
};

const onTouchEnd = (event) => {
    if (totalBanners.value < 2) {
        return;
    }

    const delta = event.changedTouches[0].clientX - touchX;

    if (Math.abs(delta) < 50) {
        return;
    }

    goBanner(activeBanner.value + (delta < 0 ? 1 : -1));
};

onMounted(() => {
    reduceMotion.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    schedule();
});

onBeforeUnmount(clearTimer);
</script>

<template>
    <section
        v-if="hasTabs"
        class="bg-ink"
        :class="{ 'festivity-carousel': active }"
        :style="{
            '--cc-interval': `${interval}ms`,
            '--festivity-carousel-image': imageUrl('carrusel-bg') ? `url(${imageUrl('carrusel-bg')})` : undefined,
        }"
        role="region"
        aria-label="Categorías destacadas"
    >
        <div class="mx-auto max-w-7xl px-4 pb-10 pt-2.5 md:pb-14 md:pt-3">
            <div class="flex flex-wrap items-center justify-center gap-2.5 sm:gap-3" role="tablist" aria-label="Categorías">
                <button
                    v-for="(category, index) in tabs"
                    :key="category.id ?? index"
                    type="button"
                    role="tab"
                    class="rounded-full px-4 py-2 text-sm font-black uppercase tracking-[0.14em] transition duration-300 md:px-5 md:text-base"
                    :class="index === activeCat
                        ? 'bg-ivory text-ink shadow-lg shadow-black/30'
                        : 'bg-white/5 text-stone-300 ring-1 ring-inset ring-white/10 hover:bg-white/10 hover:text-ivory'"
                    :aria-selected="index === activeCat"
                    @click="selectCategory(index)"
                >
                    {{ category.name }}
                </button>
            </div>

            <div class="mt-2 min-h-[3.5rem]" aria-live="polite">
                <div :key="`cc-text-${activeCat}`" class="animate-cc-fade">
                    <p v-if="currentCategory.eyebrow" class="text-[11px] font-bold uppercase tracking-[0.28em] text-verde-light md:text-xs">
                        {{ currentCategory.eyebrow }}
                    </p>
                    <h2 v-if="currentCategory.title" class="mt-2 text-2xl font-black leading-[1.15] tracking-tight text-ivory sm:text-3xl md:text-4xl">
                        {{ currentCategory.title }}
                    </h2>
                    <p v-if="currentCategory.description" class="mt-2.5 max-w-xl text-sm text-stone-300 md:text-base">
                        {{ currentCategory.description }}
                    </p>
                </div>
            </div>

            <div
                class="group relative mt-2 overflow-hidden rounded-[1.5rem] bg-ink-soft shadow-[0_24px_50px_-25px_rgba(0,0,0,0.75)] ring-1 ring-white/10 aspect-[4/5] sm:aspect-[2/1] lg:aspect-[3/1]"
                tabindex="0"
                @mouseenter="pause"
                @mouseleave="resume"
                @focusin="pause"
                @focusout="resume"
                @keydown.left.prevent="goBanner(activeBanner - 1)"
                @keydown.right.prevent="goBanner(activeBanner + 1)"
                @touchstart.passive="onTouchStart"
                @touchend.passive="onTouchEnd"
            >
                <div
                    v-for="(banner, index) in banners"
                    :key="`${currentCategory.id ?? activeCat}-${banner.id ?? index}`"
                    class="absolute inset-0 transition-opacity duration-700 ease-out"
                    :class="index === activeBanner ? 'z-10 opacity-100' : 'z-0 opacity-0'"
                    :aria-hidden="index !== activeBanner"
                >
                    <picture>
                        <source v-if="banner.image_mobile" media="(max-width: 639px)" :srcset="banner.image_mobile">
                        <img
                            :src="banner.image"
                            :alt="banner.alt || currentCategory.name"
                            class="h-full w-full object-cover"
                            :loading="index === 0 ? 'eager' : 'lazy'"
                            :fetchpriority="index === 0 ? 'high' : 'auto'"
                            decoding="async"
                        >
                    </picture>
                </div>

                <div class="pointer-events-none absolute inset-x-0 bottom-0 z-20 h-28 bg-gradient-to-t from-ink/70 to-transparent"></div>

                <div
                    v-if="theme === 'anio-nuevo' && year"
                    class="pointer-events-none absolute left-3 top-3 z-30 rounded-2xl border border-[#f4c95d]/30 bg-ink/50 px-3 py-2 text-left shadow-[0_12px_35px_-12px_rgba(0,0,0,0.7)] backdrop-blur-md sm:left-6 sm:top-6 sm:px-5 sm:py-3"
                >
                    <p class="text-[8px] font-bold uppercase tracking-[0.28em] text-[#f4c95d]/80 sm:text-[10px]">
                        Año Nuevo
                    </p>
                    <p class="font-display text-3xl font-black leading-none tracking-tighter text-[#f4c95d] drop-shadow-[0_2px_16px_rgba(244,201,93,0.35)] sm:text-5xl">
                        {{ year }}
                    </p>
                </div>

                <Link
                    :href="currentCategory.link || route('products.index')"
                    class="absolute inset-0 z-20"
                    :aria-label="`Ver ${currentCategory.name}`"
                ></Link>

                <div class="absolute bottom-4 left-4 z-30 flex items-center gap-1.5 md:bottom-6 md:left-6">
                    <button
                        v-for="(banner, index) in banners"
                        :key="`dot-${index}`"
                        type="button"
                        class="h-1 rounded-full transition-all duration-300"
                        :class="index === activeBanner ? 'w-6 bg-ivory' : 'w-2.5 bg-ivory/40 hover:bg-ivory/70'"
                        :aria-label="`Ir al banner ${index + 1}`"
                        :aria-current="index === activeBanner"
                        @click.stop="selectBanner(index)"
                    ></button>
                </div>

                <span class="pointer-events-none absolute bottom-4 right-4 z-30 inline-flex items-center gap-1.5 rounded-full bg-ink/40 px-3.5 py-1.5 text-sm font-bold text-ivory backdrop-blur transition-transform duration-300 group-hover:translate-x-0.5 md:bottom-6 md:right-6">
                    Ver categoría
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                </span>

                <div
                    v-if="canRotate && !reduceMotion"
                    :key="`cc-prog-${progressKey}`"
                    class="cc-progress pointer-events-none absolute bottom-0 left-0 z-30 h-0.5 bg-verde"
                    :style="{ animationPlayState: paused ? 'paused' : 'running' }"
                ></div>
            </div>
        </div>
    </section>
</template>

<style scoped>
@keyframes ccProgress {
    from {
        width: 0%;
    }
    to {
        width: 100%;
    }
}

.cc-progress {
    width: 0;
    animation: ccProgress linear forwards;
    animation-duration: var(--cc-interval, 5000ms);
}

@keyframes ccFadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-cc-fade {
    animation: ccFadeUp 0.5s ease both;
}

@media (prefers-reduced-motion: reduce) {
    .animate-cc-fade {
        animation: none;
    }
}
</style>
