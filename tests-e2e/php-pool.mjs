import fs from 'node:fs';
import http from 'node:http';
import net from 'node:net';
import path from 'node:path';
import { spawn } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');
const publicDir = path.join(rootDir, 'public');
const routerScript = path.join(
    rootDir,
    'vendor',
    'laravel',
    'framework',
    'src',
    'Illuminate',
    'Foundation',
    'resources',
    'server.php'
);

const LISTEN_PORT = Number(process.env.LISTEN_PORT || 18000);
const BASE_WORKER_PORT = Number(process.env.BASE_WORKER_PORT || 18010);
const WORKERS = Number(process.env.WORKERS || 4);
const PHP_BIN = process.env.PHP_BIN || 'D:\\php-8.4.27-1-Win32-vs17-x64\\php.exe';

const MIME_TYPES = {
    '.js': 'application/javascript; charset=utf-8',
    '.mjs': 'application/javascript; charset=utf-8',
    '.css': 'text/css; charset=utf-8',
    '.svg': 'image/svg+xml',
    '.png': 'image/png',
    '.jpg': 'image/jpeg',
    '.jpeg': 'image/jpeg',
    '.webp': 'image/webp',
    '.gif': 'image/gif',
    '.ico': 'image/x-icon',
    '.woff2': 'font/woff2',
    '.woff': 'font/woff',
    '.json': 'application/json',
    '.map': 'application/json',
    '.pdf': 'application/pdf',
};

const children = [];
const workerPorts = [];

function cleanup() {
    for (const child of children) {
        if (!child.killed) {
            try {
                child.kill();
            } catch {
                // ignore
            }
        }
    }
}

process.on('SIGINT', () => {
    cleanup();
    process.exit(0);
});
process.on('SIGTERM', () => {
    cleanup();
    process.exit(0);
});
process.on('exit', cleanup);

function waitForPort(port, timeoutMs = 20000) {
    const start = Date.now();
    return new Promise((resolve, reject) => {
        const tryConnect = () => {
            const socket = net.createConnection({ host: '127.0.0.1', port });
            socket.once('connect', () => {
                socket.end();
                resolve();
            });
            socket.once('error', () => {
                socket.destroy();
                if (Date.now() - start > timeoutMs) {
                    reject(new Error(`Worker on port ${port} did not become ready in time`));
                } else {
                    setTimeout(tryConnect, 100);
                }
            });
        };
        tryConnect();
    });
}

for (let i = 0; i < WORKERS; i++) {
    const port = BASE_WORKER_PORT + i;
    workerPorts.push(port);
    const child = spawn(
        PHP_BIN,
        ['-S', `127.0.0.1:${port}`, routerScript],
        {
            cwd: publicDir,
            env: process.env,
            stdio: 'ignore',
        }
    );
    children.push(child);
}

await Promise.all(workerPorts.map((port) => waitForPort(port)));

function tryServeStatic(req, res) {
    if (req.method !== 'GET' && req.method !== 'HEAD') {
        return false;
    }
    let pathname;
    try {
        pathname = decodeURIComponent(new URL(req.url || '/', 'http://127.0.0.1').pathname);
    } catch {
        return false;
    }
    if (!pathname || pathname === '/') {
        return false;
    }

    const relPath = pathname.replace(/^\/+/, '');
    if (!relPath) {
        return false;
    }

    const resolved = path.resolve(publicDir, relPath);
    if (!resolved.startsWith(publicDir + path.sep)) {
        return false;
    }
    if (path.extname(resolved).toLowerCase() === '.php') {
        return false;
    }

    let stat;
    try {
        stat = fs.statSync(resolved);
    } catch {
        return false;
    }
    if (!stat.isFile()) {
        return false;
    }

    const ext = path.extname(resolved).toLowerCase();
    const contentType = MIME_TYPES[ext] || 'application/octet-stream';
    res.writeHead(200, {
        'Content-Type': contentType,
        'Content-Length': stat.size,
        'Cache-Control': 'no-cache',
    });

    if (req.method === 'HEAD') {
        res.end();
        return true;
    }

    const stream = fs.createReadStream(resolved);
    stream.on('error', (err) => {
        console.error(`[php-pool:${LISTEN_PORT}] static read error (${pathname}): ${err.message}`);
        if (!res.headersSent) {
            res.writeHead(500, { 'Content-Type': 'text/plain' });
        }
        res.end('Static file read error');
    });
    stream.pipe(res);
    return true;
}

let cursor = 0;
const server = http.createServer((req, res) => {
    if (tryServeStatic(req, res)) {
        return;
    }

    const targetPort = workerPorts[cursor % workerPorts.length];
    cursor = (cursor + 1) % workerPorts.length;

    const headers = { ...req.headers, connection: 'close' };
    delete headers['keep-alive'];

    const proxyReq = http.request(
        {
            hostname: '127.0.0.1',
            port: targetPort,
            path: req.url,
            method: req.method,
            headers,
            agent: false,
            timeout: 30_000,
        },
        (proxyRes) => {
            res.writeHead(proxyRes.statusCode || 502, proxyRes.headers);
            proxyRes.pipe(res, { end: true });
        }
    );

    proxyReq.on('timeout', () => {
        proxyReq.destroy(new Error(`Backend PHP timeout (${req.method} ${req.url} -> :${targetPort})`));
    });

    res.on('close', () => {
        if (!res.writableEnded) {
            proxyReq.destroy();
        }
    });

    proxyReq.on('error', (err) => {
        console.error(`[php-pool:${LISTEN_PORT}] proxy error (${req.method} ${req.url} -> :${targetPort}): ${err.message}`);
        if (!res.headersSent) {
            res.writeHead(502, { 'Content-Type': 'text/plain' });
        }
        if (!res.writableEnded) {
            res.end(`Bad Gateway: ${err.message}`);
        }
    });

    req.pipe(proxyReq, { end: true });
});

server.listen(LISTEN_PORT, '127.0.0.1');
