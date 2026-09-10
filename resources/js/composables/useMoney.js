export function useMoney() {
    const money = (value) =>
        `Bs ${Number(value).toLocaleString('es-BO', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;

    const moneyK = (value) =>
        `Bs ${Number(value).toLocaleString('es-BO', {
            maximumFractionDigits: 0,
        })}`;

    return { money, moneyK };
}