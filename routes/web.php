<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AiStudioController;
use App\Http\Controllers\Api\CmsImageController;
use App\Http\Controllers\ApplicationSettingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Madrasah\MadrasahAdmissionController;
use App\Http\Controllers\Madrasah\MadrasahAlbumController;
use App\Http\Controllers\Madrasah\MadrasahAnnouncementEventController;
use App\Http\Controllers\Madrasah\MadrasahDonationController;
use App\Http\Controllers\Madrasah\MadrasahStaffController;
use App\Http\Controllers\Madrasah\MadrasahUnitController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\Public\DiscoveryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\MadrasahController as PublicMadrasahController;
use App\Http\Controllers\Public\PageController as PublicPageController;
use App\Http\Controllers\Public\PostController as PublicPostController;
use App\Http\Controllers\Public\TaxonomyController as PublicTaxonomyController;
use App\Http\Controllers\Public\ThemeAssetController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteSettingsController;
use App\Http\Controllers\TaxonomyController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('robots.txt', [DiscoveryController::class, 'robots'])->name('public.robots');
Route::get('sitemap.xml', [DiscoveryController::class, 'sitemap'])->name('public.sitemap');
Route::get('sitemap-live.xml', [DiscoveryController::class, 'sitemap'])->name('public.sitemap.live');
Route::get('llms.txt', [DiscoveryController::class, 'llmsIndex'])->name('public.llms.txt');
Route::get('llms-full.txt', [DiscoveryController::class, 'llmsFull'])->name('public.llms.full');
Route::get('manifest.webmanifest', [DiscoveryController::class, 'manifest'])->name('public.manifest');
Route::get('{key}.txt', [DiscoveryController::class, 'indexNowVerification'])
    ->where('key', '[a-zA-Z0-9-]{16,64}')
    ->name('public.indexnow.key');
Route::get('theme-assets/{slug}/theme.css', [ThemeAssetController::class, 'stylesheet'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('public.theme.css');

Route::get('blog', [PublicPostController::class, 'index'])->name('public.posts.index');
Route::get('blog/{slug}', [PublicPostController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('public.posts.show');
Route::get('kategori/{slug}', [PublicTaxonomyController::class, 'category'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('public.categories.show');
Route::get('tag/{slug}', [PublicTaxonomyController::class, 'tag'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('public.tags.show');

Route::middleware('preset.feature:units')->group(function () {
    Route::get('unit', [PublicMadrasahController::class, 'units'])->name('public.madrasah.units.index');
    Route::get('unit/{slug}', [PublicMadrasahController::class, 'showUnit'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('public.madrasah.units.show');
    Route::get('guru-staf', [PublicMadrasahController::class, 'staff'])->name('public.madrasah.staff.index');
    Route::get('pengumuman', [PublicMadrasahController::class, 'announcements'])->name('public.madrasah.announcements.index');
    Route::get('pengumuman/{slug}', [PublicMadrasahController::class, 'showAnnouncement'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('public.madrasah.announcements.show');
    Route::get('agenda', [PublicMadrasahController::class, 'events'])->name('public.madrasah.events.index');
    Route::get('ppdb', [PublicMadrasahController::class, 'admissions'])->name('public.madrasah.admissions.index');
    Route::post('ppdb/daftar', [PublicMadrasahController::class, 'submitApplicant'])
        ->middleware('throttle:10,1')
        ->name('public.madrasah.admissions.submit');
    Route::get('galeri', [PublicMadrasahController::class, 'albums'])->name('public.madrasah.albums.index');
    Route::get('galeri/{slug}', [PublicMadrasahController::class, 'showAlbum'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('public.madrasah.albums.show');
    Route::get('donasi', [PublicMadrasahController::class, 'donations'])->name('public.madrasah.donations.index');
});

Route::post('preferences/locale', [LocaleController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('locale.update');

Route::middleware(['auth', 'verified'])->prefix('api/cms')->group(function () {
    Route::get('images', [CmsImageController::class, 'index'])->name('api.cms.images.index');
    Route::post('images', [CmsImageController::class, 'store'])->name('api.cms.images.store');
    Route::get('stock-photos', [CmsImageController::class, 'searchStock'])->name('api.cms.stock-photos');
    Route::post('ai/fetch-rss', [AiStudioController::class, 'fetchRss'])->name('api.cms.ai.fetch-rss');
    Route::post('ai/generate-draft', [AiStudioController::class, 'generateDraft'])->name('api.cms.ai.generate-draft');
    Route::post('ai/internal-links', [AiStudioController::class, 'applyInternalLinks'])->name('api.cms.ai.internal-links');
});

Route::prefix('admin')->group(function () {
    Route::redirect('/', '/admin/dashboard')->name('admin.home');

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('dashboard', DashboardController::class)
            ->middleware('can:dashboard.view')
            ->name('dashboard');

        Route::resource('posts', PostController::class)->except(['show']);
        Route::resource('pages', PageController::class)->except(['show']);
        Route::resource('taxonomies', TaxonomyController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('media', MediaController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['media' => 'media']);

        Route::get('ai-studio', [AiStudioController::class, 'index'])->name('ai-studio.index');
        Route::post('ai-studio/save-draft', [AiStudioController::class, 'saveDraft'])->name('ai-studio.save-draft');

        Route::get('menus', [MenuController::class, 'edit'])->name('menus.edit');
        Route::put('menus/{location}', [MenuController::class, 'update'])->name('menus.update');

        Route::get('themes', [ThemeController::class, 'index'])->name('themes.index');
        Route::post('themes/activate', [ThemeController::class, 'activate'])->name('themes.activate');
        Route::post('themes/import', [ThemeController::class, 'import'])->name('themes.import');
        Route::get('themes/{slug}/export', [ThemeController::class, 'export'])
            ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
            ->name('themes.export');
        Route::post('themes', [ThemeController::class, 'store'])->name('themes.store');
        Route::put('themes/{theme}', [ThemeController::class, 'update'])->name('themes.update');
        Route::delete('themes/{theme}', [ThemeController::class, 'destroy'])->name('themes.destroy');

        Route::get('seo', [SeoController::class, 'index'])->name('seo.index');
        Route::put('seo/settings', [SeoController::class, 'updateSettings'])->name('seo.settings.update');
        Route::post('seo/submit-urls', [SeoController::class, 'submitUrls'])->name('seo.submit-urls');

        Route::prefix('madrasah')->name('madrasah.')->middleware('preset.feature:units')->group(function () {
            Route::get('units', [MadrasahUnitController::class, 'index'])->name('units.index');
            Route::post('units', [MadrasahUnitController::class, 'store'])->name('units.store');
            Route::put('units/{unit}', [MadrasahUnitController::class, 'update'])->name('units.update');
            Route::delete('units/{unit}', [MadrasahUnitController::class, 'destroy'])->name('units.destroy');

            Route::get('staff', [MadrasahStaffController::class, 'index'])->name('staff.index');
            Route::post('staff', [MadrasahStaffController::class, 'store'])->name('staff.store');
            Route::put('staff/{staff}', [MadrasahStaffController::class, 'update'])->name('staff.update');
            Route::delete('staff/{staff}', [MadrasahStaffController::class, 'destroy'])->name('staff.destroy');

            Route::get('announcements', [MadrasahAnnouncementEventController::class, 'index'])->name('announcements.index');
            Route::post('announcements', [MadrasahAnnouncementEventController::class, 'storeAnnouncement'])->name('announcements.store');
            Route::put('announcements/{announcement}', [MadrasahAnnouncementEventController::class, 'updateAnnouncement'])->name('announcements.update');
            Route::delete('announcements/{announcement}', [MadrasahAnnouncementEventController::class, 'destroyAnnouncement'])->name('announcements.destroy');
            Route::post('events', [MadrasahAnnouncementEventController::class, 'storeEvent'])->name('events.store');
            Route::put('events/{event}', [MadrasahAnnouncementEventController::class, 'updateEvent'])->name('events.update');
            Route::delete('events/{event}', [MadrasahAnnouncementEventController::class, 'destroyEvent'])->name('events.destroy');

            Route::get('admissions', [MadrasahAdmissionController::class, 'edit'])->name('admissions.edit');
            Route::put('admissions', [MadrasahAdmissionController::class, 'update'])->name('admissions.update');
            Route::patch('admissions/applicants/{applicant}', [MadrasahAdmissionController::class, 'updateApplicantStatus'])->name('admissions.applicants.update');
            Route::delete('admissions/applicants/{applicant}', [MadrasahAdmissionController::class, 'destroyApplicant'])->name('admissions.applicants.destroy');

            Route::get('albums', [MadrasahAlbumController::class, 'index'])->name('albums.index');
            Route::post('albums', [MadrasahAlbumController::class, 'store'])->name('albums.store');
            Route::put('albums/{album}', [MadrasahAlbumController::class, 'update'])->name('albums.update');
            Route::delete('albums/{album}', [MadrasahAlbumController::class, 'destroy'])->name('albums.destroy');
            Route::post('albums/{album}/items', [MadrasahAlbumController::class, 'storeItem'])->name('albums.items.store');
            Route::delete('albums/{album}/items/{item}', [MadrasahAlbumController::class, 'destroyItem'])->name('albums.items.destroy');

            Route::get('donations', [MadrasahDonationController::class, 'index'])->name('donations.index');
            Route::post('donations', [MadrasahDonationController::class, 'store'])->name('donations.store');
            Route::put('donations/{program}', [MadrasahDonationController::class, 'update'])->name('donations.update');
            Route::delete('donations/{program}', [MadrasahDonationController::class, 'destroy'])->name('donations.destroy');
        });

        Route::get('site-settings', [SiteSettingsController::class, 'edit'])->name('site-settings.edit');
        Route::put('site-settings', [SiteSettingsController::class, 'update'])->name('site-settings.update');

        Route::get('application-settings', [ApplicationSettingsController::class, 'edit'])->middleware('can:settings.view')->name('application-settings.edit');
        Route::put('application-settings', [ApplicationSettingsController::class, 'update'])->name('application-settings.update');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->name('notifications.read');
        Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->whereUuid('notification')->name('notifications.destroy');

        Route::get('activity-log', [ActivityLogController::class, 'index'])->middleware('can:activity.view')->name('activity.index');
        Route::resource('roles', RoleManagementController::class)->except(['show']);
        Route::resource('users', UserManagementController::class)->only(['index', 'create', 'store', 'edit', 'update'])->parameters(['users' => 'managedUser']);
        Route::post('users/{managedUser}/reset-password', [UserManagementController::class, 'resetPassword'])->middleware('throttle:10,1')->name('users.reset-password');
        Route::inertia('documentation', 'documentation')->name('documentation');
        Route::inertia('help', 'help')->name('help');
    });

    require __DIR__.'/settings.php';
});

Route::get('{slug}', [PublicPageController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('public.pages.show');

Route::any('{fallbackPlaceholder}', fn () => abort(404))
    ->where('fallbackPlaceholder', '.*')
    ->fallback();
