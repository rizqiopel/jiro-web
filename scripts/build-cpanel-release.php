<?php

declare(strict_types=1);

/**
 * Packages Jiro Web into a cPanel / shared-hosting release ZIP without
 * node_modules, .git, local .env, SQLite dev databases, or test suites.
 *
 * Usage:
 *   php scripts/build-cpanel-release.php [--skip-build] [--include-vendor] [--output=path/to/release.zip]
 */
$root = dirname(__DIR__);
$args = array_slice($argv, 1);

$skipBuild = in_array('--skip-build', $args, true);
$includeVendor = in_array('--include-vendor', $args, true);
$customOutput = null;

foreach ($args as $arg) {
    if (str_starts_with($arg, '--output=')) {
        $customOutput = substr($arg, strlen('--output='));
    }
}

if (! class_exists(ZipArchive::class)) {
    fwrite(STDERR, "Error: PHP zip extension (ZipArchive) is required.\n");
    exit(1);
}

if (! $skipBuild) {
    fwrite(STDOUT, "Building production assets via npm run build...\n");
    $buildExit = 0;
    passthru('npm run build', $buildExit);
    if ($buildExit !== 0) {
        fwrite(STDERR, "Error: npm run build failed with exit code {$buildExit}.\n");
        exit($buildExit);
    }
}

if (! is_file($root.'/public/build/manifest.json')) {
    fwrite(STDERR, "Error: public/build/manifest.json is missing. Run npm run build first.\n");
    exit(1);
}

$releasesDir = $root.'/storage/releases';
if ($customOutput === null && ! is_dir($releasesDir)) {
    mkdir($releasesDir, 0755, true);
}

$outputPath = $customOutput !== null
    ? $customOutput
    : $releasesDir.'/jiro-web-cpanel-'.date('Ymd-His').'.zip';

$outputDir = dirname($outputPath);
if (! is_dir($outputDir)) {
    mkdir($outputDir, 0755, true);
}

$excludedTopLevel = [
    '.git',
    '.github',
    '.phpunit.cache',
    '.vscode',
    '.idea',
    'node_modules',
    'tests',
    'referensi',
];

if (! $includeVendor) {
    $excludedTopLevel[] = 'vendor';
}

$excludedExact = [
    '.env',
    '.env.backup',
    'public/hot',
    'public/storage',
    'public/fonts-manifest.dev.json',
    'AGENTS.md',
    'CLAUDE.md',
    'boost.json',
];

$excludedPrefixes = [
    'storage/logs/',
    'storage/releases/',
    'storage/framework/cache/data/',
    'storage/framework/sessions/',
    'storage/framework/testing/',
    'storage/framework/views/',
    'public/uploads/',
];

$zip = new ZipArchive;
if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Error: Could not open {$outputPath} for writing.\n");
    exit(1);
}

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST,
);

$addedFiles = 0;

/** @var SplFileInfo $file */
foreach ($iterator as $file) {
    $fullPath = $file->getPathname();
    $relative = str_replace('\\', '/', substr($fullPath, strlen($root) + 1));

    $topSegment = explode('/', $relative, 2)[0];
    if (in_array($topSegment, $excludedTopLevel, true)) {
        continue;
    }

    if (in_array($relative, $excludedExact, true)) {
        continue;
    }

    if (preg_match('#^database/.*\.sqlite#i', $relative) === 1) {
        continue;
    }

    if (str_starts_with($relative, '.env.') && $relative !== '.env.example') {
        continue;
    }

    $skip = false;
    foreach ($excludedPrefixes as $prefix) {
        if (str_starts_with($relative, $prefix)) {
            $skip = true;
            break;
        }
    }
    if ($skip) {
        continue;
    }

    if ($file->isDir()) {
        $zip->addEmptyDir($relative);
    } elseif ($file->isFile()) {
        $zip->addFile($fullPath, $relative);
        $addedFiles++;
    }
}

foreach ([
    'public/uploads',
    'storage/framework/cache/data',
    'storage/framework/sessions',
    'storage/framework/views',
    'storage/logs',
] as $requiredDir) {
    $zip->addEmptyDir($requiredDir);
}

$deployGuide = implode("\n", [
    'Jiro Web: cPanel / Shared Hosting Deployment Guide',
    '===================================================',
    '',
    '1. Extract this archive into a private folder outside public_html (e.g. /home/USER/jiro-web).',
    '2. Point your domain document root to /home/USER/jiro-web/public (recommended), OR copy the contents',
    '   of public/ into public_html/ and update paths in public_html/index.php to point to ../jiro-web.',
    '3. Copy .env.example to .env and configure:',
    '   - APP_ENV=production, APP_DEBUG=false, APP_URL=https://yourdomain.tld',
    '   - JIRO_PRESET=blog (or madrasah)',
    '   - DB_CONNECTION=mysql (or mariadb), DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD',
    '   - MAIL_* settings for email verification and password reset',
    '4. If this ZIP was built without --include-vendor, install production PHP packages on the server:',
    '   composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction',
    '5. Run initial setup commands once:',
    '   php artisan key:generate --force',
    '   php artisan migrate --force --no-interaction',
    '   php artisan db:seed --class=RolesAndPermissionsSeeder --force --no-interaction',
    '   php artisan jiro:create-admin',
    '   php artisan config:cache && php artisan route:cache && php artisan view:cache',
    '6. Media uploads are stored directly in public/uploads without requiring PHP symlink().',
    '   Ensure public/uploads, storage/, and bootstrap/cache/ are writable by the web server user.',
    '',
]);

$zip->addFromString('DEPLOY-CPANEL.txt', $deployGuide);
$zip->close();

$sizeMb = round((filesize($outputPath) ?: 0) / (1024 * 1024), 2);
fwrite(STDOUT, "Created cPanel release package: {$outputPath} ({$addedFiles} files, {$sizeMb} MB)\n");
