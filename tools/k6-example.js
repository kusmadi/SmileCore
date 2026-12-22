// Uji beban lokal untuk aplikasi contoh SmileCore (examples/DataSiswa).
// Hanya GET ke endpoint baca; tidak mengubah data. Target harus loopback.
//
// Jalankan:
//   k6 run tools/k6-example.js
//   BASE_URL=http://127.0.0.1:8080 VUS=10 DURATION=15s k6 run tools/k6-example.js
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Rate, Trend } from 'k6/metrics';

const BASE_URL = (__ENV.BASE_URL || 'http://127.0.0.1:8000').replace(/\/+$/, '');
const LOOPBACK = /^http:\/\/(127\.0\.0\.1|localhost)(:\d{1,5})?$/;
if (!LOOPBACK.test(BASE_URL)) {
  throw new Error(`BASE_URL harus loopback (http://127.0.0.1:PORT): ${BASE_URL}`);
}

const VUS = Number(__ENV.VUS || 10);
const DURATION = __ENV.DURATION || '15s';
const STUDENT_ID = __ENV.STUDENT_ID || '1';
if (!Number.isInteger(VUS) || VUS < 1) {
  throw new Error('VUS harus bilangan bulat >= 1.');
}

const endpoints = [
  { name: 'home', path: '/', expected: 200 },
  { name: 'students_list', path: '/students', expected: 200 },
  { name: 'student_create_form', path: '/students/create', expected: 200 },
  { name: 'student_detail', path: `/students/${STUDENT_ID}`, expected: 200 },
  { name: 'api_students_list', path: '/api/v1/students', expected: 200, json: true },
  { name: 'api_student_detail', path: `/api/v1/students/${STUDENT_ID}`, expected: 200, json: true },
];

const perEndpoint = {};
for (const ep of endpoints) {
  perEndpoint[ep.name] = {
    latency: new Trend(`latency_${ep.name}`, true),
    errors: new Rate(`errors_${ep.name}`),
  };
}

export const options = {
  scenarios: {
    local_read_load: {
      executor: 'constant-vus',
      vus: VUS,
      duration: DURATION,
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<500'],
    checks: ['rate>0.99'],
  },
  summaryTrendStats: ['avg', 'min', 'med', 'p(90)', 'p(95)', 'max'],
};

export default function () {
  for (const ep of endpoints) {
    const res = http.get(`${BASE_URL}${ep.path}`, {
      tags: { endpoint: ep.name },
      timeout: '10s',
    });
    const okStatus = res.status === ep.expected;
    const okBody = typeof res.body === 'string' && res.body.length > 0;
    const okJson = ep.json
      ? String(res.headers['Content-Type'] || '').toLowerCase().includes('application/json')
      : true;
    const ok = check(res, {
      [`${ep.name}: status ${ep.expected}`]: () => okStatus,
      [`${ep.name}: body tidak kosong`]: () => okBody,
      [`${ep.name}: content-type`]: () => okJson,
    });
    perEndpoint[ep.name].latency.add(res.timings.duration);
    perEndpoint[ep.name].errors.add(!ok);
  }
  sleep(0.1);
}
