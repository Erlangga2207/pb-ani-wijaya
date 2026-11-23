<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Foto galeri harus tampil walau symlink public/storage tidak ada (Hostinger).
class PublicStorageRouteTest extends TestCase
{
    public function test_serves_public_disk_file_and_rejects_missing_or_traversal(): void
    {
        Storage::fake('public');
        UploadedFile::fake()->image('foto.jpg')->storeAs('gallery', 'foto.jpg', 'public');

        $this->get('/storage/gallery/foto.jpg')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/storage/gallery/tidak-ada.jpg')->assertNotFound();
        $this->get('/storage/gallery/..%2F..%2F.env')->assertNotFound();
    }
}
