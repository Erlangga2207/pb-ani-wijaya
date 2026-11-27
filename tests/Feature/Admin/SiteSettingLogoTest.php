<?php

namespace Tests\Feature\Admin;

use App\Models\SiteSetting;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Logo bisa diganti lewat Pengaturan Website; dipakai di navbar, favicon, panel, nota.
class SiteSettingLogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSettingSeeder::class);
        Storage::fake('public');
    }

    public function test_default_logo_used_when_none_uploaded(): void
    {
        $this->assertSame(asset('images/logo.png'), logo_url());
    }

    public function test_owner_uploads_logo_and_it_replaces_old_one(): void
    {
        $this->actingAs($this->userWithRole('owner'));

        $this->put('/panel/pengaturan-website', $this->form(['site_logo' => UploadedFile::fake()->image('logo.png', 512, 512)]))
            ->assertSessionHasNoErrors();
        $first = SiteSetting::get('site_logo');
        Storage::disk('public')->assertExists($first);
        $this->get('/')->assertSee('storage/'.$first, false);

        // Simpan tanpa file baru → logo tetap.
        $this->put('/panel/pengaturan-website', $this->form())->assertSessionHasNoErrors();
        $this->assertSame($first, SiteSetting::get('site_logo'));

        // Upload ulang → file lama dihapus.
        $this->put('/panel/pengaturan-website', $this->form(['site_logo' => UploadedFile::fake()->image('baru.png', 512, 512)]));
        $this->assertNotSame($first, SiteSetting::get('site_logo'));
        Storage::disk('public')->assertMissing($first);
        $this->assertSame(asset('storage/'.SiteSetting::get('site_logo')), logo_url());
    }

    public function test_non_image_rejected(): void
    {
        $this->actingAs($this->userWithRole('owner'));

        $this->put('/panel/pengaturan-website', $this->form(['site_logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('settings.site_logo');
    }

    public function test_staff_cannot_upload_logo(): void
    {
        $this->actingAs($this->userWithRole('staff'));

        $this->put('/panel/pengaturan-website', $this->form(['site_logo' => UploadedFile::fake()->image('logo.png')]))
            ->assertForbidden();
    }

    private function form(array $override = []): array
    {
        // Input file kosong tidak dikirim browser, jadi setting gambar tidak ikut.
        $settings = SiteSetting::where('type', '!=', 'image')->get()->mapWithKeys(fn (SiteSetting $s) => [
            $s->key => $s->is_translatable ? $s->translations() : $s->value,
        ])->all();

        return ['settings' => array_replace($settings, $override)];
    }
}
