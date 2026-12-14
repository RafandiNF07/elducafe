/**
 * Helper uang berbasis string desimal dua digit.
 *
 * Server mengirim harga/total sebagai string desimal (DECIMAL),
 * misalnya "15000.00". Helper ini mengonversi ke sen integer untuk
 * perhitungan tampilan tanpa floating point.
 */

export function toCents(value: string | number): number {
    const raw = String(value).trim();

    if (raw === '' || raw === '0') {
        return 0;
    }

    const negative = raw.startsWith('-');
    const unsigned = raw.replace(/^[+-]/, '').replace(',', '.');
    const [wholePart, fractionPart = ''] = unsigned.split('.');
    const whole = wholePart === '' ? 0 : parseInt(wholePart, 10) || 0;
    const fraction = `${fractionPart}000`.slice(0, 2);
    let cents = whole * 100 + (parseInt(fraction, 10) || 0);

    if (parseInt(`${fractionPart}000`[2] ?? '0', 10) >= 5) {
        cents += 1;
    }

    return negative ? -cents : cents;
}

export function fromCents(cents: number): string {
    const sign = cents < 0 ? '-' : '';
    const absolute = Math.abs(Math.trunc(cents));

    return `${sign}${Math.trunc(absolute / 100)}.${String(absolute % 100).padStart(2, '0')}`;
}

export function mulPrice(price: string | number, quantity: number): number {
    return toCents(price) * quantity;
}

export function formatRupiah(value: string | number): string {
    const cents = toCents(value);
    const rupiah = Math.trunc(cents / 100);
    const sen = Math.abs(cents % 100);
    const grouped = new Intl.NumberFormat('id-ID').format(rupiah);

    return sen === 0 ? `Rp${grouped}` : `Rp${grouped},${String(sen).padStart(2, '0')}`;
}
