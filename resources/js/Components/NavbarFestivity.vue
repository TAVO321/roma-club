<script setup>
import NavbarHalloween from './NavbarHalloween.vue';

/**
 * Decoración de esquina del navbar para cada festividad.
 *
 * Igual que las telarañas de Halloween, cada tema pinta un adorno
 * propio en las esquinas vacías del navbar: ocupa cero espacio de
 * layout, queda recortado por el borde y nunca intercepta clics.
 * Halloween conserva su componente original con las telarañas tejidas.
 */
defineProps({
    theme: {
        type: String,
        default: 'none',
    },
});
</script>

<template>
    <NavbarHalloween v-if="theme === 'halloween'" />

    <div v-else-if="theme && theme !== 'none'" class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
        <div class="absolute inset-0 overflow-hidden">
            <!-- Navidad: ramas de pino con luces y adornos. -->
            <template v-if="theme === 'navidad'">
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute left-0 top-0 h-[74px] w-[74px] sm:h-[100px] sm:w-[100px]">
                    <g stroke="#0e7a52" stroke-linecap="round">
                        <path d="M0 2 C30 8 58 26 76 52" stroke-width="4" />
                        <path d="M0 22 C26 28 48 44 64 66" stroke-width="3" />
                        <path d="M18 0 C28 20 42 38 62 50" stroke-width="3" />
                    </g>
                    <g stroke="#16a36b" stroke-width="1.8" stroke-linecap="round" opacity="0.9">
                        <path d="M12 6 l-8 7 M22 9 l-8 8 M32 14 l-8 8 M42 20 l-7 8 M52 28 l-7 8 M62 37 l-6 8" />
                        <path d="M6 30 l-6 8 M16 34 l-6 8 M26 40 l-6 8 M36 47 l-5 8 M46 55 l-5 8" />
                    </g>
                    <circle cx="34" cy="18" r="4" fill="#e02c2c" />
                    <circle cx="52" cy="34" r="3.5" fill="#ffd23f" />
                    <circle cx="24" cy="46" r="3.5" fill="#fff4d6" />
                    <path d="M66 20 l3 7 7 1 -5 5 1 7 -6 -4 -6 4 1 -7 -5 -5 7 -1 z" fill="#ffd23f" />
                </svg>
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute right-0 top-0 h-[82px] w-[82px] sm:h-[108px] sm:w-[108px]"
                     style="transform: scaleX(-1)">
                    <g stroke="#0e7a52" stroke-linecap="round">
                        <path d="M0 2 C28 10 52 30 68 56" stroke-width="3.5" />
                        <path d="M0 24 C24 30 44 48 58 68" stroke-width="3" />
                    </g>
                    <g stroke="#16a36b" stroke-width="1.8" stroke-linecap="round" opacity="0.9">
                        <path d="M10 8 l-8 7 M20 11 l-8 8 M30 17 l-7 8 M40 24 l-7 8 M50 33 l-6 8" />
                        <path d="M6 34 l-6 8 M16 39 l-6 8 M26 46 l-6 8" />
                    </g>
                    <circle cx="30" cy="22" r="3.5" fill="#ffd23f" />
                    <circle cx="48" cy="40" r="4" fill="#e02c2c" />
                    <circle cx="20" cy="52" r="3" fill="#fff4d6" />
                </svg>
            </template>

            <!-- Black Friday: cintas de peligro, etiqueta y rayo. -->
            <template v-else-if="theme === 'blackfriday'">
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute left-0 top-0 h-[74px] w-[74px] sm:h-[100px] sm:w-[100px]">
                    <defs>
                        <pattern id="bf-stripes-l" width="16" height="16" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                            <rect width="16" height="16" fill="#111" />
                            <rect width="8" height="16" fill="#ffd23f" />
                        </pattern>
                    </defs>
                    <path d="M0 0 H132 L0 132 Z" fill="url(#bf-stripes-l)" />
                    <g transform="rotate(-16 58 62)">
                        <path d="M30 46 h40 l14 14 -14 14 h-40 z" fill="#ffd23f" stroke="#111" stroke-width="3" />
                        <circle cx="39" cy="60" r="4" fill="#111" />
                    </g>
                    <path d="M104 20 l-18 30 h14 l-12 28 30 -36 h-14 z" fill="#fff" stroke="#111" stroke-width="2" />
                </svg>
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute right-0 top-0 h-[82px] w-[82px] sm:h-[108px] sm:w-[108px]"
                     style="transform: scaleX(-1)">
                    <defs>
                        <pattern id="bf-stripes-r" width="16" height="16" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                            <rect width="16" height="16" fill="#111" />
                            <rect width="8" height="16" fill="#ffd23f" />
                        </pattern>
                    </defs>
                    <path d="M0 0 H126 L0 126 Z" fill="url(#bf-stripes-r)" />
                    <g transform="rotate(-16 58 62)">
                        <path d="M36 48 h38 l12 13 -12 13 h-38 z" fill="#ffd23f" stroke="#111" stroke-width="3" />
                        <circle cx="45" cy="61" r="3.5" fill="#111" />
                    </g>
                </svg>
            </template>

            <!-- Año Nuevo: fuegos artificiales y destellos. -->
            <template v-else-if="theme === 'anio-nuevo'">
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute left-0 top-0 h-[74px] w-[74px] sm:h-[100px] sm:w-[100px]">
                    <g stroke-linecap="round">
                        <g stroke="#f4c95d" stroke-width="2.4">
                            <path d="M14 14 L70 8" /><path d="M14 14 L64 30" /><path d="M14 14 L48 52" /><path d="M14 14 L26 66" />
                        </g>
                        <g stroke="#a855f7" stroke-width="1.8">
                            <path d="M14 14 L82 24" /><path d="M14 14 L74 46" /><path d="M14 14 L56 68" /><path d="M14 14 L38 78" />
                        </g>
                        <g stroke="#fff" stroke-width="1.2" opacity="0.9">
                            <path d="M14 14 L92 12" /><path d="M14 14 L88 40" /><path d="M14 14 L70 62" /><path d="M14 14 L44 88" />
                        </g>
                    </g>
                    <circle cx="14" cy="14" r="5" fill="#fff" />
                    <circle cx="70" cy="8" r="2.5" fill="#f4c95d" /><circle cx="82" cy="24" r="2" fill="#a855f7" />
                    <circle cx="48" cy="52" r="2.2" fill="#f4c95d" /><circle cx="26" cy="66" r="2" fill="#fff" />
                    <path d="M64 58 l2 5 5 1 -4 4 1 5 -4 -3 -5 3 1 -5 -4 -4 5 -1 z" fill="#f4c95d" />
                </svg>
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute right-0 top-0 h-[82px] w-[82px] sm:h-[108px] sm:w-[108px]"
                     style="transform: scaleX(-1)">
                    <g stroke-linecap="round">
                        <g stroke="#f4c95d" stroke-width="2.4">
                            <path d="M14 14 L72 10" /><path d="M14 14 L62 34" /><path d="M14 14 L46 56" />
                        </g>
                        <g stroke="#a855f7" stroke-width="1.8">
                            <path d="M14 14 L86 22" /><path d="M14 14 L76 44" /><path d="M14 14 L58 64" />
                        </g>
                    </g>
                    <circle cx="14" cy="14" r="5" fill="#fff" />
                    <circle cx="72" cy="10" r="2.5" fill="#f4c95d" /><circle cx="86" cy="22" r="2" fill="#a855f7" />
                    <circle cx="46" cy="56" r="2" fill="#fff" />
                </svg>
            </template>

            <!-- San Valentín: corazones y enredadera. -->
            <template v-else-if="theme === 'san-valentin'">
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute left-0 top-0 h-[74px] w-[74px] sm:h-[100px] sm:w-[100px]">
                    <path d="M0 72 C28 54 56 52 84 30" stroke="#d46a83" stroke-width="2" />
                    <path d="M30 60 q-10 -8 -18 -2 q8 10 18 2" fill="#7a9b6a" />
                    <g fill="#f2a7b8" stroke="#e05a7a" stroke-width="1.5">
                        <path transform="translate(18 24) scale(2.2)" d="M12 21 C4 14 0 9 0 5 C0 1 4 -1 7 1 C9 2 11 4 12 6 C13 4 15 2 17 1 C20 -1 24 1 24 5 C24 9 20 14 12 21 Z" />
                        <path transform="translate(52 12) scale(1.4)" d="M12 21 C4 14 0 9 0 5 C0 1 4 -1 7 1 C9 2 11 4 12 6 C13 4 15 2 17 1 C20 -1 24 1 24 5 C24 9 20 14 12 21 Z" fill="#e05a7a" />
                        <path transform="translate(44 52) scale(1.1)" d="M12 21 C4 14 0 9 0 5 C0 1 4 -1 7 1 C9 2 11 4 12 6 C13 4 15 2 17 1 C20 -1 24 1 24 5 C24 9 20 14 12 21 Z" fill="#ffd1dc" />
                    </g>
                </svg>
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute right-0 top-0 h-[82px] w-[82px] sm:h-[108px] sm:w-[108px]"
                     style="transform: scaleX(-1)">
                    <path d="M0 68 C26 50 54 50 82 28" stroke="#d46a83" stroke-width="2" />
                    <path d="M34 56 q-10 -8 -18 -2 q8 10 18 2" fill="#7a9b6a" />
                    <g fill="#f2a7b8" stroke="#e05a7a" stroke-width="1.5">
                        <path transform="translate(20 26) scale(2)" d="M12 21 C4 14 0 9 0 5 C0 1 4 -1 7 1 C9 2 11 4 12 6 C13 4 15 2 17 1 C20 -1 24 1 24 5 C24 9 20 14 12 21 Z" />
                        <path transform="translate(58 14) scale(1.2)" d="M12 21 C4 14 0 9 0 5 C0 1 4 -1 7 1 C9 2 11 4 12 6 C13 4 15 2 17 1 C20 -1 24 1 24 5 C24 9 20 14 12 21 Z" fill="#e05a7a" />
                    </g>
                </svg>
            </template>

            <!-- Día de la Madre: flores y hojas. -->
            <template v-else-if="theme === 'dia-madre'">
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute left-0 top-0 h-[74px] w-[74px] sm:h-[100px] sm:w-[100px]">
                    <path d="M40 56 C38 82 26 98 8 118" stroke="#4f8a5b" stroke-width="3" />
                    <path d="M28 88 q-18 -8 -26 4 q16 12 26 -4" fill="#6aa06a" />
                    <path d="M36 72 q16 -6 22 8 q-16 8 -22 -8" fill="#6aa06a" />
                    <g transform="translate(40 38)" fill="#f7b6c8">
                        <ellipse rx="10" ry="21" transform="rotate(0)" />
                        <ellipse rx="10" ry="21" transform="rotate(60)" />
                        <ellipse rx="10" ry="21" transform="rotate(120)" />
                        <ellipse rx="10" ry="21" transform="rotate(180)" />
                        <ellipse rx="10" ry="21" transform="rotate(240)" />
                        <ellipse rx="10" ry="21" transform="rotate(300)" />
                    </g>
                    <circle cx="40" cy="38" r="9" fill="#ffd166" />
                    <g transform="translate(92 22) scale(0.6)" fill="#f2a7b8">
                        <ellipse rx="10" ry="21" transform="rotate(0)" />
                        <ellipse rx="10" ry="21" transform="rotate(72)" />
                        <ellipse rx="10" ry="21" transform="rotate(144)" />
                        <ellipse rx="10" ry="21" transform="rotate(216)" />
                        <ellipse rx="10" ry="21" transform="rotate(288)" />
                    </g>
                    <circle cx="92" cy="22" r="5.5" fill="#ffe08a" />
                </svg>
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute right-0 top-0 h-[82px] w-[82px] sm:h-[108px] sm:w-[108px]"
                     style="transform: scaleX(-1)">
                    <path d="M36 58 C34 82 24 98 6 116" stroke="#4f8a5b" stroke-width="3" />
                    <path d="M26 88 q-18 -8 -26 4 q16 12 26 -4" fill="#6aa06a" />
                    <g transform="translate(38 36)" fill="#f7b6c8">
                        <ellipse rx="10" ry="21" transform="rotate(0)" />
                        <ellipse rx="10" ry="21" transform="rotate(60)" />
                        <ellipse rx="10" ry="21" transform="rotate(120)" />
                        <ellipse rx="10" ry="21" transform="rotate(180)" />
                        <ellipse rx="10" ry="21" transform="rotate(240)" />
                        <ellipse rx="10" ry="21" transform="rotate(300)" />
                    </g>
                    <circle cx="38" cy="36" r="8" fill="#ffd166" />
                </svg>
            </template>

            <!-- Día del Padre: corbata, estrellas y pinstripes. -->
            <template v-else-if="theme === 'dia-padre'">
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute left-0 top-0 h-[74px] w-[74px] sm:h-[100px] sm:w-[100px]">
                    <g stroke="#d3ad68" stroke-width="1.5" opacity="0.55">
                        <path d="M0 36 H70 M0 48 H58 M0 60 H46" />
                    </g>
                    <g transform="translate(24 14) rotate(12)">
                        <path d="M16 0 h24 l7 13 -19 50 -19 -50 z" fill="#17384c" stroke="#d3ad68" stroke-width="2" />
                        <path d="M21 12 h14 l-7 11 z" fill="#d3ad68" />
                    </g>
                    <path d="M86 24 l4 9 10 1 -7 7 2 10 -9 -5 -9 5 2 -10 -7 -7 10 -1 z" fill="#d3ad68" />
                </svg>
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute right-0 top-0 h-[82px] w-[82px] sm:h-[108px] sm:w-[108px]"
                     style="transform: scaleX(-1)">
                    <g stroke="#d3ad68" stroke-width="1.5" opacity="0.55">
                        <path d="M0 36 H70 M0 48 H58 M0 60 H46" />
                    </g>
                    <g transform="translate(28 14) rotate(-12)">
                        <path d="M16 0 h24 l7 13 -19 50 -19 -50 z" fill="#17384c" stroke="#d3ad68" stroke-width="2" />
                        <path d="M21 12 h14 l-7 11 z" fill="#d3ad68" />
                    </g>
                    <path d="M92 30 l4 9 10 1 -7 7 2 10 -9 -5 -9 5 2 -10 -7 -7 10 -1 z" fill="#d3ad68" />
                </svg>
            </template>

            <!-- Día del Niño: globos y confeti. -->
            <template v-else-if="theme === 'dia-nino'">
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute left-0 top-0 h-[74px] w-[74px] sm:h-[100px] sm:w-[100px]">
                    <ellipse cx="30" cy="34" rx="16" ry="20" fill="#ff8a5b" />
                    <path d="M30 54 q6 16 0 32" stroke="#fff" stroke-width="1.5" />
                    <ellipse cx="62" cy="26" rx="13" ry="17" fill="#5bc0eb" />
                    <path d="M62 43 q6 14 0 28" stroke="#fff" stroke-width="1.5" />
                    <ellipse cx="78" cy="52" rx="11" ry="15" fill="#ffd23f" />
                    <path d="M78 67 q6 14 0 28" stroke="#fff" stroke-width="1.5" />
                    <g fill="#f2a7b8">
                        <circle cx="20" cy="90" r="3" />
                        <rect x="50" y="80" width="5" height="5" transform="rotate(20 52 82)" />
                        <circle cx="94" cy="96" r="2.5" />
                    </g>
                </svg>
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute right-0 top-0 h-[82px] w-[82px] sm:h-[108px] sm:w-[108px]"
                     style="transform: scaleX(-1)">
                    <ellipse cx="32" cy="36" rx="15" ry="19" fill="#5bc0eb" />
                    <path d="M32 55 q6 16 0 32" stroke="#fff" stroke-width="1.5" />
                    <ellipse cx="64" cy="28" rx="12" ry="16" fill="#ff8a5b" />
                    <path d="M64 44 q6 14 0 28" stroke="#fff" stroke-width="1.5" />
                    <g fill="#ffd23f">
                        <circle cx="20" cy="84" r="3" />
                        <rect x="48" y="82" width="5" height="5" transform="rotate(-18 50 84)" />
                    </g>
                </svg>
            </template>

            <!-- Vuelta al colegio: lápiz, cuaderno y renglones. -->
            <template v-else-if="theme === 'vuelta-colegio'">
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute left-0 top-0 h-[74px] w-[74px] sm:h-[100px] sm:w-[100px]">
                    <g stroke="#9bb7d4" stroke-width="1.5" opacity="0.75">
                        <path d="M0 34 H28 M0 44 H24 M0 54 H32" />
                    </g>
                    <g transform="translate(8 58)">
                        <rect x="0" y="0" width="82" height="14" rx="3" fill="#e88ca0" stroke="#b96a7d" stroke-width="1.5" />
                        <rect x="6" y="16" width="76" height="14" rx="3" fill="#f4c95d" stroke="#c99a2e" stroke-width="1.5" />
                        <rect x="2" y="32" width="80" height="14" rx="3" fill="#5b7cfa" stroke="#28418f" stroke-width="1.5" />
                        <path d="M12 65 H58 M18 49 H70 M14 33 H74" stroke="#fff" stroke-width="1.5" opacity="0.55" />
                    </g>
                </svg>
                <svg viewBox="0 0 180 180" fill="none"
                     class="nh-deco absolute right-0 top-0 h-[82px] w-[82px] sm:h-[108px] sm:w-[108px]"
                     style="transform: scaleX(-1)">
                    <g transform="translate(30 38) rotate(-8)" fill="none" stroke-width="3">
                        <rect width="78" height="16" rx="3" stroke="#5b7cfa" />
                        <rect x="6" y="20" width="72" height="16" rx="3" stroke="#f4c95d" />
                        <rect x="2" y="40" width="76" height="16" rx="3" stroke="#e88ca0" />
                    </g>
                    <g transform="translate(108 12) rotate(-32)" fill="none">
                        <rect width="14" height="58" rx="2" stroke="#f4c95d" stroke-width="3" />
                        <path d="M0 58 L7 74 L14 58 Z" stroke="#c99a2e" stroke-width="3" />
                    </g>
                </svg>
            </template>
        </div>
    </div>
</template>
