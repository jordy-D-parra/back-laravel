import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  vus: 15,
  duration: '20s',
  thresholds: {
    // Falla si más del 1% de las peticiones fallan por red/HTTP
    http_req_failed: ['rate<0.01'],
    // Falla si el p95 de duración de peticiones supera 1500ms
    http_req_duration: ['p(95)<1500'],
  },
};

const BASE_URL = __ENV.BASE_URL || 'http://localhost:8000';
const LOGIN_PATH = __ENV.LOGIN_PATH || '/login';
// Cambia a 200 si tu endpoint de login responde 200 en éxito en lugar de redirigir con 302
const EXPECTED_SUCCESS_STATUS = Number(__ENV.EXPECTED_STATUS || 302);

const USERS = [
  { usuario: 'jordy', password: 'Mortadela1$' },
  { usuario: 'melo', password: 'Melo2004$' },
  { usuario: 'mgonzalez', password: 'Ingeniero2024$' },
  { usuario: 'crodriguez', password: 'Tecnico2024$' },
  { usuario: 'lperez', password: 'Tecnico2024$' },
  { usuario: 'amartinez', password: 'Tecnico2024$' },
  { usuario: 'pmendoza', password: 'Secretaria2024$' },
  { usuario: 'vsilva', password: 'Secretaria2024$' },
  { usuario: 'pramirez', password: 'Usuario2024$' },
  { usuario: 'jfernandez', password: 'Usuario2024$' },
  { usuario: 'ldiaz', password: 'Usuario2024$' },
  { usuario: 'jmendez', password: 'Usuario2024$' },
  { usuario: 'avargas', password: 'Usuario2024$' },
];

function extractCsrfToken(html) {
  const match = html.match(/name="_token"\s+value="([^"]+)"/i);
  return match ? match[1] : null;
}

export default function () {
  const user = USERS[(__VU + __ITER - 1) % USERS.length];

  const getRes = http.get(`${BASE_URL}${LOGIN_PATH}`);
  const csrfToken = extractCsrfToken(getRes.body || '');

  const postRes = http.post(
    `${BASE_URL}${LOGIN_PATH}`,
    {
      usuario: user.usuario,
      password: user.password,
      _token: csrfToken,
    },
    {
      redirects: 0,
    }
  );

  check(postRes, {
    'csrf token extraido': () => Boolean(csrfToken),
    'login exitoso con status esperado': (r) => r.status === EXPECTED_SUCCESS_STATUS,
  });

  sleep(1);
}