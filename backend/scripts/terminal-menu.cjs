const { emitKeypressEvents } = require('node:readline');

function select(input, output, title, labels, initial) {
    const safe = (text) => text.replace(/[\u0000-\u001f\u007f-\u009f]/g, ' ');
    const width = Math.max(1, output.columns - 1 || 79);
    const fit = (text) => Array.from(safe(text)).slice(0, width).join('');
    const visible = Math.min(labels.length, Math.max(1, Math.min(12, (output.rows || 24) - 4)));
    let selected = initial;
    let start = 0;
    let drawn = false;
    const draw = () => {
        start = Math.max(0, Math.min(start, selected), selected - visible + 1);
        const rows = labels.slice(start, start + visible).map((label, index) =>
            '\x1b[2K' + fit(`${index + start === selected ? '[x]' : '[ ]'} ${label}`));
        const position = visible < labels.length ? ` (${selected + 1}/${labels.length})` : '';
        rows.push('\x1b[2K' + fit('Panah atas/bawah: pindah | Enter: pilih' + position));
        output.write((drawn ? `\r\x1b[${visible}A` : '') + rows.join('\r\n'));
        drawn = true;
    };

    return new Promise((resolve) => {
        const wasRaw = Boolean(input.isRaw);
        const finish = (result) => {
            input.off('keypress', onKey);
            input.off('end', onEnd);
            input.setRawMode(wasRaw);
            input.pause();
            output.write('\r\n');
            resolve(result);
        };
        const onEnd = () => finish(null);
        const onKey = (_, key) => {
            if (key.ctrl && (key.name === 'c' || key.name === 'd')) finish(null);
            else if (key.name === 'return' || key.name === 'enter') finish(selected);
            else if (key.name === 'up' || key.name === 'down') {
                selected = (selected + (key.name === 'up' ? -1 : 1) + labels.length) % labels.length;
                draw();
            }
        };

        emitKeypressEvents(input);
        input.setRawMode(true);
        input.on('keypress', onKey);
        input.once('end', onEnd);
        output.write(`\r\n${fit(title)}\r\n`);
        draw();
        input.resume();
    });
}

if (require.main === module) {
    if (!process.stdin.isTTY || !process.stderr.isTTY || process.env.TERM === 'dumb') {
        process.exitCode = 2;
    } else {
        const [title, labels, initial] = JSON.parse(Buffer.from(process.argv[2], 'base64').toString('utf8'));
        select(process.stdin, process.stderr, title, labels, initial).then((index) => {
            if (index === null) process.exitCode = 130;
            else process.stdout.write(String(index));
        });
    }
}

module.exports = { select };
