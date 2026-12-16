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

export function formatDateTimeManila(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) {
        return value;
    }
    return new Intl.DateTimeFormat('en-PH', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(d);
}

export function formatStatusLabel(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return value
        .replace(/[_-]+/g, ' ')
        .trim()
        .replace(/\b\w/g, (c) => c.toUpperCase());
}
