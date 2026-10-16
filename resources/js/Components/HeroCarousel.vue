<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    banners: { type: Array, default: () => [] },
    interval: { type: Number, default: 6000 },
});

const slides = computed(() => props.banners.filter((banner) => banner && banner.image));
const hasSlides = computed(() => slides.value.length > 0);
const total = computed(() => slides.value.length);
const current = ref(0);
const paused = ref(false);
const reduceMotion = ref(false);
const progressKey = ref(0);
const now = ref(Date.now());
let timer = null;
let clock = null;
let touchX = 0;

const active = computed(() => slides.value[current.value] ?? null);
const pad = (value) => String(value).padStart(2, '0');

const remaining = computed(() => {
    const target = active.value?.countdown_to ? new Date(active.value.countdown_to).getTime() : 0;
    const diff = Math.max(0, target - now.value);

    return {
        d: Math.floor(diff / 86400000),
        h: Math.floor((diff % 86400000) / 3600000),
        m: Math.floor((diff % 3600000) / 60000),
        s: Math.floor((diff % 60000) / 1000),
        done: diff <= 0,
    };
});

const clearTimer = () => {
    if (timer) {
        window.clearTimeout(timer);
        timer = null;
    }
};

const schedule = () => {
    clearTimer();

    if (total.value < 2 || reduceMotion.value || paused.value) {
        return;
    }

    timer = window.setTimeout(() => go(current.value + 1), props.interval);
};

const go = (index) => {
    if (!hasSlides.value) {
        return;
    }

    current.value = (index + total.value) % total.value;
    progressKey.value += 1;
    schedule();
};

const next = () => go(current.value + 1);
const prev = () => go(current.value - 1);

const pause = () => {
    paused.value = true;
    clearTimer();
};

const resume = () => {
    paused.value = false;
    progressKey.value += 1;
    schedule();
};

const onTouchStart = (event) => {
    touchX = event.changedTouches[0].clientX;
};

const onTouchEnd = (event) => {
    const delta = event.changedTouches[0].clientX - touchX;

    if (Math.abs(delta) < 50) {
        return;
    }

    delta < 0 ? next() : prev();
};

onMounted(() => {
    reduceMotion.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    schedule();
    clock = window.setInterval(() => (now.value = Date.now()), 1000);
});

onBeforeUnmount(() => {
    clearTimer();
    if (clock) {
        window.clearInterval(clock);
    }
});
</script>

<template>
    <section v-if="hasSlides" class="bg-ink" :style="{ '--hero-interval': `${interval}ms` }" role="region" aria-roledescription="carrusel" aria-label="Destacados">
        <div class="mx-auto max-w-7xl px-4 pb-8 pt-5 md:pb-12 md:pt-7">
            <div class="flex items-end justify-between gap-6">
                <div class="min-w-0" aria-live="polite">
                    <div :key="`text-${current}`" class="animate-hero-fade">
                        <p v-if="active.eyebrow" class="text-[11px] font-bold uppercase tracking-[0.28em] text-verde-light md:text-xs">
                            {{ active.eyebrow }}
                        </p>
                        <h1 class="hero-title mt-2.5 text-3xl font-black leading-[1.15] tracking-tight text-ivory sm:text-4xl md:text-5xl">
                            {{ active.title }}
                        </h1>
                        <p v-if="active.subtitle" class="mt-3 max-w-xl text-sm text-stone-300 md:text-base">
                            {{ active.subtitle }}
                        </p>
                    </div>
                </div>

                <span v-if="total > 1" class="hidden shrink-0 font-display text-sm text-stone-400 md:block">
                    <b class="text-base text-ivory">{{ pad(current + 1) }}</b> / {{ pad(total) }}
                </span>
            </div>

            <div
                class="group relative mt-5 overflow-hidden rounded-[1.5rem] bg-ink-soft shadow-[0_24px_50px_-25px_rgba(0,0,0,0.75)] ring-1 ring-white/10 aspect-[4/5] sm:aspect-[2/1] lg:aspect-[3/1]"
                tabindex="0"
                @mouseenter="pause"
                @mouseleave="resume"
                @focusin="pause"
                @focusout="resume"
                @keydown.left.prevent="prev"
                @keydown.right.prevent="next"
                @touchstart.passive="onTouchStart"
                @touchend.passive="onTouchEnd"
            >
                <div
                    v-for="(banner, index) in slides"
                    :key="banner.id ?? index"
                    class="absolute inset-0 transition-opacity duration-700 ease-out"
                    :class="index === current ? 'z-10 opacity-100' : 'z-0 opacity-0'"
                    :aria-hidden="index !== current"
                >
                    <picture>
                        <source v-if="banner.image_mobile" media="(max-width: 639px)" :srcset="banner.image_mobile">
                        <img
                            :src="banner.image"
                            :alt="banner.title || 'ROM\'A CLUB'"
                            class="h-full w-full object-cover"
                            :loading="index === 0 ? 'eager' : 'lazy'"
                            :fetchpriority="index === 0 ? 'high' : 'auto'"
                            decoding="async"
                        >
                    </picture>
                </div>

                <div class="pointer-events-none absolute inset-0 z-20 bg-gradient-to-t from-ink/75 via-ink/10 to-transparent"></div>

                <span
                    v-if="active.badge"
                    class="absolute left-4 top-4 z-20 rounded-full bg-ink/55 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-ivory backdrop-blur md:left-6 md:top-6"
                >
                    {{ active.badge }}
                </span>

                <div
                    v-if="active.countdown_to && !remaining.done"
                    class="absolute right-4 top-4 z-20 flex items-center gap-2 rounded-full bg-verde px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-ink md:right-6 md:top-6"
                >
                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-ink"></span>
                    Termina en
                    <span class="tabular-nums">
                        <template v-if="remaining.d">{{ remaining.d }}d </template>{{ pad(remaining.h) }}:{{ pad(remaining.m) }}:{{ pad(remaining.s) }}
                    </span>
                </div>

                <Link
                    :href="active.link || route('products.index')"
                    class="absolute inset-0 z-20"
                    :aria-label="active.title ? `Ver: ${active.title}` : 'Ver más'"
                ></Link>

                <span class="pointer-events-none absolute bottom-4 right-4 z-30 inline-flex items-center gap-2 rounded-full bg-ivory/95 px-4 py-2 text-sm font-bold text-ink shadow-lg transition-transform duration-300 group-hover:translate-x-1 md:bottom-6 md:right-6">
                    {{ active.cta_text || 'Ver más' }}
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                </span>

                <template v-if="total > 1">
                    <button
                        type="button"
                        class="absolute left-4 top-1/2 z-30 hidden -translate-y-1/2 items-center justify-center rounded-full border border-ivory/30 bg-ink/40 p-2.5 text-ivory backdrop-blur transition hover:bg-ink/75 md:flex"
                        aria-label="Anterior"
                        @click="prev"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    </button>
                    <button
                        type="button"
                        class="absolute right-4 top-1/2 z-30 hidden -translate-y-1/2 items-center justify-center rounded-full border border-ivory/30 bg-ink/40 p-2.5 text-ivory backdrop-blur transition hover:bg-ink/75 md:flex"
                        aria-label="Siguiente"
                        @click="next"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                    </button>

                    <div
                        v-if="!reduceMotion"
                        :key="`progress-${progressKey}`"
                        class="hero-progress pointer-events-none absolute bottom-0 left-0 z-30 h-1 bg-verde"
                        :style="{ animationPlayState: paused ? 'paused' : 'running' }"
                    ></div>
                </template>
            </div>

        </div>
    </section>
</template>

<style scoped>
@keyframes heroFadeUp {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes heroProgress {
    from {
        width: 0%;
    }
    to {
        width: 100%;
    }
}

.animate-hero-fade {
    animation: heroFadeUp 0.5s ease both;
}

.hero-progress {
    width: 0;
    animation: heroProgress linear forwards;
    animation-duration: var(--hero-interval, 6000ms);
}

.hero-title {
    text-wrap: balance;
}
</style>
