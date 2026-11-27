import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  vus: 3,
  duration: '15s',
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<1200'],
  },
};

const BASE_URL = __ENV.BASE_URL || 'http://localhost:8000';
const LOGIN_USER = __ENV.LOGIN_USER || 'jordy';
const LOGIN_PASS = __ENV.LOGIN_PASS || 'Mortadela1$';
// Cambia a '/admin/componentes' si deseas probar creación de componentes
const STORE_PATH = __ENV.STORE_PATH || '/admin/activos';

function extractCsrfToken(html) {
  const match = html.match(/name="_token"\s+value="([^"]+)"/i);
  return match ? match[1] : null;
}

function loginAndGetToken() {
  const getRes = http.get(`${BASE_URL}/login`);
  const token = extractCsrfToken(getRes.body || '');

  http.post(`${BASE_URL}/login`, {
    usuario: LOGIN_USER,
    password: LOGIN_PASS,
    _token: token,
  });

  return token;
}

export default function () {
  const token = loginAndGetToken();
  const uniqueSuffix = `${__VU}-${__ITER}-${Date.now()}`;

  // Ajusta estos campos a las reglas exactas de store() de tu controlador de inventario
  const payload = {
    _token: token,
    serial: `K6-SER-${uniqueSuffix}`,
    modelo_id: Number(__ENV.MODELO_ID || 1),
    id_estatus: Number(__ENV.ESTATUS_ID || 1),
    ubicacion: `Bodega K6 VU${__VU}`,
  };

  const res = http.post(`${BASE_URL}${STORE_PATH}`, payload, {
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    },
  });

  check(res, {
    'creacion aceptada (200/201/302)': (r) =>
      r.status === 200 || r.status === 201 || r.status === 302,
    'sin error de validacion (no 422)': (r) => r.status !== 422,
  });

  sleep(1);
}