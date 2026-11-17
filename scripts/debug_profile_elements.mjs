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

await send('Page.navigate', { url: 'http://127.0.0.1/mobile/profile?clinic_id=4' });
await new Promise(r => setTimeout(r, 2000));

const check = await send('Runtime.evaluate', {
  expression: `(() => {
    const text = document.body.innerText;
    const familyMatches = [];
    if (text.includes('ملفات العائلة')) familyMatches.push('ملفات العائلة');
    if (text.includes('أفراد العائلة')) familyMatches.push('أفراد العائلة');
    const familyEls = Array.from(document.querySelectorAll('[href*="family"]')).map(e => e.outerHTML);

    const refillMatches = [];
    if (text.includes('طلب تكرار')) refillMatches.push('طلب تكرار');
    if (text.includes('إعادة صرف')) refillMatches.push('إعادة صرف');
    if (text.includes('تكرار الروشتة')) refillMatches.push('تكرار الروشتة');
    const refillEls = Array.from(document.querySelectorAll('[href*="refill"]')).map(e => e.outerHTML);

    return { familyMatches, familyEls, refillMatches, refillEls };
  })()`,
  returnByValue: true
});

console.log(JSON.stringify(check.result.value, null, 2));
ws.close();
