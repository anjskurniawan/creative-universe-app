const readline = require('node:readline');
const input = readline.createInterface({ input: process.stdin });
input.once('line', (line) => {
  let c; try { c = JSON.parse(line); } catch { process.exit(1); }
  const headers = { Accept: 'application/json', Cookie: c.cookies.map(x => `${x.Name}=${x.Value}`).join('; ') };
  const csrf = c.cookies.find(x => x.Name === 'XSRF-TOKEN');
  const channel = `private-notifications.${Number(c.user_id)}`;
  let socket, active = true, cursor = null, openConversation = null, syncing = false, queued = false;
  input.on('line', line => {
    try { openConversation = JSON.parse(line).active_conversation ?? null; } catch {}
  });
  const parent = setInterval(() => { try { process.kill(Number(c.parent), 0); } catch { process.exit(0); } }, 5000);
  async function sync() {
    if (syncing) {
      queued = true;
      return;
    }
    syncing = true;
    try {
      do {
        queued = false;
        const query = new URLSearchParams();
        if (cursor !== null) query.set('after', String(cursor));
        if (openConversation !== null) query.set('active_conversation', String(openConversation));
        const r = await fetch(c.base + '/api/notifications/realtime?' + query, { headers });
        if ([401, 403].includes(r.status)) {
          active = false;
          socket?.close();
          clearInterval(parent);
          input.close();
          return;
        }
        if (!r.ok) throw Error('notifications');
        const data = await r.json();
        cursor = data.cursor;
        if (data.popup) process.stdout.write('\n[Notifikasi] Ada pembaruan. Belum dibaca: ' + data.unread_count + '\n> ');
      } while (queued);
    } catch {
      socket?.close();
    } finally {
      syncing = false;
    }
  }
  function connect() {
    if (!active) return;
    socket = new WebSocket(`wss://ws-${c.cluster}.pusher.com/app/${c.key}?protocol=7&client=js&version=8.4.0`);
    socket.onmessage = async ({ data }) => {
      try {
        const e = JSON.parse(String(data));
        if (e.event === 'pusher:connection_established') {
          const id = JSON.parse(e.data).socket_id;
          const r = await fetch(`${c.base}/broadcasting/auth`, { method: 'POST', headers: { ...headers, 'Content-Type': 'application/x-www-form-urlencoded', 'X-XSRF-TOKEN': decodeURIComponent(csrf.Value) }, body: new URLSearchParams({ socket_id: id, channel_name: channel }) });
          if (!r.ok) { active = false; socket.close(); clearInterval(parent); return; }
          const auth = await r.json(); socket.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel, auth: auth.auth } }));
        } else if (e.event === 'pusher_internal:subscription_succeeded' || e.event === 'notifications.updated') await sync();
        else if (e.event === 'pusher:ping') socket.send(JSON.stringify({event: 'pusher:pong', data: {}}));
        else if (e.event === 'pusher:error' || e.event === 'pusher:subscription_error') socket.close();
      } catch { socket.close(); }
    };
    socket.onclose = () => { if (active) setTimeout(connect, 3000); };
    socket.onerror = () => socket.close();
  }
  connect();
});
