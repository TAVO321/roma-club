import { usePage } from '@inertiajs/vue3';
import { STATUS_ES, STATUS_CLASS } from '../utils/orderStatuses';

export function useOrderStatuses() {
    const page = usePage();
    const statuses = Array.isArray(page.props.order_statuses) ? page.props.order_statuses : [];

    const mergedEs = { ...STATUS_ES };
    const mergedClass = { ...STATUS_CLASS };

    for (const s of statuses) {
        if (s?.code) {
            mergedEs[s.code] = s.label || STATUS_ES[s.code] || s.code;
            if (s.badge_class) {
                mergedClass[s.code] = s.badge_class;
            }
        }
    }

    function statusEs(code) {
        return mergedEs[code] ?? code;
    }

    function statusClass(code) {
        return mergedClass[code] ?? 'bg-stone-100 text-stone-600';
    }

    return { statuses, STATUS_ES: mergedEs, STATUS_CLASS: mergedClass, statusEs, statusClass };
}