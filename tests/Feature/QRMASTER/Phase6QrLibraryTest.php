<?php

namespace Tests\Feature\QRMASTER;

use App\Livewire\Qr\QrLibrary;
use App\Models\QRCategory;
use App\Models\QRCode;
use App\Models\QRDesign;
use App\Models\QRFolder;
use App\Models\QRTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase6QrLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'email' => 'owner@qrmaster.local',
        ]);
    }

    public function test_guest_cannot_access_qr_library(): void
    {
        $response = $this->get('/qr/library');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_owner_can_access_qr_library(): void
    {
        $response = $this->actingAs($this->owner)->get('/qr/library');

        $response->assertStatus(200);
        $response->assertSee('QR Code Library');
        $response->assertSee('Create QR');
        $response->assertSee('New Folder');
        $response->assertSee('Manage, organize, search, customize and track your personal QR codes.');
    }

    public function test_library_displays_qr_codes_in_grid_and_list_views(): void
    {
        $qr = QRCode::factory()->create([
            'name' => 'Flagship Website QR',
            'type' => 'url',
            'mode' => 'dynamic',
            'destination_url' => 'https://qrmaster.app',
            'status' => 'active',
            'scan_count' => 125,
        ]);

        // Grid View
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->assertSet('viewMode', 'grid')
            ->assertSee('Flagship Website QR')
            ->assertSee('125')
            ->assertSee('Dynamic');

        // List View
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('setViewMode', 'list')
            ->assertSet('viewMode', 'list')
            ->assertSee('Flagship Website QR')
            ->assertSee('125');
    }

    public function test_library_searches_qr_codes_by_name_and_public_id(): void
    {
        $qr1 = QRCode::factory()->create([
            'name' => 'Spring Sale Promo',
            'public_id' => 'spring24',
        ]);
        $qr2 = QRCode::factory()->create([
            'name' => 'Winter Clearance',
            'public_id' => 'winter24',
        ]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('search', 'Spring')
            ->assertSee('Spring Sale Promo')
            ->assertDontSee('Winter Clearance')
            ->set('search', 'winter24')
            ->assertSee('Winter Clearance')
            ->assertDontSee('Spring Sale Promo');
    }

    public function test_library_filters_by_mode(): void
    {
        $dynamic = QRCode::factory()->create([
            'name' => 'Dynamic Tracking QR',
            'mode' => 'dynamic',
        ]);
        $static = QRCode::factory()->create([
            'name' => 'Static Wi-Fi QR',
            'mode' => 'static',
        ]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('mode', 'dynamic')
            ->assertSee('Dynamic Tracking QR')
            ->assertDontSee('Static Wi-Fi QR')
            ->set('mode', 'static')
            ->assertSee('Static Wi-Fi QR')
            ->assertDontSee('Dynamic Tracking QR');
    }

    public function test_library_filters_by_status_and_trash(): void
    {
        $active = QRCode::factory()->create([
            'name' => 'Active Campaign',
            'status' => 'active',
        ]);
        $paused = QRCode::factory()->create([
            'name' => 'Paused Campaign',
            'status' => 'paused',
        ]);
        $archived = QRCode::factory()->create([
            'name' => 'Archived Campaign',
            'status' => 'archived',
        ]);
        $trashed = QRCode::factory()->create([
            'name' => 'Deleted Campaign',
            'status' => 'active',
        ]);
        $trashed->delete();

        // Filter by Paused
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('status', 'paused')
            ->assertSee('Paused Campaign')
            ->assertDontSee('Active Campaign')
            ->assertDontSee('Archived Campaign');

        // Filter by Trash
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('status', 'trash')
            ->assertSee('Deleted Campaign')
            ->assertDontSee('Active Campaign');
    }

    public function test_library_filters_by_type(): void
    {
        $urlQr = QRCode::factory()->create([
            'name' => 'Main Website QR',
            'type' => 'url',
        ]);
        $wifiQr = QRCode::factory()->create([
            'name' => 'Guest Wi-Fi QR',
            'type' => 'wifi',
        ]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('type', 'wifi')
            ->assertSee('Guest Wi-Fi QR')
            ->assertDontSee('Main Website QR');
    }

    public function test_library_filters_by_folder_and_category(): void
    {
        $folderA = QRFolder::create(['name' => 'Marketing Folders', 'color' => '#2563eb', 'icon' => 'folder']);
        $folderB = QRFolder::create(['name' => 'Operations Folders', 'color' => '#10b981', 'icon' => 'folder']);

        $qrInA = QRCode::factory()->create([
            'name' => 'Flyer QR A',
            'folder_id' => $folderA->id,
        ]);
        $qrInB = QRCode::factory()->create([
            'name' => 'Manual QR B',
            'folder_id' => $folderB->id,
        ]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('folderId', (string) $folderA->id)
            ->assertSee('Flyer QR A')
            ->assertDontSee('Manual QR B');
    }

    public function test_library_toggles_favorite(): void
    {
        $qr = QRCode::factory()->create([
            'name' => 'Special QR',
            'is_favorite' => false,
        ]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('toggleFavorite', $qr->id);

        $this->assertTrue($qr->fresh()->is_favorite);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('toggleFavorite', $qr->id);

        $this->assertFalse($qr->fresh()->is_favorite);
    }

    public function test_library_renames_qr_code(): void
    {
        $qr = QRCode::factory()->create([
            'name' => 'Old Title',
        ]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('startRename', $qr->id)
            ->assertSet('renamingId', $qr->id)
            ->assertSet('newName', 'Old Title')
            ->set('newName', 'Super Brand New Title')
            ->call('saveRename');

        $this->assertEquals('Super Brand New Title', $qr->fresh()->name);
    }

    public function test_library_updates_dynamic_destination_url(): void
    {
        $qr = QRCode::factory()->create([
            'name' => 'Dynamic QR',
            'mode' => 'dynamic',
            'destination_url' => 'https://original-domain.com',
        ]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('startEditDestination', $qr->id)
            ->assertSet('editingDestinationId', $qr->id)
            ->assertSet('newDestinationUrl', 'https://original-domain.com')
            ->set('newDestinationUrl', 'https://updated-domain.com/landing')
            ->call('saveDestination');

        $this->assertEquals('https://updated-domain.com/landing', $qr->fresh()->destination_url);
    }

    public function test_library_duplicates_qr_code_with_design(): void
    {
        $design = QRDesign::create([
            'foreground_color' => '#4f46e5',
            'background_color' => '#f8fafc',
            'module_shape' => 'round',
            'eye_shape' => 'circle',
        ]);

        $qr = QRCode::factory()->create([
            'name' => 'Original Menu',
            'mode' => 'dynamic',
            'destination_url' => 'https://restaurant.com/menu',
            'design_id' => $design->id,
        ]);
        $design->update(['qr_code_id' => $qr->id]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('duplicate', $qr->id);

        $this->assertDatabaseHas('qr_codes', [
            'name' => 'Original Menu (Copy)',
            'mode' => 'dynamic',
            'destination_url' => 'https://restaurant.com/menu',
        ]);

        $copy = QRCode::where('name', 'Original Menu (Copy)')->first();
        $this->assertNotNull($copy);
        $this->assertNotEquals($qr->uuid, $copy->uuid);
        $this->assertNotEquals($qr->public_id, $copy->public_id);
        $this->assertNotNull($copy->design_id);
        $this->assertEquals('round', $copy->design->module_shape);
    }

    public function test_library_changes_qr_status(): void
    {
        $qr = QRCode::factory()->create([
            'status' => 'active',
        ]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('changeStatus', $qr->id, 'paused');

        $this->assertEquals('paused', $qr->fresh()->status);
    }

    public function test_library_moves_qr_to_folder(): void
    {
        $folder = QRFolder::create(['name' => 'Store Displays', 'color' => '#3b82f6', 'icon' => 'folder']);
        $qr = QRCode::factory()->create(['folder_id' => null]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('openMoveModal', $qr->id)
            ->assertSet('movingId', $qr->id)
            ->set('targetFolderId', $folder->id)
            ->call('saveMoveFolder');

        $this->assertEquals($folder->id, $qr->fresh()->folder_id);
    }

    public function test_library_soft_deletes_restores_and_force_deletes(): void
    {
        $qr = QRCode::factory()->create(['name' => 'Temporary QR']);

        // Soft delete (Trash)
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('trash', $qr->id);

        $this->assertTrue($qr->fresh()->trashed());

        // Restore
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('restore', $qr->id);

        $this->assertFalse($qr->fresh()->trashed());

        // Permanent Delete
        $qr->delete();
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('forceDelete', $qr->id);

        $this->assertDatabaseMissing('qr_codes', ['id' => $qr->id]);
    }

    public function test_library_handles_bulk_actions(): void
    {
        $qr1 = QRCode::factory()->create(['name' => 'Bulk QR 1', 'status' => 'active', 'is_favorite' => false]);
        $qr2 = QRCode::factory()->create(['name' => 'Bulk QR 2', 'status' => 'active', 'is_favorite' => false]);
        $folder = QRFolder::create(['name' => 'Bulk Folder', 'color' => '#6366f1', 'icon' => 'folder']);

        // Bulk Favorite
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('selected', [$qr1->id, $qr2->id])
            ->call('bulkFavorite');

        $this->assertTrue($qr1->fresh()->is_favorite);
        $this->assertTrue($qr2->fresh()->is_favorite);

        // Bulk Move to Folder
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('selected', [$qr1->id, $qr2->id])
            ->call('bulkMoveToFolder', $folder->id);

        $this->assertEquals($folder->id, $qr1->fresh()->folder_id);
        $this->assertEquals($folder->id, $qr2->fresh()->folder_id);

        // Bulk Archive
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('selected', [$qr1->id, $qr2->id])
            ->call('bulkArchive');

        $this->assertEquals('archived', $qr1->fresh()->status);
        $this->assertEquals('archived', $qr2->fresh()->status);

        // Bulk Trash
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('selected', [$qr1->id, $qr2->id])
            ->call('bulkTrash');

        $this->assertTrue($qr1->fresh()->trashed());
        $this->assertTrue($qr2->fresh()->trashed());

        // Bulk Restore
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('selected', [$qr1->id, $qr2->id])
            ->call('bulkRestore');

        $this->assertFalse($qr1->fresh()->trashed());
        $this->assertFalse($qr2->fresh()->trashed());
    }

    public function test_library_creates_and_deletes_folder(): void
    {
        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('openCreateFolderModal')
            ->assertSet('folderModalOpen', true)
            ->set('newFolderName', 'Retail Showrooms')
            ->set('newFolderColor', '#10b981')
            ->set('newFolderIcon', 'bi-shop')
            ->call('createFolder')
            ->assertSet('folderModalOpen', false);

        $folder = QRFolder::where('name', 'Retail Showrooms')->first();
        $this->assertNotNull($folder);
        $this->assertEquals('#10b981', $folder->color);

        $qr = QRCode::factory()->create(['folder_id' => $folder->id]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->call('deleteFolder', $folder->id);

        $this->assertDatabaseMissing('qr_folders', ['id' => $folder->id]);
        $this->assertNull($qr->fresh()->folder_id);
    }

    public function test_library_sorts_qr_codes(): void
    {
        $lowScans = QRCode::factory()->create(['name' => 'Low Scans QR', 'scan_count' => 5]);
        $highScans = QRCode::factory()->create(['name' => 'High Scans QR', 'scan_count' => 999]);

        Livewire::actingAs($this->owner)
            ->test(QrLibrary::class)
            ->set('sort', 'most_scanned')
            ->assertSeeInOrder(['High Scans QR', 'Low Scans QR'])
            ->set('sort', 'least_scanned')
            ->assertSeeInOrder(['Low Scans QR', 'High Scans QR']);
    }
}
