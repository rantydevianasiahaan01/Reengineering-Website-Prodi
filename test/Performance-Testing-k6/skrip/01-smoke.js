// SMOKE TESTING — memastikan seluruh endpoint sehat pada beban minimum.
import http from 'k6/http';
import { check, sleep } from 'k6';
import { HALAMAN, basis } from './endpoints.js';
import { buatRingkasan } from './ringkasan.js';

export const options = {
  vus: 1,
  iterations: HALAMAN.length,
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'max'],
  thresholds: {
    http_req_duration: ['p(95)<1000'],
    http_req_failed:   ['rate<0.01'],
  },
};

export default function () {
  const h = HALAMAN[(__ITER) % HALAMAN.length];
  const r = http.get(`${basis()}${h.jalur}`, { tags: { halaman: h.nama } });
  check(r, {
    'status 200':        x => x.status === 200,
    'ada isi halaman':   x => x.body && x.body.length > 500,
  });
  sleep(1);
}

export function handleSummary(data) { return buatRingkasan(data, '01-smoke'); }
