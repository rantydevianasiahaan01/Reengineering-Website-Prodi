// STRESS TESTING — menaikkan beban sampai aplikasi menunjukkan titik jenuh.
import http from 'k6/http';
import { check, sleep } from 'k6';
import { HALAMAN, BERAT, basis } from './endpoints.js';
import { buatRingkasan } from './ringkasan.js';

export const options = {
  stages: [
    { duration: '1m', target: 20 },
    { duration: '2m', target: 50 },
    { duration: '2m', target: 100 },
    { duration: '1m', target: 0 },
  ],
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'max'],
  thresholds: {
    http_req_failed: ['rate<0.05'],   // di bawah 5% masih dianggap bertahan
  },
};

export default function () {
  // 60% halaman berat, agar titik jenuh terlihat lebih cepat
  const kumpulan = Math.random() < 0.6 ? BERAT : HALAMAN;
  const h = kumpulan[Math.floor(Math.random() * kumpulan.length)];
  const r = http.get(`${basis()}${h.jalur}`, { tags: { halaman: h.nama } });
  check(r, { 'status 200': x => x.status === 200 });
  sleep(1);
}

export function handleSummary(data) { return buatRingkasan(data, '03-stress'); }
