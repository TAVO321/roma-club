<script setup>
import { computed } from 'vue';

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
function weave({ seed, spokes, maxR = 200, skips = 0.16, loose = 0 }) {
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

    return { spokesLines, ringPaths, looseLines };
}

// Izquierda: más densa. Derecha: composición distinta y más ligera.
const webLeft = computed(() => weave({ seed: 7, spokes: 9, loose: 1 }));
const webRight = computed(() => weave({ seed: 23, spokes: 7, loose: 0 }));
</script>

<template>
    <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
        <!-- Las telarañas viven recortadas al interior del navbar. -->
        <div class="absolute inset-0 overflow-hidden">
            <!-- Telaraña izquierda (100–140 px hacia el interior). -->
            <svg viewBox="0 0 220 220" fill="none" stroke="currentColor"
                 class="nh-web absolute left-0 top-0 h-[80px] w-[80px] text-[#A88BC8] opacity-70 sm:h-[120px] sm:w-[120px]"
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
                 class="nh-web absolute right-0 top-0 h-[90px] w-[90px] text-[#A88BC8] opacity-70 sm:h-[135px] sm:w-[135px]"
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
            </svg>
        </div>
    </div>
</template>
