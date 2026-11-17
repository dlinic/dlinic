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

const clientCode = `
(async function() {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  const loginRes = await fetch('/api/v1/auth/patient-login', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrf || ''
    },
    body: JSON.stringify({
      phone: '01099990001',
      password: 'Password123',
      clinic_id: 4
    })
  });
  const data = await loginRes.json();
  const token = data.data?.token || data.token;
  if (!token) return { success: false, data };

  localStorage.setItem('myclinic_auth_token', token);
  localStorage.setItem('myclinic_auth_guard', 'patient');
  localStorage.setItem('myclinic_clinic_id', '4');

  const sessRes = await fetch('/mobile/auth/session', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrf || '',
      'Authorization': 'Bearer ' + token
    },
    body: JSON.stringify({ clinic_id: 4, user_type: 'patient' })
  });
  const sessData = await sessRes.json();
  return { success: true, login: data, session: sessData };
})()
`;

const result = await send('Runtime.evaluate', {
  expression: clientCode,
  returnByValue: true,
  awaitPromise: true
});

console.log('Result:', JSON.stringify(result.result?.value, null, 2));
ws.close();
