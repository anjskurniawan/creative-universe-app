const assert = require('node:assert/strict');
const { PassThrough } = require('node:stream');
const { test } = require('node:test');

test('arrow keys move the checklist selection and Enter returns its index', async () => {
    const { select } = require('../../scripts/terminal-menu.cjs');
    const input = Object.assign(new PassThrough(), {
        isTTY: true,
        isRaw: false,
        setRawMode(raw) { this.isRaw = raw; },
    });
    const output = Object.assign(new PassThrough(), { isTTY: true, columns: 80, rows: 24 });
    let rendered = '';
    output.on('data', (chunk) => { rendered += chunk; });

    const result = select(input, output, 'Dashboard Admin', ['Kembali', 'Status operasional', 'Log aktivitas'], 0);
    input.write('\x1b[A\x1b[A\r');

    assert.equal(await result, 1);
    assert.match(rendered, /\[x\] Kembali/);
    assert.match(rendered, /\[x\] Status operasional/);
    assert.equal(input.isRaw, false);
});

test('Ctrl+C cancels instead of selecting the highlighted option', async () => {
    const { select } = require('../../scripts/terminal-menu.cjs');
    const input = Object.assign(new PassThrough(), {
        isTTY: true,
        isRaw: false,
        setRawMode(raw) { this.isRaw = raw; },
    });
    const output = Object.assign(new PassThrough(), { isTTY: true, columns: 80, rows: 24 });

    const result = select(input, output, 'Lanjut?', ['Tidak', 'Ya'], 0);
    input.write('\x1b[B\x03');

    assert.equal(await result, null);
    assert.equal(input.isRaw, false);
});
