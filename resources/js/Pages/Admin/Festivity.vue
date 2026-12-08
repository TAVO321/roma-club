<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({
    mode: { type: String, default: 'auto' },
    active_theme: { type: String, default: 'none' },
    themes: { type: Object, default: () => ({}) },
    schedule: { type: Object, default: () => ({}) },
    year: { type: Number, default: null },
    image_slots: { type: Object, default: () => ({}) },
    images: { type: Object, default: () => ({}) },
});

const page = usePage();
const search = ref('');

const activeTheme = computed(() => props.themes?.[props.active_theme] ?? null);

const themeEntries = computed(() =>
    Object.entries(props.themes ?? {}).sort(([aKey, a], [bKey, b]) => {
        const activeDifference = Number(aKey !== props.active_theme) - Number(bKey !== props.active_theme);

        if (activeDifference !== 0) return activeDifference;

        return String(a.name ?? aKey).localeCompare(String(b.name ?? bKey), 'es');
    }),
);

const filteredThemes = computed(() => {
    const query = search.value.trim().toLocaleLowerCase('es');

    if (!query) return themeEntries.value;

    return themeEntries.value.filter(([key, theme]) =>
        [key, theme.name, theme.message].some((value) => String(value ?? '').toLocaleLowerCase('es').includes(query)),
    );
});

const initialImageTheme = computed(() => {
    if (props.active_theme !== 'none' && props.themes?.[props.active_theme]) {
        return props.active_theme;
    }

    return themeEntries.value[0]?.[0] ?? '';
});

const imageTheme = ref(initialImageTheme.value);
const selectedTheme = computed(() => props.themes?.[imageTheme.value] ?? null);

watch(themeEntries, (entries) => {
    if (entries.length > 0 && !entries.some(([key]) => key === imageTheme.value)) {
        imageTheme.value = entries[0][0];
    }
});

function editActiveImages() {
    if (!activeTheme.value) return;

    imageTheme.value = props.active_theme;
    nextTick(() => {
        document.getElementById('festivity-images')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
}

function removeFestivity(theme, key) {
    const name = theme.name ?? key;

    if (!window.confirm(`¿Eliminar “${name}”? Se quitarán sus fechas, imágenes propias y el acceso desde el panel.`)) return;

    router.delete(route('admin.festivity.destroy', { theme: key }), { preserveScroll: true });
}

const modeForm = useForm({ mode: props.mode || 'auto' });

function saveMode() {
    modeForm.patch(route('admin.festivity.update'), { preserveScroll: true });
}

const yearForm = useForm({ year: props.year ?? new Date().getFullYear() });

function saveYear() {
    yearForm.patch(route('admin.festivity.year'), { preserveScroll: true });
}

const scheduleForm = useForm({
    schedule: Object.fromEntries(
        Object.keys(props.themes).map((key) => [
            key,
            {
                start: props.schedule?.[key]?.start ?? '',
                end: props.schedule?.[key]?.end ?? '',
            },
        ]),
    ),
});

function saveSchedule() {
    scheduleForm.patch(route('admin.festivity.schedule'), { preserveScroll: true });
}

const imageForms = reactive(
    Object.fromEntries(
        Object.keys(props.themes).flatMap((theme) =>
            Object.keys(props.image_slots).map((slot) => [
                `${theme}:${slot}`,
                useForm({ image: null }),
            ]),
        ),
    ),
);

function formKey(theme, slot) {
    return `${theme}:${slot}`;
}

function chooseImage(theme, slot, event) {
    imageForms[formKey(theme, slot)].image = event.target.files?.[0] ?? null;
}

function uploadImage(theme, slot, event) {
    const form = imageForms[formKey(theme, slot)];

    if (!form.image) return;

    form.post(route('admin.festivity.images.store', { theme, slot }), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            const input = event.target.closest('article')?.querySelector('input[type="file"]');

            if (input) input.value = '';
        },
    });
}

function removeImage(theme, slot) {
    imageForms[formKey(theme, slot)].delete(route('admin.festivity.images.destroy', { theme, slot }), {
        preserveScroll: true,
    });
}

function scheduleError(theme, field) {
    return scheduleForm.errors[`schedule.${theme}.${field}`] ?? scheduleForm.errors[`schedule.${theme}`];
}

function imageError(theme, slot) {
    return imageForms[formKey(theme, slot)]?.errors?.image ?? null;
}

const SLOT_META = {
    'carrusel-bg': {
        name: 'Banner de fondo del carrusel',
        kicker: 'Fondo del carrusel',
        help: 'Se ve detrás del carrusel de categorías en PC, tablet y celular. El centro va despejado porque ahí se lee el contenido.',
        ratio: '21:9',
        specs: ['2560 × 1100 px', 'JPG, PNG o WebP · hasta 4 MB', 'Decoración solo en los costados · centro vacío'],
        preview: 'aspect-[21/9] bg-ink',
        checker: false,
    },
    'card-overlay': {
        name: 'Decoración de tarjetas de producto',
        kicker: 'Tarjetas de producto',
        help: 'PNG o WebP con transparencia. Solo las esquinas inferior izquierda y superior derecha; el centro y los bordes quedan libres.',
        ratio: '1:1',
        specs: ['1200 × 1200 px', 'PNG o WebP transparente · hasta 4 MB', 'Solo esquinas · sin fondo ni marco completo'],
        preview: 'aspect-square w-full max-w-64 mx-auto',
        checker: true,
    },
};

function slotMeta(slot) {
    return SLOT_META[slot] ?? {
        name: slot,
        kicker: 'Imagen',
        help: props.image_slots?.[slot] ?? '',
        ratio: '',
        specs: [],
        preview: 'aspect-video',
        checker: false,
    };
}

const checkerStyle = {
    backgroundColor: '#fafaf9',
    backgroundImage:
        'linear-gradient(45deg, #e7e5e4 25%, transparent 25%), linear-gradient(-45deg, #e7e5e4 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e7e5e4 75%), linear-gradient(-45deg, transparent 75%, #e7e5e4 75%)',
    backgroundSize: '16px 16px',
    backgroundPosition: '0 0, 0 8px, 8px -8px, -8px 0',
};
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-6xl px-4 py-8">
            <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>

            <div class="mt-1 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-3xl font-black">Festividades</h1>
                    <p class="mt-2 max-w-3xl text-sm text-stone-500">
                        Elegí el modo, subí las dos imágenes de cada festividad y programá sus fechas.
                        Todo es opcional: si no hay una imagen propia, se conserva la incluida o el diseño actual.
                    </p>
                </div>
                <span v-if="activeTheme" class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                    Activa: {{ activeTheme.name }}
                </span>
            </div>

            <p v-if="page.props.flash?.success" class="mt-4 rounded-xl border border-emerald-300 bg-emerald-50 p-3 text-sm text-emerald-800">
                {{ page.props.flash.success }}
            </p>
            <p v-if="page.props.flash?.error" class="mt-4 rounded-xl border border-red-300 bg-red-50 p-3 text-sm text-red-800">
                {{ page.props.flash.error }}
            </p>

            <section class="mt-8 rounded-2xl border border-stone-200 bg-ivory p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold">Estilo activo</h2>
                        <p class="mt-1 text-xs text-stone-500">
                            Tema actualmente renderizado: <strong>{{ activeTheme?.name ?? 'Sin festividad' }}</strong>
                        </p>
                    </div>
                    <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-stone-600">{{ modeForm.mode }}</span>
                </div>

                <form class="mt-5 flex flex-wrap items-end gap-3" @submit.prevent="saveMode">
                    <label class="min-w-64 flex-1">
                        <span class="mb-1 block text-sm font-bold text-stone-700">Modo de festividad</span>
                        <select v-model="modeForm.mode" class="w-full rounded-xl border-stone-300 bg-ivory">
                            <option value="auto">Automático por fechas importantes</option>
                            <option value="none">Sin festividad / restaurar estilo original</option>
                            <option v-for="[key, theme] in themeEntries" :key="key" :value="key">
                                {{ theme.name ?? key }} siempre
                            </option>
                        </select>
                        <p v-if="modeForm.errors.mode" class="mt-1 text-sm text-red-600">{{ modeForm.errors.mode }}</p>
                    </label>
                    <button type="submit" :disabled="modeForm.processing" class="rounded-full bg-verde px-6 py-2.5 font-semibold text-ivory hover:bg-verde-dark disabled:opacity-50">
                        Guardar modo
                    </button>
                </form>

                <button
                    v-if="activeTheme"
                    type="button"
                    class="mt-4 rounded-full border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-600 hover:border-ink hover:text-ink"
                    @click="editActiveImages"
                >
                    Editar imágenes de {{ activeTheme.name }}
                </button>
            </section>

            <section id="festivity-images" class="mt-8 scroll-mt-4 rounded-2xl border border-stone-200 bg-ivory p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold">Imágenes de la festividad</h2>
                        <p class="mt-1 max-w-3xl text-sm text-stone-500">
                            Solo dos piezas por festividad. Una imagen propia reemplaza a la incluida; si la borrás, vuelve la anterior.
                        </p>
                    </div>
                    <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-stone-600">2 imágenes</span>
                </div>

                <div class="mt-5 grid items-start gap-3 sm:grid-cols-2">
                    <div v-for="slot in Object.keys(image_slots)" :key="`guide-${slot}`" class="rounded-xl border border-stone-200 bg-stone-50 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-stone-500">{{ slotMeta(slot).kicker }}</p>
                            <span v-if="slotMeta(slot).ratio" class="rounded-full bg-ivory px-2 py-0.5 text-[10px] font-bold text-stone-500">
                                {{ slotMeta(slot).ratio }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm font-bold">{{ slotMeta(slot).name }}</p>
                        <p class="mt-1 text-xs text-stone-500">{{ slotMeta(slot).help }}</p>
                        <ul class="mt-2 space-y-0.5 text-[11px] text-stone-500">
                            <li v-for="item in slotMeta(slot).specs" :key="item">• {{ item }}</li>
                        </ul>
                    </div>
                </div>

                <label class="mt-5 block sm:max-w-md">
                    <span class="mb-1 block text-sm font-bold">Festividad a editar</span>
                    <select v-model="imageTheme" class="w-full rounded-xl border-stone-300 bg-ivory">
                        <option v-for="[key, theme] in themeEntries" :key="key" :value="key">
                            {{ theme.name ?? key }}
                        </option>
                    </select>
                </label>

                <div v-if="selectedTheme" class="mt-5 rounded-2xl border border-stone-200 p-4" :class="{ 'border-emerald-300 bg-emerald-50/40': imageTheme === active_theme }">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-lg font-bold">{{ selectedTheme.name }}</h3>
                        <span v-if="imageTheme === active_theme" class="text-xs font-semibold text-emerald-700">· activa ahora</span>
                    </div>
                    <p v-if="selectedTheme.message" class="mt-1 text-sm text-stone-500">{{ selectedTheme.message }}</p>

                    <form
                        v-if="imageTheme === 'anio-nuevo'"
                        class="mt-4 flex flex-wrap items-end gap-3 rounded-xl border border-amber-200 bg-amber-50/70 p-4"
                        @submit.prevent="saveYear"
                    >
                        <label class="min-w-40 flex-1 sm:max-w-56">
                            <span class="mb-1 block text-sm font-bold text-stone-700">Año que se muestra</span>
                            <input
                                v-model.number="yearForm.year"
                                type="number"
                                min="2000"
                                max="2100"
                                inputmode="numeric"
                                class="w-full rounded-xl border-stone-300 bg-ivory"
                            />
                            <p class="mt-1 text-xs text-stone-500">
                                Aparece en el badge “Año Nuevo” del carrusel. Si no lo cambiás, en octubre–diciembre se usa el año siguiente.
                            </p>
                            <p v-if="yearForm.errors.year" class="mt-1 text-sm text-red-600">{{ yearForm.errors.year }}</p>
                        </label>
                        <button
                            type="submit"
                            :disabled="yearForm.processing"
                            class="rounded-full bg-amber-500 px-5 py-2.5 text-sm font-semibold text-stone-900 hover:bg-amber-400 disabled:opacity-50"
                        >
                            Guardar año
                        </button>
                    </form>

                    <div class="mt-4 grid items-start gap-4 md:grid-cols-2">
                        <article v-for="slot in Object.keys(image_slots)" :key="slot" class="flex flex-col rounded-xl border border-stone-200 bg-ivory p-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-bold">{{ slotMeta(slot).name }}</p>
                                    <p class="mt-1 text-xs text-stone-500">{{ slotMeta(slot).help }}</p>
                                </div>
                                <span v-if="slotMeta(slot).ratio" class="shrink-0 rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-bold text-stone-500">
                                    {{ slotMeta(slot).ratio }}
                                </span>
                            </div>

                            <div
                                class="mt-3 flex items-center justify-center overflow-hidden rounded-lg border border-stone-200"
                                :class="slotMeta(slot).preview"
                                :style="slotMeta(slot).checker ? checkerStyle : null"
                            >
                                <img
                                    v-if="images?.[imageTheme]?.[slot]?.url"
                                    :src="images[imageTheme][slot].url"
                                    alt="Vista previa de la imagen"
                                    class="h-full w-full object-contain"
                                />
                                <span v-else class="rounded-full bg-white/80 px-3 py-1 text-center text-xs text-stone-500">
                                    {{ slot === 'carrusel-bg' ? 'Todavía no hay fondo subido' : 'Todavía no hay decoración subida' }}
                                </span>
                            </div>

                            <p class="mt-2 text-xs" :class="images?.[imageTheme]?.[slot]?.custom ? 'text-emerald-700' : 'text-stone-500'">
                                {{ images?.[imageTheme]?.[slot]?.custom ? 'Imagen propia' : images?.[imageTheme]?.[slot]?.has_image ? 'Imagen incluida' : 'Sin imagen: usa el diseño actual' }}
                            </p>

                            <div class="mt-3 space-y-2">
                                <label class="block cursor-pointer rounded-xl border border-dashed border-stone-300 bg-stone-50 px-3 py-2 text-center text-xs font-semibold text-stone-600 transition hover:border-verde hover:text-verde">
                                    <span class="line-clamp-1">{{ imageForms[formKey(imageTheme, slot)].image?.name ?? 'Elegir imagen' }}</span>
                                    <input
                                        type="file"
                                        :accept="slot === 'card-overlay' ? 'image/png,image/webp' : 'image/jpeg,image/png,image/webp'"
                                        class="sr-only"
                                        @change="chooseImage(imageTheme, slot, $event)"
                                    />
                                </label>
                                <p v-if="imageError(imageTheme, slot)" class="text-sm text-red-600">{{ imageError(imageTheme, slot) }}</p>
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="rounded-full bg-verde px-4 py-2 text-xs font-semibold text-ivory hover:bg-verde-dark disabled:opacity-50"
                                        :disabled="!imageForms[formKey(imageTheme, slot)].image || imageForms[formKey(imageTheme, slot)].processing"
                                        @click="uploadImage(imageTheme, slot, $event)"
                                    >
                                        {{ imageForms[formKey(imageTheme, slot)].processing ? 'Subiendo…' : 'Subir / reemplazar' }}
                                    </button>
                                    <a
                                        v-if="images?.[imageTheme]?.[slot]?.has_image"
                                        :href="images[imageTheme][slot].download_url"
                                        download
                                        class="rounded-full border border-stone-300 px-4 py-2 text-xs font-semibold hover:border-ink"
                                    >
                                        Descargar
                                    </a>
                                    <button
                                        v-if="images?.[imageTheme]?.[slot]?.custom"
                                        type="button"
                                        class="rounded-full border border-red-300 px-4 py-2 text-xs font-semibold text-red-700 hover:bg-red-50"
                                        @click="removeImage(imageTheme, slot)"
                                    >
                                        Quitar propia
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="mt-8 rounded-2xl border border-stone-200 bg-ivory p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold">Calendario</h2>
                        <p class="mt-1 max-w-3xl text-sm text-stone-500">
                            Fechas <code>MM-DD</code> inclusivas. Dejá ambas vacías para que la festividad no se active sola.
                            Una fecha de inicio posterior a la de fin cruza el cambio de año.
                        </p>
                    </div>
                    <label class="min-w-56">
                        <span class="sr-only">Buscar festividad en el calendario</span>
                        <input v-model="search" type="search" placeholder="Buscar en el calendario…" class="w-full rounded-xl border-stone-300 bg-ivory text-sm" />
                    </label>
                </div>

                <p class="mt-2 text-xs text-stone-500">{{ filteredThemes.length }} de {{ themeEntries.length }} festividades · la activa aparece primero</p>

                <form class="mt-5 space-y-4" @submit.prevent="saveSchedule">
                    <div v-for="[key, theme] in filteredThemes" :id="`festivity-schedule-${key}`" :key="key" class="rounded-xl border border-stone-200 p-4" :class="{ 'border-emerald-400 bg-emerald-50': key === active_theme }">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold">{{ theme.name }} <span v-if="key === active_theme" class="ml-1 text-xs text-emerald-700">· activa ahora</span></p>
                            <button type="button" class="rounded-full border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50" @click="removeFestivity(theme, key)">
                                Eliminar festividad
                            </button>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label>
                                <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-stone-500">Inicio</span>
                                <input v-model="scheduleForm.schedule[key].start" type="text" placeholder="12-10" pattern="\d{2}-\d{2}" class="w-full rounded-xl border-stone-300 bg-ivory" />
                            </label>
                            <label>
                                <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-stone-500">Fin</span>
                                <input v-model="scheduleForm.schedule[key].end" type="text" placeholder="12-26" pattern="\d{2}-\d{2}" class="w-full rounded-xl border-stone-300 bg-ivory" />
                            </label>
                        </div>
                        <p v-if="scheduleError(key, 'start') || scheduleError(key, 'end') || scheduleError(key, '')" class="mt-2 text-sm text-red-600">
                            {{ scheduleError(key, 'start') || scheduleError(key, 'end') || scheduleError(key, '') }}
                        </p>
                    </div>
                    <p v-if="filteredThemes.length === 0" class="rounded-xl border border-stone-200 p-5 text-center text-sm text-stone-500">No hay festividades que coincidan.</p>
                    <button type="submit" :disabled="scheduleForm.processing" class="rounded-full bg-verde px-6 py-2.5 font-semibold text-ivory hover:bg-verde-dark disabled:opacity-50">
                        Guardar fechas
                    </button>
                </form>
            </section>
        </div>
    </StoreLayout>
</template>
