import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * `true` cuando hay sesión pero la cuenta todavía no está aprobada por un admin.
 * Ese es el estado en el que no se puede apartar, usar cupones ni dejar reseñas.
 */
export function usePendingApproval() {
    const page = usePage();

    return computed(() => {
        const user = page.props.auth?.user;

        if (!user) {
            return false;
        }

        return !user.is_approved && user.role !== 'admin';
    });
}
