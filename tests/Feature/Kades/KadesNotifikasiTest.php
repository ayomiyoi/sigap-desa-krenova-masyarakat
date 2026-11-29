<?php

namespace Tests\Feature\Kades;

use App\Enums\RoleName;
use App\Models\Berita;
use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\KadesTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KadesNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
    }

    public function test_kades_can_list_filter_and_mark_notifikasi_as_read(): void
    {
        $this->actingAs($this->kades)
            ->get(route('kades.notifikasi.index'))
            ->assertOk()
            ->assertSee('Laporan Menunggu Keputusan');

        $unread = Notifikasi::where('user_id', $this->kades->id)->whereNull('read_at')->firstOrFail();

        $this->actingAs($this->kades)
            ->post(route('kades.notifikasi.read', $unread))
            ->assertRedirect();

        $this->assertNotNull($unread->fresh()->read_at);

        // Filter unread hanya menampilkan sisa yang belum dibaca
        $this->actingAs($this->kades)
            ->get(route('kades.notifikasi.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertViewHas('notifikasi', fn ($items): bool => $items->count() === 1 && $items->first()->judul === 'Surat Menunggu Persetujuan');

        // Mark all read
        $this->actingAs($this->kades)
            ->post(route('kades.notifikasi.read-all'))
            ->assertRedirect();

        $this->assertSame(0, Notifikasi::where('user_id', $this->kades->id)->whereNull('read_at')->count());
    }

    public function test_kades_cannot_mark_other_users_notifikasi_and_can_view_published_informasi(): void
    {
        $otherUser = User::factory()->create();
        $otherUser->assignRole(RoleName::MASYARAKAT->value);
        $otherNotif = Notifikasi::create([
            'user_id' => $otherUser->id,
            'judul' => 'Notif Milik Warga',
            'pesan' => 'Privasi',
        ]);

        $this->actingAs($this->kades)
            ->post(route('kades.notifikasi.read', $otherNotif))
            ->assertForbidden();

        $published = Berita::whereNotNull('published_at')->first();
        if (! $published) {
            $published = Berita::create([
                'judul' => 'Musyawarah Desa 2026',
                'slug' => 'musyawarah-desa-2026',
                'isi' => 'Undangan resmi.',
                'tipe' => 'berita',
                'published_at' => now()->subHour(),
                'user_id' => $this->kades->id,
            ]);
        }

        Berita::create([
            'judul' => 'Draf Rahasia',
            'slug' => 'draf-rahasia',
            'isi' => 'Belum terbit.',
            'tipe' => 'berita',
            'published_at' => null,
            'user_id' => $this->kades->id,
        ]);

        $this->actingAs($this->kades)
            ->get(route('kades.informasi.index'))
            ->assertOk()
            ->assertSee($published->judul)
            ->assertDontSee('Draf Rahasia');

        Berita::create([
            'judul' => 'Agenda Kerja Bakti Khusus',
            'slug' => 'agenda-kerja-bakti-khusus',
            'isi' => 'Pukul 07.00 WIB.',
            'tipe' => 'agenda',
            'published_at' => now()->subMinute(),
            'user_id' => $this->kades->id,
        ]);

        $this->actingAs($this->kades)
            ->get(route('kades.informasi.index', ['tipe' => 'agenda']))
            ->assertOk()
            ->assertSee('Agenda Kerja Bakti Khusus');
    }
}
