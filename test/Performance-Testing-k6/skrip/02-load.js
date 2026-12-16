// LOAD TESTING — beban normal yang diperkirakan: mahasiswa membuka situs prodi.
import http from 'k6/http';
import { check, sleep } from 'k6';
import { HALAMAN, basis } from './endpoints.js';
import { buatRingkasan } from './ringkasan.js';

export const options = {
  stages: [
    { duration: '1m', target: 20 },   // naik bertahap
    { duration: '3m', target: 20 },   // beban tetap
    { duration: '1m', target: 0 },    // turun
  ],
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'max'],
  thresholds: {
    http_req_duration: ['p(95)<2000'],
    http_req_failed:   ['rate<0.01'],
  },
};

export default function () {
  const h = HALAMAN[Math.floor(Math.random() * HALAMAN.length)];
  const r = http.get(`${basis()}${h.jalur}`, { tags: { halaman: h.nama } });
  check(r, { 'status 200': x => x.status === 200 });
  sleep(Math.random() * 2 + 1);   // jeda baca 1-3 detik
}

export function handleSummary(data) { return buatRingkasan(data, '02-load'); }
