export function formatOperationDate(value) {
    const [year, month, day] = value.split('T')[0].split('-');
    return `${day}.${month}.${year}`;
}
