const res = await fetch('http://127.0.0.1:9223/json');
const pages = await res.json();
const page = pages.find(p => p.type === 'page');
const ws = new WebSocket(page.webSocketDebuggerUrl);
await new Promise(r => ws.onopen = r);

function send(method, params = {}) {
  return new Promise((resolve) => {
    const id = Math.floor(Math.random() * 100000);
    const h = (e) => {
      const m = JSON.parse(e.data);
      if (m.id === id) { ws.removeEventListener('message', h); resolve(m.result); }
    };
    ws.addEventListener('message', h);
    ws.send(JSON.stringify({ id, method, params }));
  });
}

const sessionRes = await send('Runtime.evaluate', {
  expression: `(async () => {
    const token = localStorage.getItem('myclinic_auth_token');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const r = await fetch('/mobile/auth/session', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'Authorization': 'Bearer ' + token
      },
      body: JSON.stringify({ clinic_id: 4, user_type: 'patient' })
    });
    return await r.json();
  })()`,
  returnByValue: true,
  awaitPromise: true
});

console.log('Session result:', sessionRes.result?.value);
ws.close();
