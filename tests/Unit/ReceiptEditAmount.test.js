import { strict as assert } from 'node:assert';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../../resources/views/receipts/index.blade.php', import.meta.url), 'utf8');
const functions = source.split(/\r?\n/).filter(line => /^function (openReceiptModal|formatThousands)\(/.test(line)).join('\n');

function editReceipt(amount) {
    const elements = Object.fromEntries([
        'tanggal_transaksi', 'nominal_uang', 'bunga', 'keterangan', 'tanggal_jatuh_tempo_modal',
        ...[1, 2, 3, 4].map(term => `tanggal_jatuh_tempo_${term}`),
    ].map(name => [name, { value: '' }]));
    const chain = Object.fromEntries(['text', 'val', 'hide', 'prop', 'modal'].map(name => [name, () => chain]));
    const context = {
        receiptForm: { elements, reset() {} },
        $: () => chain,
        loadReceiptInvestors: () => ({ fail() {} }),
        document: { getElementById: () => ({ value: '' }) },
        receipt: { id: 1, investor_id: 1, nominal_uang: amount, bunga: '12.00', tanggal_transaksi: '2026-09-14' },
    };
    runInNewContext(`${functions}\nopenReceiptModal(receipt);`, context);

    return elements;
}

test('editing percentage preserves the principal supplied as a decimal string by the API', () => {
    const fields = editReceipt('25000000.00');
    assert.equal(fields.nominal_uang.value, '25.000.000');
    fields.bunga.value = '15';
    assert.equal(fields.nominal_uang.value.replace(/\./g, ''), '25000000');
});

test('edit form formats numeric and whole-number string principals consistently', () => {
    for (const amount of [25000000, '25000000', '2500000000.00']) {
        const fields = editReceipt(amount);
        assert.equal(fields.nominal_uang.value, Number(amount).toLocaleString('id-ID'));
    }
});
