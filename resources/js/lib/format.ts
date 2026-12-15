export function formatPhp(amount: string | number | null | undefined): string {
    if (amount === null || amount === undefined || amount === '') {
        return '₱0.00';
    }

    const numeric = typeof amount === 'number' ? amount : Number.parseFloat(amount);
    if (Number.isNaN(numeric)) {
        return '₱0.00';
    }

    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(numeric);
}
