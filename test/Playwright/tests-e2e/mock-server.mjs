import crypto from 'node:crypto';
import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '../../..');

const PORT = Number(process.env.MOCK_PORT || 18100);
const BASE_URL = `http://127.0.0.1:${PORT}`;
const OIDC_ISSUER = `${BASE_URL}/oidc`;
const OIDC_CLIENT_ID = 'klien-uji';

const privateKeyPem = fs.readFileSync(path.join(rootDir, 'test', 'Laravel', 'tests', 'Fixtures', 'oidc', 'kunci-uji-1.pem'), 'utf8');
const publicKeyObj = crypto.createPublicKey(privateKeyPem);
const jwkRaw = publicKeyObj.export({ format: 'jwk' });
const jwk = { ...jwkRaw, use: 'sig', alg: 'RS256', kid: 'kunci-1' };

const ruangApiFixture = JSON.parse(
    fs.readFileSync(path.join(rootDir, 'test', 'Laravel', 'tests', 'Fixtures', 'ruangapi', 'author-6891719.json'), 'utf8'),
);

const mode = {
    cis: 'ok',
    oidc: 'ok',
    oidcPersona: 'dosen', // 'dosen' | 'non_dosen'
    sinta: 'ok',
    scopus: 'ok',
};

const authCodes = new Map();
const accessTokens = new Map();
let seq = 0;

function base64url(input) {
    return Buffer.from(input).toString('base64url');
}

function signJwt(payload) {
    const header = { alg: 'RS256', typ: 'JWT', kid: 'kunci-1' };
    const encodedHeader = base64url(JSON.stringify(header));
    const encodedPayload = base64url(JSON.stringify(payload));
    const signingInput = `${encodedHeader}.${encodedPayload}`;
    const signer = crypto.createSign('RSA-SHA256');
    signer.update(signingInput);
    const sig = signer.sign(privateKeyPem).toString('base64url');
    return `${signingInput}.${sig}`;
}

function json(res, status, data) {
    res.writeHead(status, { 'Content-Type': 'application/json; charset=utf-8' });
    res.end(JSON.stringify(data));
}

function readBody(req) {
    return new Promise((resolve) => {
        const chunks = [];
        req.on('data', (c) => chunks.push(c));
        req.on('end', () => resolve(Buffer.concat(chunks).toString('utf8')));
    });
}

const server = http.createServer(async (req, res) => {
    const u = new URL(req.url || '/', BASE_URL);
    const pathname = u.pathname;

    if (pathname === '/health') {
        return json(res, 200, { ok: true, mode });
    }

    if (pathname === '/__mock/mode') {
        if (req.method === 'POST') {
            const raw = await readBody(req);
            try {
                Object.assign(mode, JSON.parse(raw || '{}'));
            } catch {
                return json(res, 400, { error: 'Invalid JSON' });
            }
        }
        return json(res, 200, { ok: true, mode });
    }

    if (pathname === '/__mock/reset') {
        mode.cis = 'ok';
        mode.oidc = 'ok';
        mode.oidcPersona = 'dosen';
        mode.sinta = 'ok';
        mode.scopus = 'ok';
        authCodes.clear();
        accessTokens.clear();
        return json(res, 200, { ok: true, mode });
    }

    // ---------- OIDC (SDI IT Del Mock) ----------
    if (pathname === '/oidc/.well-known/openid-configuration') {
        if (mode.oidc === '500') {
            return json(res, 500, { error: 'Mock OIDC unavailable' });
        }
        return json(res, 200, {
            issuer: OIDC_ISSUER,
            authorization_endpoint: `${OIDC_ISSUER}/authorize`,
            token_endpoint: `${OIDC_ISSUER}/token`,
            userinfo_endpoint: `${OIDC_ISSUER}/userinfo`,
            jwks_uri: `${OIDC_ISSUER}/jwks`,
        });
    }

    if (pathname === '/oidc/jwks') {
        return json(res, 200, { keys: [jwk] });
    }

    if (pathname === '/oidc/authorize') {
        const redirectUri = u.searchParams.get('redirect_uri') || '';
        const state = u.searchParams.get('state') || '';
        const nonce = u.searchParams.get('nonce') || '';

        if (mode.oidc === '500') {
            res.writeHead(500, { 'Content-Type': 'text/plain; charset=utf-8' });
            res.end('Mock OIDC Server Error');
            return;
        }
        if (mode.oidc === 'cancel') {
            const back = new URL(redirectUri);
            back.searchParams.set('error', 'access_denied');
            back.searchParams.set('state', state);
            res.writeHead(302, { Location: back.toString() });
            res.end();
            return;
        }

        const persona = mode.oidcPersona === 'non_dosen'
            ? {
                sub: 'sub-mhs-oidc-uji',
                email: 'mhs.oidc@students.del.ac.id',
                name: 'Mahasiswa Uji OIDC',
                groups: ['Mahasiswa'],
            }
            : {
                sub: 'sub-dosen-oidc-uji',
                email: 'dosen.oidc@del.ac.id',
                name: 'Dosen OIDC Uji',
                groups: ['Dosen'],
            };

        const code = `kode_${++seq}_${crypto.randomBytes(4).toString('hex')}`;
        authCodes.set(code, { nonce, persona });

        const back = new URL(redirectUri);
        back.searchParams.set('code', code);
        back.searchParams.set('state', state);
        res.writeHead(302, { Location: back.toString() });
        res.end();
        return;
    }

    if (pathname === '/oidc/token' && req.method === 'POST') {
        if (mode.oidc === '500') {
            return json(res, 500, { error: 'server_error' });
        }
        const raw = await readBody(req);
        const params = new URLSearchParams(raw);
        const code = params.get('code') || '';
        const saved = authCodes.get(code);
        authCodes.delete(code);
        if (!saved) {
            return json(res, 400, { error: 'invalid_grant' });
        }
        const nowSec = Math.floor(Date.now() / 1000);
        const idToken = signJwt({
            iss: OIDC_ISSUER,
            aud: OIDC_CLIENT_ID,
            sub: saved.persona.sub,
            nonce: saved.nonce,
            email: saved.persona.email,
            email_verified: true,
            name: saved.persona.name,
            groups: saved.persona.groups,
            iat: nowSec,
            exp: nowSec + 300,
        });
        const accessToken = `tok_${++seq}`;
        accessTokens.set(accessToken, saved.persona);
        return json(res, 200, { id_token: idToken, access_token: accessToken, token_type: 'Bearer' });
    }

    if (pathname === '/oidc/userinfo') {
        const auth = req.headers.authorization || '';
        const tok = auth.replace(/^Bearer\s+/i, '').trim();
        const persona = accessTokens.get(tok) || {
            sub: 'sub-dosen-oidc-uji',
            email: 'dosen.oidc@del.ac.id',
            email_verified: true,
            name: 'Dosen OIDC Uji',
            groups: ['Dosen'],
        };
        return json(res, 200, { ...persona, email_verified: true });
    }

    // ---------- RuangAPI SINTA ----------
    if (pathname.startsWith('/ruangapi/author/')) {
        const sintaId = decodeURIComponent(pathname.slice('/ruangapi/author/'.length));
        if (mode.sinta === '500') {
            return json(res, 500, { status: 'error', message: 'RuangAPI down' });
        }
        if (sintaId === '9999999' || sintaId === 'invalid') {
            return json(res, 404, { status: 'not_found', message: 'Author not found' });
        }
        const copy = structuredClone(ruangApiFixture);
        copy.data.authorId = sintaId;
        copy.data.affiliationId = '614';
        copy.data.departmentName = 'S1 - Informatika';
        return json(res, 200, copy);
    }

    // ---------- Legacy SINTA HTML ----------
    if (pathname.startsWith('/sinta/authors/profile/')) {
        if (mode.sinta === '500') {
            res.writeHead(500, { 'Content-Type': 'text/html; charset=utf-8' });
            res.end('<html><body>SINTA Unavailable</body></html>');
            return;
        }
        const sintaId = decodeURIComponent(pathname.slice('/sinta/authors/profile/'.length));
        if (sintaId === '9999999') {
            res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
            res.end('<html><body>Halaman tidak ditemukan</body></html>');
            return;
        }
        res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
        res.end(`<div class='pr-num'>1.706</div><div class='pr-txt'>SINTA Score Overall</div>
            <div class='pr-num'>412</div><div class='pr-txt'>SINTA Score 3Yr</div>
            <table><tr><td>Article</td><td>12</td><td>45</td><td>2</td></tr>
            <tr><td>Citation</td><td>88</td><td>310</td><td>5</td></tr>
            <tr><td>H-Index</td><td>5</td><td>9</td><td>1</td></tr>
            <tr><td>i10-Index</td><td>2</td><td>7</td><td>0</td></tr></table>`);
        return;
    }

    // ---------- Scopus ----------
    if (pathname.startsWith('/scopus/content/author/')) {
        if (mode.scopus === '500') {
            return json(res, 500, { error: 'Scopus down' });
        }
        return json(res, 200, {
            'author-retrieval-response': [{
                '@status': 'found',
                'h-index': '6',
                coredata: { 'document-count': '14', 'citation-count': '120' },
            }],
        });
    }

    if (pathname.startsWith('/scopus/content/search/')) {
        if (mode.scopus === '500') {
            return json(res, 500, { error: 'Scopus down' });
        }
        return json(res, 200, {
            'search-results': {
                entry: [{
                    eid: '2-s2.0-85000000001',
                    'dc:title': 'Deteksi Banjir dengan Deep Learning',
                    'prism:publicationName': 'IEEE Access',
                    'prism:coverDate': '2026-05-01',
                    'prism:aggregationType': 'Journal',
                    'prism:doi': '10.1109/ACCESS.2026.123456',
                    'prism:issn': '21693536',
                    'prism:volume': '14',
                    'citedby-count': '3',
                    link: [{ '@ref': 'scopus', '@href': 'https://www.scopus.com/record/x' }],
                }],
            },
        });
    }

    // ---------- CIS / UsersService ----------
    if (pathname === '/cis/api/v1/users') {
        if (mode.cis === '500') {
            return json(res, 500, { status: 'error', message: 'CIS sedang gangguan (500).' });
        }
        return json(res, 200, {
            status: 'success',
            message: 'OK',
            data: {
                users: [
                    {
                        id: 'cis-dosen-1',
                        name: 'Dosen Uji 01',
                        email: 'dosen01@uji.test',
                        alias: 'Dosen',
                        nidn: '0101000001',
                    },
                    {
                        id: 'cis-dosen-baru',
                        name: 'Dr. Budi Santoso CIS',
                        email: 'budi.cis@del.ac.id',
                        alias: 'Dosen',
                        nidn: '0199887766',
                    },
                ],
            },
        });
    }

    if (pathname === '/cis/api/v1/users/mahasiswa') {
        if (mode.cis === '500') {
            return json(res, 500, { status: 'error', message: 'CIS sedang gangguan (500).' });
        }
        const page = Number(u.searchParams.get('page') || '1');
        if (page > 1) {
            return json(res, 200, { status: 'success', data: { users: [] } });
        }
        return json(res, 200, {
            status: 'success',
            message: 'OK',
            data: {
                users: [
                    { id: 'cis-mhs-1', nim: '11S21002', name: 'Mahasiswa Siakad Diperbarui', angkatan: 2021, alias: 'Mahasiswa' },
                    { id: 'cis-mhs-2', nim: '11S24099', name: 'Mahasiswa Baru Dari SIAKAD', angkatan: 2024, alias: 'Mahasiswa' },
                ],
            },
        });
    }

    json(res, 404, { error: 'Not mocked: ' + pathname });
});

server.listen(PORT, '127.0.0.1', () => {
    console.log(`Mock integration server listening on ${BASE_URL}`);
});
