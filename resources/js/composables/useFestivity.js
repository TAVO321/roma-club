import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Festividad activa compartida por el servidor (App\Services\Festivity).
 * theme = 'none' significa "sin estilos de fechas importantes".
 */
export function useFestivity() {
    const page = usePage();

    const festivity = computed(() => page.props.festivity ?? { theme: 'none', icons: [], images: {} });
    const theme = computed(() => festivity.value.theme ?? 'none');
    const active = computed(() => theme.value !== 'none' && theme.value !== '' && theme.value != null);
    const icons = computed(() => festivity.value.icons ?? []);
    const icon = computed(() => icons.value[0] ?? '');
    const images = computed(() => festivity.value.images ?? {});
    const year = computed(() => festivity.value.year ?? null);

    function imageUrl(slot) {
        const image = images.value?.[slot] ?? festivity.value.images?.[slot];

        if (typeof image === 'string') return image;
        if (image?.url) return image.url;
        if (image?.custom?.url) return image.custom.url;

        // Fondos que ya trae la tienda (Halloween) cuando no hay reemplazo subido.
        if (theme.value === 'halloween') {
            const shipped = {
                'carrusel-bg': '/images/halloween-carrusel-bg.webp',
                'card-overlay': '/images/halloween-card-overlay.webp',
            };

            return shipped[slot] ?? null;
        }

        return null;
    }

    return { festivity, theme, active, icons, icon, images, year, imageUrl };
}
