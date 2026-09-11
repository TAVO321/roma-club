export const STATUS_ES = {
    apartado: 'Apartado',
    confirmado: 'Confirmado',
    enviado: 'Enviado',
    entregado: 'Entregado',
    cancelado: 'Cancelado',
    expirado: 'Expirado',
};

export const STATUS_CLASS = {
    apartado: 'bg-amber-100 text-amber-700',
    confirmado: 'bg-blue-100 text-blue-700',
    enviado: 'bg-violet-100 text-violet-700',
    entregado: 'bg-green-100 text-green-700',
    cancelado: 'bg-bordeaux/10 text-bordeaux-dark',
    expirado: 'bg-stone-100 text-stone-500',
};

export function statusEs(s) {
    return STATUS_ES[s] ?? s;
}

export function statusClass(s) {
    return STATUS_CLASS[s] ?? 'bg-stone-100 text-stone-600';
}