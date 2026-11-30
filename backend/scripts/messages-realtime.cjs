// Connection details and the authenticated session arrive via stdin, not process arguments.
const readline = require('node:readline');
const input = readline.createInterface({ input: process.stdin });
input.once('line', (line) => {
  input.close();
  let c;
  try { c = JSON.parse(line); } catch { process.exit(1); }
  const cookie = c.cookies.map(item => `${item.Name}=${item.Value}`).join('; ');
  const csrf = c.cookies.find(item => item.Name === 'XSRF-TOKEN');
  const headers = { Accept: 'application/json', Cookie: cookie };
  let cursor = Number(c.after_id) || 0;
  let active = true, syncing = false, queued = false, socket;
  const channel = `private-conversation.${Number(c.conversation)}`;
  const parent = setInterval(() => { try { process.kill(Number(c.parent), 0); } catch { process.exit(0); } }, 5000);
  async function sync() {
    if (syncing) { queued = true; return; }
    syncing = true;
    try {
      do {
        queued = false;
        const response = await fetch(`${c.base}/api/messages/conversations/${Number(c.conversation)}/messages?after_id=${cursor}`, { headers });
        if ([401, 403, 404].includes(response.status)) {
          console.log(`\nAkses Messages tidak tersedia (HTTP ${response.status}).`);
          active = false; socket?.close(); clearInterval(parent); return;
        }
        if (!response.ok) throw Error('sync');
        const data = (await response.json()).data;
        for (const m of data) {
          cursor = Number(m.id);
          if (Number(m.sender_user_id) !== Number(c.user_id)) {
            const files = (m.attachments || []).map(a => `[File #${a.id}: ${a.file_name}]`).join(' ');
            const text = (String(m.body) + ' ' + files).replace(/[\x00-\x08\x0b-\x1f\x7f]/g, '');
            process.stdout.write(`\n[Pesan baru #${m.sender_user_id} | ${m.sent_at}] ${text}\n> `);
          }
        }
        if (data.length) {
          const marked = await fetch(`${c.base}/api/messages/conversations/${Number(c.conversation)}/read`, { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf.Value) }, body: JSON.stringify({ message_id: cursor }) });
          if ([401, 403, 404].includes(marked.status)) { active = false; socket?.close(); clearInterval(parent); return; }
        }
        if (data.length === 100) queued = true;
      } while (queued && active);
    } catch {
      console.log('\nSinkronisasi pesan gagal, akan dicoba setelah terhubung kembali.');
      socket?.close();
    } finally { syncing = false; }
  }
  function connect() {
    if (!active) return;
    socket = new WebSocket(`wss://ws-${c.cluster}.pusher.com/app/${c.key}?protocol=7&client=js&version=8.4.0`);
    socket.onmessage = async ({ data }) => {
      try {
        const event = JSON.parse(String(data));
        if (event.event === 'pusher:connection_established') {
          const info = JSON.parse(event.data);
          const response = await fetch(`${c.base}/broadcasting/auth`, {
            method: 'POST', headers: { ...headers, 'Content-Type': 'application/x-www-form-urlencoded', 'X-XSRF-TOKEN': decodeURIComponent(csrf.Value) },
            body: new URLSearchParams({ socket_id: info.socket_id, channel_name: channel }),
          });
          if (!response.ok) { active = false; console.log(`\nOtorisasi channel gagal (HTTP ${response.status}).`); socket.close(); clearInterval(parent); return; }
          const auth = await response.json();
          socket.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel, auth: auth.auth } }));
        } else if (event.event === 'pusher_internal:subscription_succeeded') {
          console.log('\nMessages realtime terhubung.'); await sync();
        } else if (event.event === 'conversation.updated') await sync();
        else if (event.event === 'pusher:ping') socket.send(JSON.stringify({event: 'pusher:pong', data: {}}));
        else if (event.event === 'pusher:error' || event.event === 'pusher:subscription_error') { console.log('\nKoneksi Messages ditolak oleh Pusher.'); socket.close(); }
      } catch { socket.close(); }
    };
    socket.onclose = () => { if (active) { console.log('\nKoneksi Messages terputus, mencoba kembali...'); setTimeout(connect, 3000); } };
    socket.onerror = () => socket.close();
  }
  connect();
});
