// SPIKE TESTING — lonjakan mendadak, meniru pengumuman kelulusan atau jadwal PMB.
import http from 'k6/http';
import { check, sleep } from 'k6';
import { HALAMAN, basis } from './endpoints.js';
import { buatRingkasan } from './ringkasan.js';

export const options = {
  stages: [
    { duration: '30s', target: 5 },    // kondisi tenang
    { duration: '20s', target: 100 },  // lonjakan mendadak
    { duration: '1m',  target: 100 },  // bertahan di puncak
    { duration: '20s', target: 5 },    // turun mendadak
    { duration: '1m',  target: 5 },    // masa pemulihan
  ],
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'max'],
  thresholds: {
    http_req_duration: ['p(95)<3000'],
    http_req_failed:   ['rate<0.05'],
  },
};

export default function () {
  const h = HALAMAN[Math.floor(Math.random() * HALAMAN.length)];
  const r = http.get(`${basis()}${h.jalur}`, { tags: { halaman: h.nama } });
  check(r, { 'status 200': x => x.status === 200 });
  sleep(1);
}

export function handleSummary(data) { return buatRingkasan(data, '04-spike'); }
