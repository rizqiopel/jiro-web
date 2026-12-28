#!/usr/bin/env node
/**
 * Dependency-free HTTP smoke check for the Jiro Web guest surface.
 *
 * Usage:
 *   php artisan serve --host=127.0.0.1 --port=8010
 *   node tests/Browser/guest-smoke.mjs http://127.0.0.1:8010
 *
 * Only public endpoints are requested, so no account, cookie, or database
 * fixture is needed. Run it against a throwaway server, never production.
 */

const baseUrl = (
    process.argv[2] ??
    process.env.JIRO_BASE_URL ??
    'http://127.0.0.1:8000'
).replace(/\/+$/, '');

const checks = [
    {
        name: 'public Blade homepage renders without Inertia bundle',
        path: '/',
        status: 200,
        bodyIncludes: ['id="main-content"', 'data-preset="'],
    },
    {
        name: 'admin root redirects to admin dashboard',
        path: '/admin',
        status: 302,
        locationIncludes: '/admin/dashboard',
    },
    {
        name: 'admin login page renders the sign-in form',
        path: '/admin/login',
        status: 200,
        // Inertia renders client-side, so assert the page payload instead of form markup.
        bodyIncludes: ['data-page="app"', '"component":"auth\\/login"'],
    },
    {
        name: 'health endpoint responds',
        path: '/up',
        status: 200,
    },
    {
        name: 'dashboard redirects guests to admin login',
        path: '/admin/dashboard',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'public articles archive renders Blade SSR',
        path: '/blog',
        status: 200,
        bodyIncludes: ['id="main-content"', 'application/ld+json'],
    },
    {
        name: 'robots.txt exposes crawler and sitemap rules',
        path: '/robots.txt',
        status: 200,
        bodyIncludes: ['User-agent: GPTBot', 'Sitemap:'],
    },
    {
        name: 'live XML sitemap renders valid urlset',
        path: '/sitemap-live.xml',
        status: 200,
        bodyIncludes: ['<urlset', '/blog</loc>'],
    },
    {
        name: 'llms.txt renders Markdown index for AI engines',
        path: '/llms.txt',
        status: 200,
        bodyIncludes: ['/llms-full.txt'],
    },
    {
        name: 'llms-full.txt renders full Markdown corpus',
        path: '/llms-full.txt',
        status: 200,
        bodyIncludes: ['Canonical Home:'],
    },
    {
        name: 'PWA web app manifest renders valid standalone JSON',
        path: '/manifest.webmanifest',
        status: 200,
        bodyIncludes: ['"display": "standalone"'],
    },
    {
        name: 'modular theme stylesheet responds with CSS',
        path: '/theme-assets/minimal-read/theme.css',
        status: 200,
        bodyIncludes: ['.pub-mr-stream'],
    },
    {
        name: 'themes manager redirects guests to admin login',
        path: '/admin/themes',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'SEO console redirects guests to admin login',
        path: '/admin/seo',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'AI Content Studio redirects guests to admin login',
        path: '/admin/ai-studio',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'posts redirects guests to admin login',
        path: '/admin/posts',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'pages redirects guests to admin login',
        path: '/admin/pages',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'media library redirects guests to admin login',
        path: '/admin/media',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'users redirects guests to admin login',
        path: '/admin/users',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'roles redirects guests to admin login',
        path: '/admin/roles',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'activity log redirects guests to admin login',
        path: '/admin/activity-log',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'application settings redirects guests to admin login',
        path: '/admin/application-settings',
        status: 302,
        locationIncludes: '/admin/login',
    },
    {
        name: 'closed registration returns 404',
        path: '/admin/register',
        status: 404,
    },
    {
        name: 'unknown public route returns 404 Blade error with noindex',
        path: '/this-page-does-not-exist',
        status: 404,
        bodyIncludes: ['noindex, nofollow'],
    },
];

let failures = 0;

for (const check of checks) {
    const url = `${baseUrl}${check.path}`;

    try {
        const response = await fetch(url, {
            redirect: 'manual',
            headers: { Accept: 'text/html,application/xhtml+xml' },
        });
        const body = check.bodyIncludes ? await response.text() : '';
        const problems = [];

        if (response.status !== check.status) {
            problems.push(
                `expected HTTP ${check.status}, received ${response.status}`,
            );
        }

        if (
            check.locationIncludes &&
            !(response.headers.get('location') ?? '').includes(
                check.locationIncludes,
            )
        ) {
            problems.push(
                `expected Location to contain "${check.locationIncludes}", received "${response.headers.get('location') ?? ''}"`,
            );
        }

        for (const needle of check.bodyIncludes ?? []) {
            if (!body.includes(needle)) {
                problems.push(`response body is missing ${needle}`);
            }
        }

        if (problems.length > 0) {
            failures++;
            console.log(`FAIL ${check.name} (${check.path})`);
            for (const problem of problems) {
                console.log(`     - ${problem}`);
            }
        } else {
            console.log(`PASS ${check.name} (${check.path})`);
        }
    } catch (error) {
        failures++;
        console.log(`FAIL ${check.name} (${check.path})`);
        console.log(`     - request failed: ${error.message}`);
        console.log(`     - is the application server running at ${baseUrl}?`);
    }
}

console.log(
    failures === 0
        ? '\nAll guest smoke checks passed.'
        : `\n${failures} guest smoke check(s) failed.`,
);

process.exitCode = failures === 0 ? 0 : 1;
