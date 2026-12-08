<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Decoración festiva estática de alto detalle con detalle por scroll,
 * configurada desde config/festivities.php. No hay animaciones en
 * bucle: el componente escucha el scroll (rAF, nunca más de un frame
 * pendiente) y escribe la variable CSS --scroll (0 → 1) en la capa,
 * que alimenta:
 *
 * - la barra de progreso con su marcador de festividad,
 * - el parallax por capas (nieve, orbes y murciélagos),
 * - la araña que desciende por su hilo al bajar la página.
 *
 * Las formas y el tema se cofiguran en config/festivities.php
 * (themes[*].decor: 'particles' = 'nieve'|'orbes'|null, 'count') y las
 * paletas en resources/css/app.css. Cada festividad añade además tres
 * acentos mínimos en los bordes (THEME_ACCENTS) y un emblema que baja
 * por un hilo con el scroll, sin texto ni bloques que ocupen espacio.
 */
const page = usePage();

const festivity = computed(() => {
    const f = page.props.festivity;

    return f?.theme && f.theme !== 'none' ? f : null;
});

const particleShape = computed(() => festivity.value?.decor?.particles ?? null);

const showParticles = computed(
    () => particleShape.value && Number(festivity.value?.decor?.count ?? 0) > 0,
);

const particles = computed(() => {
    if (!showParticles.value) {
        return [];
    }

    const count = Number(festivity.value.decor.count);
    const orbes = particleShape.value === 'orbes';

    // Posiciones y profundidades deterministas por índice.
    return Array.from({ length: count }, (_, i) => ({
        shape: particleShape.value,
        color: orbes ? (i % 2 ? '#58187b' : '#f97a14') : '#ffffff',
        left: (i * 61.8) % 92 + 4,
        top: (i * 37) % 86 + 6,
        size: orbes ? 14 + ((i * 23) % 18) : 3 + ((i * 17) % 6),
        blur: !orbes && i % 3 === 0,
        depth: (orbes ? 60 : 40) + (i % 4) * 30,
    }));
});

// Murciélagos posados, estáticos, cada uno a su profundidad (halloween).
const bats = [
    { top: '16%', left: '74%', size: 24, depth: 70, rotate: '-14deg', mobile: false },
    { top: '40%', left: '86%', size: 18, depth: 40, rotate: '10deg', mobile: false },
    { top: '58%', left: '10%', size: 22, depth: 100, rotate: '-6deg', mobile: true },
];

// Acentos mínimos por festividad: tres guiños en los bordes, sin ocupar
// espacio ni tapar contenido. Halloween tiene su propia escena abajo.
const THEME_ACCENTS = {
    'anio-nuevo': [
        { icon: '🎆', top: '14%', right: '4%', size: 28, depth: 70, rotate: '-8deg' },
        { icon: '🥂', top: '42%', left: '3%', size: 24, depth: 120, rotate: '6deg' },
        { icon: '✨', top: '70%', right: '4%', size: 24, depth: 170, rotate: '-4deg' },
    ],
    'san-valentin': [
        { icon: '💌', top: '14%', right: '4%', size: 26, depth: 70, rotate: '-6deg' },
        { icon: '🌹', top: '42%', left: '3%', size: 24, depth: 120, rotate: '8deg' },
        { icon: '💕', top: '70%', right: '4%', size: 24, depth: 170, rotate: '-4deg' },
    ],
    'dia-madre': [
        { icon: '🌸', top: '14%', right: '4%', size: 28, depth: 70, rotate: '-6deg' },
        { icon: '💐', top: '42%', left: '3%', size: 24, depth: 120, rotate: '8deg' },
        { icon: '🌷', top: '70%', right: '4%', size: 24, depth: 170, rotate: '-4deg' },
    ],
    'dia-padre': [
        { icon: '⭐', top: '14%', right: '4%', size: 24, depth: 70, rotate: '-8deg' },
        { icon: '👔', top: '42%', left: '3%', size: 26, depth: 120, rotate: '6deg' },
        { icon: '🏆', top: '70%', right: '4%', size: 24, depth: 170, rotate: '-4deg' },
    ],
    'dia-nino': [
        { icon: '🎈', top: '14%', right: '4%', size: 28, depth: 70, rotate: '-6deg' },
        { icon: '🧸', top: '42%', left: '3%', size: 26, depth: 120, rotate: '8deg' },
        { icon: '🎨', top: '70%', right: '4%', size: 24, depth: 170, rotate: '-4deg' },
    ],
    'vuelta-colegio': [
        { icon: '🎒', top: '14%', right: '4%', size: 27, depth: 70, rotate: '-6deg' },
        { icon: '📚', top: '42%', left: '3%', size: 24, depth: 120, rotate: '8deg' },
        { icon: '✏️', top: '70%', right: '4%', size: 24, depth: 170, rotate: '-4deg' },
    ],
    'blackfriday': [
        { icon: '🏷️', top: '14%', right: '4%', size: 26, depth: 70, rotate: '-10deg' },
        { icon: '⚡', top: '42%', left: '3%', size: 26, depth: 120, rotate: '6deg' },
        { icon: '🛍️', top: '70%', right: '4%', size: 24, depth: 170, rotate: '-4deg' },
    ],
    'navidad': [
        { icon: '🎄', top: '14%', left: '3%', size: 28, depth: 70, rotate: '0deg' },
        { icon: '❄️', top: '42%', right: '4%', size: 24, depth: 120, rotate: '6deg' },
        { icon: '🎁', top: '70%', left: '3%', size: 26, depth: 170, rotate: '-4deg' },
    ],
};

const THEME_EMBLEMS = {
    'anio-nuevo': '🎆',
    'san-valentin': '❤️',
    'dia-madre': '🌷',
    'dia-padre': '🏆',
    'dia-nino': '🎈',
    'vuelta-colegio': '✏️',
    'blackfriday': '🛍️',
    'navidad': '⭐',
};

const themeAccents = computed(() => THEME_ACCENTS[festivity.value?.theme] ?? []);
const themeEmblem = computed(() => THEME_EMBLEMS[festivity.value?.theme] ?? null);

/* --- Motor de scroll: escribe --scroll (0 → 1) en rAF --- */

let frame = null;
const root = ref(null);

function onScroll() {
    if (frame !== null) {
        return;
    }

    frame = requestAnimationFrame(() => {
        frame = null;
        const doc = document.documentElement;
        const total = doc.scrollHeight - window.innerHeight;

        root.value?.style.setProperty(
            '--scroll',
            String(total > 0 ? Math.min(window.scrollY / total, 1) : 0),
        );
    });
}

onMounted(() => {
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);

    if (frame !== null) {
        cancelAnimationFrame(frame);
        frame = null;
    }
});
</script>

<template>
    <div ref="root" v-if="festivity" class="pointer-events-none fixed inset-0 z-30 overflow-hidden" aria-hidden="true">
        <!-- Barra de progreso del scroll con marcador de festividad. -->
        <div class="festivity-progress absolute left-0 top-0 h-1" :style="{ width: 'calc(var(--scroll, 0) * 100%)' }"></div>
        <span class="festivity-marker absolute top-1 text-base"
              :style="{ left: 'calc(var(--scroll, 0) * 100%)' }">{{ festivity.icons[0] }}</span>

        <!-- Brillo ambiental: gradiente por tema (app.css [data-festivity]). -->
        <div class="festivity-vignette absolute inset-0"></div>

        <!-- Partículas estáticas con parallax por profundidad. -->
        <div v-if="particles.length" class="festivity-particles absolute inset-0">
            <span v-for="(p, i) in particles" :key="'p-' + i"
                  class="festivity-particle festivity-parallax absolute rounded-full"
                  :class="[p.shape === 'nieve' ? 'festivity-nieve' : 'festivity-orbes', { 'festivity-blur': p.blur }]"
                  :style="{
                      left: p.left + '%',
                      top: p.top + '%',
                      width: p.size + 'px',
                      height: p.size + 'px',
                      '--depth': p.depth + 'px',
                  }">
                <span :style="{ color: p.color }"></span>
            </span>
        </div>

        <!-- Halloween: murciélagos estáticos, arañas discretas y acentos mínimos. -->
        <template v-if="festivity.theme === 'halloween'">
            <span v-for="(b, i) in bats" :key="'bat-' + i"
                  class="festivity-parallax absolute inline-block"
                  :class="b.mobile ? '' : 'hidden sm:block'"
                  :style="{
                      top: b.top,
                      left: b.left,
                      fontSize: b.size + 'px',
                      '--depth': b.depth + 'px',
                  }">
                <span :style="{ transform: 'rotate(' + b.rotate + ')' }">🦇</span>
            </span>

            <!-- Araña gris discreta: cuelga de un hilo corto en la esquina. -->
            <span class="festivity-parallax absolute left-5 top-16 hidden flex-col items-center sm:flex"
                  :style="{ '--depth': '24px' }">
                <span class="h-12 w-px bg-ivory/45"></span>
                <span class="festivity-web-spider -mt-1 rotate-[155deg] text-3xl leading-none">🕷️</span>
            </span>

            <!-- Hilo por el que baja la araña al hacer scroll (lado derecho). -->
            <div class="absolute right-6 top-0 hidden h-full sm:flex sm:flex-col sm:items-center">
                <span class="festivity-thread relative w-px bg-ivory/70"
                      :style="{ height: 'calc(6vh + var(--scroll, 0) * 55vh)' }">
                    <span class="festivity-web-spider absolute left-1/2 top-full -translate-x-1/2 -rotate-6 text-[2.8rem] leading-none">
                        🕷️
                    </span>
                </span>
            </div>

        </template>

        <!-- Resto de festividades: dos acentos de borde, sin bloques de texto. -->
        <template v-else>
            <span v-for="(a, i) in themeAccents" :key="'accent-' + i"
                  class="festivity-parallax festivity-accent-icon absolute hidden select-none sm:block"
                  :style="{
                      top: a.top,
                      left: a.left,
                      right: a.right,
                      fontSize: a.size + 'px',
                      '--depth': a.depth + 'px',
                  }">
                <span :style="{ display: 'inline-block', transform: 'rotate(' + a.rotate + ')' }">{{ a.icon }}</span>
            </span>

            <!-- Emblema que baja por un hilo al hacer scroll, como la araña de Halloween. -->
            <div v-if="themeEmblem" class="absolute right-6 top-0 hidden h-full sm:flex sm:flex-col sm:items-center">
                <span class="festivity-thread relative w-px bg-ivory/45"
                      :style="{ height: 'calc(6vh + var(--scroll, 0) * 48vh)' }">
                    <span
                        class="absolute left-1/2 top-full -translate-x-1/2 -rotate-6 text-[2rem] leading-none opacity-80 drop-shadow"
                    >
                        {{ themeEmblem }}
                    </span>
                </span>
            </div>
        </template>

    </div>
</template>
