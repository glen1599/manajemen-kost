#!/usr/bin/env node
/**
 * Mengambil screenshot halaman utama aplikasi (desktop & HP) untuk README.
 *
 * Tanpa dependensi tambahan: memakai Chrome/Brave/Edge yang sudah terpasang dalam
 * mode headless (profil sementara) dan Chrome DevTools Protocol lewat WebSocket bawaan Node.
 *
 * Pemakaian:
 *   php artisan migrate:fresh --seed     # data demo
 *   php artisan serve                    # di terminal lain
 *   node docs/screenshots/ambil-screenshot.mjs [http://127.0.0.1:8000]
 *
 * Variabel opsional: BROWSER_PATH (lokasi Chrome/Brave/Edge), OUT_DIR.
 */
import { spawn } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const BASE = (process.argv[2] ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
const OUT_DIR = process.env.OUT_DIR ?? dirname(fileURLToPath(import.meta.url));
const PORT = 9333;

const ACCOUNTS = {
    admin: { email: 'admin@kost.test', password: 'password' },
    penyewa: { email: 'penyewa@kost.test', password: 'password' },
};

const DESKTOP = { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false };
const PHONE = { width: 390, height: 844, deviceScaleFactor: 2, mobile: true };

/** Daftar screenshot. `as` = akun yang dipakai, `open` = klik tautan pertama yang cocok setelah halaman dimuat. */
const SHOTS = [
    { name: 'beranda-desktop', path: '/', device: DESKTOP, fullPage: true },
    { name: 'beranda-hp', path: '/', device: PHONE },
    { name: 'detail-kamar-desktop', path: '/kamar/K03', device: DESKTOP },
    { name: 'booking-hp', path: '/booking?kamar=K03', device: PHONE },
    { name: 'dashboard-desktop', path: '/admin', device: DESKTOP, as: 'admin', fullPage: true },
    { name: 'dashboard-hp', path: '/admin', device: PHONE, as: 'admin' },
    { name: 'tagihan-desktop', path: '/admin/tagihan', device: DESKTOP, as: 'admin' },
    { name: 'verifikasi-pembayaran-desktop', path: '/admin/tagihan?status=verifikasi', open: 'a[href*="/admin/tagihan/INV-"]', device: DESKTOP, as: 'admin' },
    { name: 'laporan-keuangan-desktop', path: '/admin/laporan', device: DESKTOP, as: 'admin', fullPage: true },
    { name: 'portal-penyewa-hp', path: '/penyewa', device: PHONE, as: 'penyewa' },
    { name: 'tagihan-penyewa-hp', path: '/penyewa/tagihan', open: 'a[href*="/penyewa/tagihan/INV-"]', device: PHONE, as: 'penyewa', fullPage: true },
    { name: 'keluhan-penyewa-hp', path: '/penyewa/keluhan', open: 'a[href*="/penyewa/keluhan/"]', device: PHONE, as: 'penyewa' },
];

function findBrowser() {
    const candidates = [
        process.env.BROWSER_PATH,
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        '/Applications/Brave Browser.app/Contents/MacOS/Brave Browser',
        '/Applications/Microsoft Edge.app/Contents/MacOS/Microsoft Edge',
        '/usr/bin/google-chrome',
        '/usr/bin/chromium',
        '/usr/bin/chromium-browser',
    ].filter(Boolean);

    const found = candidates.find((path) => existsSync(path));
    if (!found) {
        throw new Error('Chrome/Brave/Edge tidak ditemukan. Isi BROWSER_PATH dengan lokasi browser berbasis Chromium.');
    }
    return found;
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

async function waitForDevtools() {
    for (let i = 0; i < 50; i++) {
        try {
            const response = await fetch(`http://127.0.0.1:${PORT}/json/version`);
            if (response.ok) return;
        } catch {
            // browser belum siap
        }
        await sleep(200);
    }
    throw new Error('Browser headless tidak merespons.');
}

/** Koneksi CDP minimal ke satu tab. */
class Page {
    constructor(socket) {
        this.socket = socket;
        this.nextId = 1;
        this.pending = new Map();
        this.listeners = new Map();
        socket.addEventListener('message', (event) => {
            const message = JSON.parse(event.data);
            if (message.id && this.pending.has(message.id)) {
                const { resolve, reject } = this.pending.get(message.id);
                this.pending.delete(message.id);
                message.error ? reject(new Error(message.error.message)) : resolve(message.result);
            } else if (message.method && this.listeners.has(message.method)) {
                this.listeners.get(message.method).forEach((callback) => callback(message.params));
                this.listeners.delete(message.method);
            }
        });
    }

    static async open() {
        const response = await fetch(`http://127.0.0.1:${PORT}/json/new?about:blank`, { method: 'PUT' });
        const { webSocketDebuggerUrl } = await response.json();
        const socket = new WebSocket(webSocketDebuggerUrl);
        await new Promise((resolve, reject) => {
            socket.addEventListener('open', resolve, { once: true });
            socket.addEventListener('error', reject, { once: true });
        });
        const page = new Page(socket);
        await page.send('Page.enable');
        await page.send('Runtime.enable');
        // Grafik tanpa animasi agar tertangkap utuh.
        await page.send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
        return page;
    }

    send(method, params = {}) {
        const id = this.nextId++;
        this.socket.send(JSON.stringify({ id, method, params }));
        return new Promise((resolve, reject) => this.pending.set(id, { resolve, reject }));
    }

    once(method) {
        return new Promise((resolve) => {
            const callbacks = this.listeners.get(method) ?? [];
            callbacks.push(resolve);
            this.listeners.set(method, callbacks);
        });
    }

    async evaluate(expression) {
        const { result } = await this.send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
        return result.value;
    }

    async goto(url) {
        const loaded = this.once('Page.loadEventFired');
        await this.send('Page.navigate', { url });
        await loaded;
        await this.evaluate('document.fonts.ready.then(() => true)');
        await sleep(600);
    }

    /** Menjalankan aksi yang memicu pindah halaman (submit form, klik tautan) lalu menunggu halaman baru. */
    async navigateBy(expression) {
        const loaded = this.once('Page.loadEventFired');
        await this.evaluate(expression);
        await loaded;
        await sleep(600);
    }

    async setDevice(device) {
        await this.send('Emulation.setDeviceMetricsOverride', device);
        await this.send('Emulation.setUserAgentOverride', {
            userAgent: device.mobile
                ? 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36'
                : 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36',
        });
    }

    async screenshot(file, device, fullPage) {
        if (!fullPage) {
            const { data } = await this.send('Page.captureScreenshot', { format: 'png' });
            writeFileSync(file, Buffer.from(data, 'base64'));
            return;
        }

        // Halaman penuh: perbesar viewport setinggi konten agar elemen tetap (bar menu bawah) tetap di bawah.
        const { cssContentSize } = await this.send('Page.getLayoutMetrics');
        const height = Math.min(Math.ceil(cssContentSize.height), 6000);
        await this.send('Emulation.setDeviceMetricsOverride', { ...device, height });
        await sleep(500);
        const { data } = await this.send('Page.captureScreenshot', { format: 'png' });
        writeFileSync(file, Buffer.from(data, 'base64'));
        await this.send('Emulation.setDeviceMetricsOverride', device);
    }
}

async function login(page, account) {
    await page.goto(`${BASE}/masuk`);
    await page.navigateBy(`
        document.querySelector('#email').value = ${JSON.stringify(account.email)};
        document.querySelector('#password').value = ${JSON.stringify(account.password)};
        document.querySelector('form[action$="/masuk"]').submit();
    `);
}

async function logout(page) {
    const hasForm = await page.evaluate(`!!document.querySelector('form[action$="/keluar"]')`);
    if (hasForm) {
        await page.navigateBy(`document.querySelector('form[action$="/keluar"]').submit()`);
    }
}

async function main() {
    const profile = mkdtempSync(join(tmpdir(), 'kost-screenshot-'));
    const browser = spawn(findBrowser(), [
        '--headless=new',
        `--remote-debugging-port=${PORT}`,
        `--user-data-dir=${profile}`,
        '--no-first-run',
        '--no-default-browser-check',
        '--hide-scrollbars',
        '--lang=id-ID',
    ], { stdio: 'ignore' });

    try {
        await waitForDevtools();
        const page = await Page.open();
        mkdirSync(OUT_DIR, { recursive: true });
        let currentAccount = null;

        for (const shot of SHOTS) {
            await page.setDevice(shot.device);

            if ((shot.as ?? null) !== currentAccount) {
                if (currentAccount) await logout(page);
                if (shot.as) await login(page, ACCOUNTS[shot.as]);
                currentAccount = shot.as ?? null;
            }

            await page.goto(BASE + shot.path);
            if (shot.open) {
                await page.navigateBy(`document.querySelector(${JSON.stringify(shot.open)}).click()`);
            }

            const file = join(OUT_DIR, `${shot.name}.png`);
            await page.screenshot(file, shot.device, shot.fullPage ?? false);
            console.log(`✓ ${shot.name}.png`);
        }
    } finally {
        browser.kill();
        await sleep(300);
        rmSync(profile, { recursive: true, force: true });
    }
}

main().catch((error) => {
    console.error('Gagal mengambil screenshot:', error.message);
    process.exit(1);
});
