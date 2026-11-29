<?php

namespace Tests\Feature;

use App\Livewire\Admin\BeritaTable;
use App\Models\Berita;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BeritaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_admin_can_upload_replace_and_delete_berita_cover_image(): void
    {
        Storage::fake('public');

        $foto1 = UploadedFile::fake()->image('cover1.jpg', 800, 450);

        Livewire::actingAs($this->admin)
            ->test(BeritaTable::class)
            ->call('openCreateModal')
            ->set('judul', 'Pembangunan Poskesdes Baru')
            ->set('tipe', 'berita')
            ->set('published_at', now()->subMinute()->format('Y-m-d\TH:i'))
            ->set('isi', 'Artikel berita dengan foto sampul.')
            ->set('foto', $foto1)
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $berita = Berita::where('judul', 'Pembangunan Poskesdes Baru')->firstOrFail();
        $oldPath = $berita->foto;

        $this->assertNotNull($oldPath);
        Storage::disk('public')->assertExists($oldPath);

        // Gambar sampul tampil di halaman detail publik
        $this->get(route('publik.informasi.detail', $berita->slug))
            ->assertOk()
            ->assertSee($oldPath, false);

        // Ganti gambar -> file lama dihapus
        $foto2 = UploadedFile::fake()->image('cover2.png', 800, 450);
        Livewire::actingAs($this->admin)
            ->test(BeritaTable::class)
            ->call('openEditModal', $berita->id)
            ->set('foto', $foto2)
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $newPath = $berita->fresh()->foto;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);

        // Hapus berita -> file gambar ikut terhapus
        Livewire::actingAs($this->admin)
            ->test(BeritaTable::class)
            ->call('confirmDelete', $berita->id)
            ->call('deleteConfirmed')
            ->assertDispatched('sigap-toast', type: 'success');

        Storage::disk('public')->assertMissing($newPath);
    }

    public function test_non_image_cover_upload_is_rejected(): void
    {
        Storage::fake('public');

        $badFile = UploadedFile::fake()->create('malware.php', 50, 'application/x-php');

        $this->actingAs($this->admin)
            ->post(route('admin.berita.store'), [
                'judul' => 'Uji File Salah',
                'tipe' => 'berita',
                'isi' => 'Konten',
                'foto' => $badFile,
            ])
            ->assertSessionHasErrors('foto');
    }
}
