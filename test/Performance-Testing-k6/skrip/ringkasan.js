// Menulis ringkasan hasil k6 ke berkas JSON dan teks, tanpa unduhan pustaka luar.

function ambil(data, metrik, bidang) {
  const m = data.metrics[metrik];
  if (!m || m.values === undefined) return null;
  const v = m.values[bidang];
  return v === undefined ? null : v;
}

export function buatRingkasan(data, namaUji) {
  const d = {
    nama_pengujian:      namaUji,
    waktu_laporan:       new Date().toISOString(),
    total_requests:      ambil(data, 'http_reqs', 'count'),
    throughput_rps:      ambil(data, 'http_reqs', 'rate'),
    response_avg_ms:     ambil(data, 'http_req_duration', 'avg'),
    response_min_ms:     ambil(data, 'http_req_duration', 'min'),
    response_median_ms:  ambil(data, 'http_req_duration', 'med'),
    response_p90_ms:     ambil(data, 'http_req_duration', 'p(90)'),
    response_p95_ms:     ambil(data, 'http_req_duration', 'p(95)'),
    response_max_ms:     ambil(data, 'http_req_duration', 'max'),
    error_rate:          ambil(data, 'http_req_failed', 'rate'),
    request_gagal:       ambil(data, 'http_req_failed', 'passes'),
    iterasi:             ambil(data, 'iterations', 'count'),
    vus_maksimum:        ambil(data, 'vus_max', 'value'),
    waiting_avg_ms:      ambil(data, 'http_req_waiting', 'avg'),
    connecting_avg_ms:   ambil(data, 'http_req_connecting', 'avg'),
    ambang_terlanggar:   [],
  };

  for (const [nama, m] of Object.entries(data.metrics)) {
    if (!m.thresholds) continue;
    for (const [ambang, hasil] of Object.entries(m.thresholds)) {
      if (hasil.ok === false) d.ambang_terlanggar.push(`${nama}: ${ambang}`);
    }
  }
  d.status = d.ambang_terlanggar.length === 0 ? 'PASS' : 'FAIL';

  const n = x => (x === null ? '-' : (Math.round(x * 100) / 100).toString());
  const teks = [
    '='.repeat(62),
    `HASIL ${namaUji.toUpperCase()}`,
    '='.repeat(62),
    `Total request        : ${n(d.total_requests)}`,
    `Throughput           : ${n(d.throughput_rps)} req/detik`,
    `Response time rata2  : ${n(d.response_avg_ms)} ms`,
    `Response time median : ${n(d.response_median_ms)} ms`,
    `Response time P90    : ${n(d.response_p90_ms)} ms`,
    `Response time P95    : ${n(d.response_p95_ms)} ms`,
    `Response time maks   : ${n(d.response_max_ms)} ms`,
    `Error rate           : ${n(d.error_rate === null ? null : d.error_rate * 100)} %`,
    `VU maksimum          : ${n(d.vus_maksimum)}`,
    `Status ambang        : ${d.status}`,
    d.ambang_terlanggar.length ? `Ambang dilanggar     : ${d.ambang_terlanggar.join(', ')}` : '',
    '='.repeat(62), '',
  ].filter(Boolean).join('\n');

  const dasar = `hasil/${namaUji}`;
  const keluaran = { stdout: teks };
  keluaran[`${dasar}-ringkasan.json`] = JSON.stringify(d, null, 2);
  keluaran[`${dasar}-k6-mentah.json`] = JSON.stringify(data, null, 2);
  keluaran[`${dasar}-ringkasan.txt`]  = teks;
  return keluaran;
}
