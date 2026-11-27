import http from 'k6/http';
import { check, sleep, group } from 'k6';

export const options = {
  vus: 3,
  duration: '15s',
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<800'],
  },
};

const BASE_URL = __ENV.BASE_URL || 'http://localhost:8000';
const LOGIN_USER = __ENV.LOGIN_USER || 'jordy';
const LOGIN_PASS = __ENV.LOGIN_PASS || 'Mortadela1$';

function extractCsrfToken(html) {
  const match = html.match(/name="_token"\s+value="([^"]+)"/i);
  return match ? match[1] : null;
}

function loginAndGetToken() {
  const getRes = http.get(`${BASE_URL}/login`);
  const token = extractCsrfToken(getRes.body || '');

  // Se permite seguir la redirección del login para dejar la cookie de sesión lista en el jar del VU
  const postRes = http.post(`${BASE_URL}/login`, {
    usuario: LOGIN_USER,
    password: LOGIN_PASS,
    _token: token,
  });

  check(postRes, {
    'login completado': (r) => r.status === 200 || r.status === 302,
  });

  return token;
}

export default function () {
  loginAndGetToken();

  const jsonHeaders = {
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    },
  };

  group('1. Inventario', () => {
    const res = http.get(`${BASE_URL}/admin/inventario/data?page=1`, jsonHeaders);
    check(res, { 'inventario data 200': (r) => r.status === 200 });
  });

  group('2. Solicitudes', () => {
    const res = http.get(`${BASE_URL}/admin/solicitudes`, jsonHeaders);
    check(res, { 'solicitudes 200': (r) => r.status === 200 });
  });

  group('3. Prestamos', () => {
    const res = http.get(`${BASE_URL}/admin/prestamos/listar`, jsonHeaders);
    check(res, { 'prestamos 200': (r) => r.status === 200 });
  });

  group('4. Soporte Tecnico', () => {
    const res = http.get(`${BASE_URL}/admin/soporte`, jsonHeaders);
    check(res, { 'soporte 200': (r) => r.status === 200 });
  });

  sleep(1);
}