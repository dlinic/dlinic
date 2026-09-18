import WebSocket from 'ws';

const ws = new WebSocket('ws://127.0.0.1:8080/app/my_clinic_key?protocol=7&client=js&version=8.4.0');

ws.on('open', () => {
    console.log('WS Connected successfully to Reverb!');
});

ws.on('message', (data) => {
    console.log('WS Message received:', data.toString());
    ws.close();
    process.exit(0);
});

ws.on('error', (err) => {
    console.error('WS Error:', err);
    process.exit(1);
});

setTimeout(() => {
    console.error('WS Timeout after 5s');
    process.exit(1);
}, 5000);
