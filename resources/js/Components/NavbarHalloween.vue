<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Decoración de Halloween para el navbar de ROM'A CLUB.
 *
 * Dos telarañas SVG tejidas por código (radios con jitter natural,
 * anillos falsos hacia el centro con densidad creciente cerca del
 * anclaje, segmentos rotos e hilos sueltos), dentro del navbar y
 * recortadas por su borde inferior. La araña animada y su hilo
 * descienden/suben con el scroll (rAF, listener passive limpiado al
 * desmontar) sin alterar la telaraña.

 * Colores: violeta grisáceo #A88BC8, resplandor sutil; ojos naranja
 * #F97A14. Respeta prefers-reduced-motion (ni balanceo ni hilo).
 */
const CORNER = 3;
const GRIS_VIOLETA = '#A88BC8';
const OJOS = '#F97A14';

/* PRNG determinista por semilla (jitter estable entre renders). */
function lcg(seed) {
    let s = seed % 2147483647;

    return () => (s = (s * 16807) % 2147483647) / 2147483647;
}

const rad = (deg) => (deg * Math.PI) / 180;

/**
 * Teje una telaraña: radios con desvío natural, anillos con arcos que
 * ceden hacia el centro, huecos irregulares e hilos sueltos.
 */
function weave({ seed, spokes, maxR = 200, skips = 0.16, loose = 0, spider = null }) {
    const rand = lcg(seed);
    const pt = (a, r) => [
        CORNER + r * Math.cos(rad(a)),
        CORNER + r * Math.sin(rad(a)),
    ];

    // Radios: repartidos 4°..94° con desvío ±3° (nunca pegados a bordes).
    const angles = [];
    for (let i = 0; i < spokes; i++) {
        const base = 3 + (i * 90) / (spokes - 1);

        angles.push(
            Math.max(1.5, Math.min(95, base + (rand() - 0.5) * 6)),
        );
    }

    // Radios (hilos) desde la esquina.
    const spokesLines = angles.map((a) => {
        const [x, y] = pt(a, maxR + (rand() - 0.4) * 8);
        return `M ${CORNER} ${CORNER} L ${x.toFixed(1)} ${y.toFixed(1)}`;
    });

    // Anillos: densidad creciente cerca del anclaje (espaciado geométrico)
    // y cada segmento cede hacia el centro 2–5% de su radio.
    const ringPaths = [];
    const ringCount = 7;

    for (let j = 1; j <= ringCount; j++) {
        const r = maxR * Math.pow(j / ringCount, 1.28) + rand() * 4;
        let d = '';

        for (let i = 1; i < angles.length; i++) {
            if (rand() < skips) {
                continue; // segmento roto (natural, no perfecto)
            }

            const [ax, ay] = pt(angles[i - 1], r);
            const [bx, by] = pt(angles[i], r);
            const am = (angles[i - 1] + angles[i]) / 2;
            const sag = r * (0.02 + rand() * 0.03);
            const [cx, cy] = pt(am, Math.max(4, r - sag));

            d += `${d ? ' ' : ''}M ${ax.toFixed(1)} ${ay.toFixed(1)} Q ${cx.toFixed(1)} ${cy.toFixed(1)} ${bx.toFixed(1)} ${by.toFixed(1)}`;
        }

        if (d) {
            ringPaths.push({ r, d });
        }
    }

    // Hilos sueltos: tiras finas que escapan de la telaraña con comba.
    const looseLines = [];
    for (let k = 0; k < loose; k++) {
        const a = 10 + rand() * 80;
        const len = Math.min(212, maxR * (1.02 + rand() * 0.16));
        const [x, y] = pt(a, len);
        const [mx, my] = pt(a, len * 0.6);

        looseLines.push(
            `M ${CORNER} ${CORNER} Q ${mx.toFixed(1)} ${(my + 9).toFixed(1)} ${x.toFixed(1)} ${y.toFixed(1)}`,
        );
    }

    // Araña estática colgando de un radio (solo telaraña derecha).
    let hangThread = null;
    let hangSpider = null;

    if (spider) {
        const a = spider.angle + (rand() - 0.5) * 4;

        const [tx, ty] = pt(a, spider.r); // anclaje del hilo en la telaraña
        const [px, py] = pt(a, spider.r + spider.drop); // cuerpo de la araña

        hangThread = { x1: tx, y1: ty, x2: px, y2: py };
        hangSpider = { body: [px, py] };
    }

    return { spokesLines, ringPaths, looseLines, hangThread, hangSpider };
}

// Izquierda: más densa (11 radios). Derecha: distinta (9) con araña.
const webLeft = computed(() => weave({ seed: 7, spokes: 11, loose: 2 }));
const webRight = computed(() =>
    weave({ seed: 23, spokes: 9, loose: 1, spider: { angle: 33, r: 118, drop: 20 } }),
);

/* --- Motor de scroll: deseo — la araña desciende con scroll --- */
const SCROLL_MAX = 680; // px de scroll para hilo completo
const REDUCED = '(prefers-reduced-motion: reduce)';

let frame = null;
let reducedMotion = false;
const root = ref(null);

function onScroll() {
    if (frame !== null || reducedMotion) {
        return;
    }

    frame = requestAnimationFrame(() => {
        frame = null;
        const p = Math.min(Math.max((window.scrollY - 24) / SCROLL_MAX, 0), 1);
        root.value?.style.setProperty('--sp', p.toFixed(3));
    });
}

onMounted(() => {
    reducedMotion = window.matchMedia(REDUCED).matches;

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
    <div ref="root" class="nh-root pointer-events-none absolute inset-0 z-0" aria-hidden="true">
        <!-- Las telarañas viven recortadas al interior del navbar. -->
        <div class="absolute inset-0 overflow-hidden">
            <!-- Telaraña izquierda (100–140 px hacia el interior). -->
            <svg viewBox="0 0 220 220" fill="none" stroke="currentColor"
                 class="nh-web absolute left-0 top-0 h-[120px] w-[120px] text-[#A88BC8]"
                 vector-effect="non-scaling-stroke">
                <!-- Hilos sueltos, más finos aún -->
                <g stroke-opacity="0.32" stroke-width="0.6">
                    <path v-for="(d, i) in webLeft.looseLines" :key="'ll-' + i" :d="d" vector-effect="non-scaling-stroke" />
                </g>
                <!-- Radios -->
                <g stroke-opacity="0.42" stroke-width="0.9">
                    <path v-for="(d, i) in webLeft.spokesLines" :key="'sl-' + i" :d="d" vector-effect="non-scaling-stroke" />
                </g>
                <!-- Anillos falsos concéntricos -->
                <g stroke-opacity="0.48" stroke-width="1.1">
                    <path v-for="(r, i) in webLeft.ringPaths" :key="'rl-' + i" :d="r.d" vector-effect="non-scaling-stroke" />
                </g>
            </svg>

            <!-- Telaraña derecha (composición distinta) con su araña posada. -->
            <svg viewBox="0 0 220 220" fill="none" stroke="currentColor"
                 class="nh-web absolute right-0 top-0 h-[135px] w-[135px] text-[#A88BC8]"
                 style="transform: scaleX(-1)"
                 vector-effect="non-scaling-stroke">
                <g stroke-opacity="0.32" stroke-width="0.6">
                    <path v-for="(d, i) in webRight.looseLines" :key="'rlr-' + i" :d="d" vector-effect="non-scaling-stroke" />
                </g>
                <g stroke-opacity="0.4" stroke-width="0.8">
                    <path v-for="(d, i) in webRight.spokesLines" :key="'sr-' + i" :d="d" vector-effect="non-scaling-stroke" />
                </g>
                <g stroke-opacity="0.46" stroke-width="1">
                    <path v-for="(r, i) in webRight.ringPaths" :key="'rr-' + i" :d="r.d" vector-effect="non-scaling-stroke" />
                </g>

                <!-- Araña pequeña colgando de uno de sus radios -->
                <g v-if="webRight.hangThread && webRight.hangSpider">
                    <line :x1="webRight.hangThread.x1" :y1="webRight.hangThread.y1"
                          :x2="webRight.hangThread.x2" :y2="webRight.hangThread.y2"
                          stroke-opacity="0.45" stroke-width="0.6" vector-effect="non-scaling-stroke" />
                    <g :transform="`translate(${webRight.hangSpider.body[0]}, ${webRight.hangSpider.body[1]})`">
                        <ellipse cx="0" cy="0" rx="5" ry="6.5" fill="#2B2137" />
                        <circle cx="0" cy="-6.8" r="3.4" fill="#2B2137" />
                        <circle cx="-1.2" cy="-7.2" r="0.6" :fill="OJOS" stroke="none" />
                        <circle cx="1.2" cy="-7.2" r="0.6" :fill="OJOS" stroke="none" />
                        <g fill="none" stroke="#2B2137" stroke-width="1.1" stroke-linecap="round">
                            <path d="M -4 -3 C -7 -5 -9 -8 -10 -12" />
                            <path d="M -4.5 -1 C -8 -2 -11 -4.5 -12 -7.5" />
                            <path d="M -4.5 2 C -8 3 -11 5 -12 8" />
                            <path d="M -4 5 C -7 7 -9 10 -10 13" />
                            <path d="M 4 -3 C 7 -5 9 -8 10 -12" />
                            <path d="M 4.5 -1 C 8 -2 11 -4.5 12 -7.5" />
                            <path d="M 4.5 2 C 8 3 11 5 12 8" />
                            <path d="M 4 5 C 7 7 9 10 10 13" />
                        </g>
                    </g>
                </g>
            </svg>
        </div>

        <!-- Hilo + araña animada: cuelgan desde la telaraña derecha. -->
        <div class="absolute top-full right-2 sm:right-3">
            <div class="nh-thread w-px bg-[#A88BC8]/80"></div>
            <div class="nh-riser absolute left-0 top-0">
                <span class="nh-sway block">
                    <svg viewBox="-20 -22 40 44" class="h-7 w-7 text-black sm:h-8 sm:w-8" fill="currentColor" stroke="currentColor" role="img" aria-label="Araña">
                        <ellipse cx="0" cy="3" rx="4.6" ry="7.4" />
                        <circle cx="0" cy="-6" r="3.8" />
                        <circle cx="-1.5" cy="-6.5" r="0.9" :fill="OJOS" stroke="none" />
                        <circle cx="1.5" cy="-6.5" r="0.9" :fill="OJOS" stroke="none" />
                        <g fill="none" stroke-width="1.5" stroke-linecap="round">
                            <path d="M -3 -3 C -8 -5 -11 -9 -12.5 -14.5" />
                            <path d="M -3.4 -1 C -9 -2 -13.5 -5 -16 -9.5" />
                            <path d="M -3.6 2 C -9.5 3 -14 6.5 -16.5 10.5" />
                            <path d="M -3.4 5 C -8 7.5 -10.5 11.5 -12 16.5" />
                            <path d="M 3 -3 C 8 -5 11 -9 12.5 -14.5" />
                            <path d="M 3.4 -1 C 9 -2 13.5 -5 16 -9.5" />
                            <path d="M 3.6 2 C 9.5 3 14 6.5 16.5 10.5" />
                            <path d="M 3.4 5 C 8 7.5 10.5 11.5 12 16.5" />
                        </g>
                    </svg>
                </span>
            </div>
        </div>
    </div>
</template>
