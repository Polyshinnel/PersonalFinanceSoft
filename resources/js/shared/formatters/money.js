export function formatRub(amount, type) {
    const [whole, fraction = '00'] = amount.split('.');
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0');
    return `${type === 'income' ? '+' : '−'}${grouped},${fraction.padEnd(2, '0')}\u00a0₽`;
}
