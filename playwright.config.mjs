import { defineConfig } from '@playwright/test';

const MOCK_BASE = 'http://127.0.0.1:18100';
const MAIN_URL = 'http://127.0.0.1:18000';
const IDLE_URL = 'http://127.0.0.1:18002';

const sharedDbEnv = {
    APP_ENV: 'local',
    APP_KEY: 'base64:v6uB5q4t7mC3e7Y7wN1pL0rS2tU4vW6xY8zA0bC2dE4=',
    BCRYPT_ROUNDS: '4',
    DB_CONNECTION: 'pgsql',
    DB_HOST: '127.0.0.1',
    DB_PORT: '5432',
    DB_DATABASE: 'prodi_informatika_test',
    DB_USERNAME: 'postgres',
    DB_PASSWORD: 'postgres',
    DB_SSLMODE: 'prefer',
    MAIL_MAILER: 'log',
    CACHE_STORE: 'array',
    SESSION_DRIVER: 'file',
    RUANGAPI_SINTA_URL: `${MOCK_BASE}/ruangapi`,
    RUANGAPI_KEY: 'kunci-ruangapi-uji',
    RUANGAPI_JEDA_MASSAL_MENIT: '0',
    SINTA_URL: `${MOCK_BASE}/sinta`,
    SCOPUS_URL: `${MOCK_BASE}/scopus`,
    SCOPUS_API_KEY: 'kunci-scopus-uji',
    USERS_SERVICE_BASE_URL: `${MOCK_BASE}/cis/api/v1`,
    USERS_SERVICE_ACCESS_TOKEN: 'token-cis-uji',
    USERS_SERVICE_PRODI_IF_ID: '7',
    USERS_SERVICE_NIM_PREFIX_IF: '11S',
    OIDC_ISSUER: `${MOCK_BASE}/oidc`,
    OIDC_CLIENT_ID: 'klien-uji',
    OIDC_CLIENT_SECRET: 'rahasia-uji',
    OIDC_REDIRECT_URI: `${MAIN_URL}/auth/openid/callback`,
    OIDC_SCOPE: 'openid email profile groups',
    OIDC_CLIENT_AUTH: 'post',
    OIDC_DOSEN_GROUPS: 'Dosen',
    OIDC_CACHE_DETIK: '0',
};

export default defineConfig({
    testDir: './tests-e2e',
    fullyParallel: false,
    workers: 1,
    timeout: 60_000,
    expect: { timeout: 15_000 },
    reporter: [['list']],
    use: {
        baseURL: MAIN_URL,
        headless: true,
        trace: 'off',
        screenshot: 'only-on-failure',
        viewport: { width: 1366, height: 860 },
    },
    webServer: [
        {
            command: 'node tests-e2e/mock-server.mjs',
            url: `${MOCK_BASE}/health`,
            reuseExistingServer: false,
            timeout: 15_000,
            env: { MOCK_PORT: '18100' },
        },
        {
            command: 'node tests-e2e/php-pool.mjs',
            url: MAIN_URL,
            reuseExistingServer: false,
            timeout: 60_000,
            env: {
                ...sharedDbEnv,
                APP_URL: MAIN_URL,
                SESSION_IDLE_SECONDS: '0',
                LISTEN_PORT: '18000',
                BASE_WORKER_PORT: '18010',
                WORKERS: '4',
            },
        },
        {
            command: 'node tests-e2e/php-pool.mjs',
            url: IDLE_URL,
            reuseExistingServer: false,
            timeout: 60_000,
            env: {
                ...sharedDbEnv,
                APP_URL: IDLE_URL,
                SESSION_IDLE_SECONDS: '3',
                LISTEN_PORT: '18002',
                BASE_WORKER_PORT: '18020',
                WORKERS: '2',
            },
        },
    ],
});
