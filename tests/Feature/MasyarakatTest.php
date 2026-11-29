<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Livewire\Admin\KeluargaTable;
use App\Livewire\Admin\WargaTable;
use App\Models\Keluarga;
use App\Models\MutasiWarga;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MasyarakatTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Wilayah $rt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, PengaturanSeeder::class]);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
        $this->rt = Wilayah::create(['tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
    }

    public function test_admin_can_crud_warga_keluarga_and_mask_nik_with_access_log(): void
    {
        // Buat Kartu Keluarga via Livewire
        Livewire::actingAs($this->admin)
            ->test(KeluargaTable::class)
            ->call('openCreateModal')
            ->set('no_kk', '3301010101015001')
            ->set('rt_id', (string) $this->rt->id)
            ->set('alamat', 'Jl. Merdeka No. 12')
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $keluarga = Keluarga::where('no_kk_hash', hash('sha256', '3301010101015001'))->firstOrFail();

        // Buat Warga via Livewire
        Livewire::actingAs($this->admin)
            ->test(WargaTable::class)
            ->call('openCreateModal')
            ->set('nik', '3301010101016001')
            ->set('nama_lengkap', 'Slamet Rahardjo')
            ->set('jenis_kelamin', 'L')
            ->set('tanggal_lahir', '1985-06-15')
            ->set('rt_id', (string) $this->rt->id)
            ->set('keluarga_id', (string) $keluarga->id)
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $warga = Warga::where('nik_hash', hash('sha256', '3301010101016001'))->firstOrFail();

        // Halaman tabel menampilkan NIK tersensor, bukan NIK penuh
        $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.index'))
            ->assertOk()
            ->assertSee('•••• •••• 6001')
            ->assertDontSee('3301010101016001');

        // Pencarian berdasarkan NIK penuh menggunakan nik_hash
        Livewire::actingAs($this->admin)
            ->test(WargaTable::class)
            ->set('search', '3301010101016001')
            ->assertSee('Slamet Rahardjo');

        // Akses detail mencatat log akses NIK lengkap
        Log::spy();
        $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.warga.show', $warga))
            ->assertOk()
            ->assertSee('3301010101016001');

        Log::shouldHaveReceived('info')->once();

        // Tab keluarga & statistik tampil bersih
        $this->actingAs($this->admin)->get(route('admin.masyarakat.index', ['tab' => 'keluarga']))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.masyarakat.index', ['tab' => 'statistik']))->assertOk()->assertSee('RT 01');
    }

    public function test_mutasi_warga_updates_aktif_scope_and_validation_page_detects_anomalies(): void
    {
        $wargaAktif = Warga::create([
            'rt_id' => $this->rt->id,
            'nik' => '3301010101017001',
            'nama_lengkap' => 'Warga Aktif',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-02-10',
        ]);

        $wargaPindah = Warga::create([
            'rt_id' => null, // Warga tanpa RT untuk diuji validasi
            'nik' => '3301010101017002',
            'nama_lengkap' => 'Warga Masa Depan',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->addYear()->format('Y-m-d'),
        ]);

        // Catat mutasi pindah_keluar -> otomatis keluarkan dari scope aktif()
        MutasiWarga::create([
            'warga_id' => $wargaPindah->id,
            'tipe' => 'pindah_keluar',
            'tanggal' => now()->format('Y-m-d'),
            'keterangan' => 'Pindah ke luar kabupaten',
            'user_id' => $this->admin->id,
        ]);

        $this->assertSame(1, Warga::aktif()->count());
        $this->assertSame($wargaAktif->id, Warga::aktif()->first()->id);
        $this->assertSame('pindah', $wargaPindah->fresh()->status_kependudukan);

        // KK tanpa kepala keluarga
        Keluarga::create([
            'no_kk' => '3301010101018001',
            'rt_id' => $this->rt->id,
            'alamat' => 'KK Tanpa Kepala',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.validasi'))
            ->assertOk()
            ->assertSee('Warga Masa Depan')
            ->assertSee('•••• •••• 8001');
    }

    public function test_excel_import_100_valid_5_invalid_and_export_with_masking(): void
    {
        $rows = [];
        for ($i = 1; $i <= 100; $i++) {
            $rows[] = [
                sprintf('3301010101%06d', $i),
                "Warga Impor {$i}",
                $i % 2 === 0 ? 'P' : 'L',
                '1995-01-15',
                'RT 01',
                'Keluarga Impor '.ceil($i / 3),
            ];
        }

        // 5 baris invalid (NIK pendek, JK salah, tanggal invalid, RT tidak ada, duplikat NIK)
        $rows[] = ['12345', 'Invalid NIK', 'L', '1995-01-15', 'RT 01', 'KK Error 1'];
        $rows[] = ['3301010101990002', 'Invalid JK', 'X', '1995-01-15', 'RT 01', 'KK Error 2'];
        $rows[] = ['3301010101990003', 'Invalid Tanggal', 'L', 'bukan-tanggal', 'RT 01', 'KK Error 3'];
        $rows[] = ['3301010101990004', 'Invalid RT', 'P', '1995-01-15', 'RT 99', 'KK Error 4'];
        $rows[] = ['3301010101000001', 'Duplikat NIK', 'L', '1995-01-15', 'RT 01', 'KK Error 5'];

        $tmpDir = storage_path('app/testing');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0777, true);
        }
        $xlsxPath = $tmpDir.'/import-warga-105.xlsx';

        $sheet = new class($rows) implements FromArray, WithHeadings
        {
            /** @param array<int, array<int, string>> $rows */
            public function __construct(private readonly array $rows) {}

            public function headings(): array
            {
                return ['nik', 'nama_lengkap', 'jenis_kelamin', 'tanggal_lahir', 'rt', 'nama_keluarga'];
            }

            public function array(): array
            {
                return $this->rows;
            }
        };

        $binary = Excel::raw($sheet, \Maatwebsite\Excel\Excel::XLSX);
        file_put_contents($xlsxPath, $binary);

        $upload = new UploadedFile($xlsxPath, 'import-warga-105.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->actingAs($this->admin)->post(route('admin.masyarakat.warga.import'), [
            'file' => $upload,
        ]);

        $response->assertRedirect(route('admin.masyarakat.index', ['tab' => 'warga']));
        $response->assertSessionHas('success');
        $response->assertSessionHas('warning');
        $response->assertSessionHas('import_errors', fn ($errors) => is_array($errors) && count($errors) === 5);

        $this->assertSame(100, Warga::count());

        // Export masked default
        $exportResponse = $this->actingAs($this->admin)->get(route('admin.masyarakat.warga.export'));
        $exportResponse->assertOk();

        $exportedPath = $exportResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($exportedPath);
        $sheetData = $spreadsheet->getActiveSheet()->toArray();
        $this->assertGreaterThan(1, count($sheetData));
        $this->assertStringStartsWith('•••• •••• ', (string) $sheetData[1][1]);

        @unlink($xlsxPath);
    }

    public function test_excel_import_missing_headers_fails_and_non_admin_forbidden(): void
    {
        $tmpDir = storage_path('app/testing');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0777, true);
        }
        $badPath = $tmpDir.'/bad-headers.xlsx';

        $badSheet = new class implements FromArray, WithHeadings
        {
            public function headings(): array
            {
                return ['nik', 'nama']; // header tidak lengkap
            }

            public function array(): array
            {
                return [['3301010101010001', 'Tes']];
            }
        };

        file_put_contents($badPath, Excel::raw($badSheet, \Maatwebsite\Excel\Excel::XLSX));
        $upload = new UploadedFile($badPath, 'bad-headers.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->admin)
            ->post(route('admin.masyarakat.warga.import'), ['file' => $upload])
            ->assertSessionHasErrors('file');

        @unlink($badPath);

        $warga = User::factory()->create();
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $this->actingAs($warga)->get(route('admin.masyarakat.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.masyarakat.warga.export'))->assertForbidden();
    }
}
