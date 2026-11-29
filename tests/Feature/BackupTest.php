<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();
    }

    public function test_admin_can_trigger_list_download_and_delete_backup(): void
    {
        Storage::fake('backups');

        $this->actingAs($this->admin)
            ->post(route('admin.backup.run'), ['only_files' => 1])
            ->assertRedirect(route('admin.backup.index'))
            ->assertSessionHas('success');

        $files = Storage::disk('backups')->allFiles();
        $this->assertNotEmpty($files);

        $backupFile = $files[0];

        $this->actingAs($this->admin)
            ->get(route('admin.backup.index'))
            ->assertOk()
            ->assertSee($backupFile);

        $download = $this->actingAs($this->admin)
            ->get(route('admin.backup.download', ['file' => $backupFile]));
        $download->assertOk();
        $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));

        $this->actingAs($this->admin)
            ->delete(route('admin.backup.destroy', ['file' => $backupFile]))
            ->assertRedirect(route('admin.backup.index'))
            ->assertSessionHas('success');

        $this->assertEmpty(Storage::disk('backups')->allFiles());
    }

    public function test_backup_blocks_path_traversal_and_non_admin_access(): void
    {
        Storage::fake('backups');

        $this->actingAs($this->admin)
            ->get(route('admin.backup.download', ['file' => '../.env']))
            ->assertNotFound();

        $warga = User::factory()->create();
        $warga->assignRole(RoleName::MASYARAKAT->value);

        $this->actingAs($warga)->get(route('admin.backup.index'))->assertForbidden();
        $this->actingAs($warga)->post(route('admin.backup.run'))->assertForbidden();
    }
}
