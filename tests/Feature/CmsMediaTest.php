<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('uploads');
    }

    public function test_image_upload_generates_webp_variants_in_uploads_disk_and_deletes_cleanly(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $image = UploadedFile::fake()->image('banner.jpg', 1280, 720);

        $this->actingAs($admin)
            ->post(route('media.store'), [
                'file' => $image,
                'alt_text' => 'Campus main building',
                'caption' => 'Front courtyard',
            ])
            ->assertRedirect(route('media.index'));

        $media = Media::query()->firstOrFail();
        $this->assertSame('uploads', $media->disk);
        $this->assertSame(1280, $media->width);
        $this->assertSame(720, $media->height);
        $this->assertSame('Campus main building', $media->alt_text);
        Storage::disk('uploads')->assertExists($media->path);

        $this->assertIsArray($media->variants);
        $this->assertArrayHasKey('thumb', $media->variants);
        $this->assertArrayHasKey('medium', $media->variants);
        $thumbPath = $media->variants['thumb']['path'];
        Storage::disk('uploads')->assertExists($thumbPath);

        $this->actingAs($admin)
            ->put(route('media.update', $media), [
                'alt_text' => 'Updated alt text',
                'caption' => 'Updated caption',
            ])
            ->assertRedirect();

        $this->assertSame('Updated alt text', $media->fresh()?->alt_text);

        $this->actingAs($admin)
            ->delete(route('media.destroy', $media))
            ->assertRedirect(route('media.index'));

        $this->assertDatabaseCount('media', 0);
        Storage::disk('uploads')->assertMissing($media->path);
        Storage::disk('uploads')->assertMissing($thumbPath);
    }

    public function test_pdf_upload_is_accepted_and_forged_pdf_is_rejected(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $validPdf = UploadedFile::fake()->createWithContent('brosur-ppdb.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");

        $this->actingAs($editor)
            ->postJson(route('api.cms.images.store'), [
                'file' => $validPdf,
            ])
            ->assertCreated()
            ->assertJsonPath('media.extension', 'pdf');

        $forgedPdf = UploadedFile::fake()->createWithContent('fake.pdf', 'not-a-pdf-header');

        $this->actingAs($editor)
            ->postJson(route('api.cms.images.store'), [
                'file' => $forgedPdf,
            ])
            ->assertUnprocessable();

        // Editor cannot delete media (requires media.delete)
        $media = Media::query()->firstOrFail();
        $this->actingAs($editor)
            ->delete(route('media.destroy', $media))
            ->assertForbidden();
    }

    public function test_stock_photo_search_and_import_into_api_cms_images_with_ssrf_protection(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        SiteSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'public_values' => [],
                'encrypted_credentials' => ['pexels_api_key' => 'test-pexels-secret'],
                'revision' => 1,
            ],
        );

        $tempImage = UploadedFile::fake()->image('stock.jpg', 800, 500);
        $fakeJpeg = $tempImage->get();

        Http::fake([
            'https://api.pexels.com/v1/search*' => Http::response([
                'photos' => [
                    [
                        'id' => 991,
                        'width' => 1600,
                        'height' => 1000,
                        'alt' => 'Library study desk',
                        'photographer' => 'Rizqi Photographer',
                        'url' => 'https://www.pexels.com/photo/991',
                        'src' => [
                            'medium' => 'https://images.pexels.com/photos/991/medium.jpg',
                            'large2x' => 'https://images.pexels.com/photos/991/large2x.jpg',
                        ],
                    ],
                ],
                'next_page' => null,
            ], 200),
            'https://images.pexels.com/*' => Http::response((string) $fakeJpeg, 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $this->actingAs($admin)
            ->getJson(route('api.cms.stock-photos', ['provider' => 'pexels', 'q' => 'library']))
            ->assertOk()
            ->assertJsonPath('items.0.photographer', 'Rizqi Photographer');

        // Reject SSRF host outside provider allowlist
        $this->actingAs($admin)
            ->postJson(route('api.cms.images.store'), [
                'provider' => 'pexels',
                'download_url' => 'https://127.0.0.1/internal.jpg',
                'alt_text' => 'SSRF attempt',
            ])
            ->assertUnprocessable();

        // Valid import saves directly to uploads disk and DB
        $this->actingAs($admin)
            ->postJson(route('api.cms.images.store'), [
                'provider' => 'pexels',
                'download_url' => 'https://images.pexels.com/photos/991/large2x.jpg',
                'alt_text' => 'Library study desk',
                'photographer' => 'Rizqi Photographer',
                'source_url' => 'https://www.pexels.com/photo/991',
            ])
            ->assertCreated()
            ->assertJsonPath('media.source', 'pexels')
            ->assertJsonPath('media.attribution', 'Rizqi Photographer');
    }
}
