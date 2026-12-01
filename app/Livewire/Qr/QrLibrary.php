<?php

namespace App\Livewire\Qr;

use App\Models\QRCategory;
use App\Models\QRCode;
use App\Models\QRFolder;
use App\Models\QRTag;
use App\Services\QR\QRDestinationManager;
use App\Services\QR\QRGeneratorService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class QrLibrary extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    // Filters & Search
    public string $search = '';
    public string $type = 'all';
    public string $mode = 'all'; // all, static, dynamic
    public string $status = 'all'; // all, active, paused, expired, archived, trash
    public string $categoryId = 'all';
    public string $folderId = 'all';
    public string $tagId = 'all';
    public bool $onlyFavorites = false;
    public string $viewMode = 'grid'; // grid or list
    public string $sort = 'newest'; // newest, oldest, name_asc, name_desc, most_scanned, least_scanned, updated
    public int $perPage = 12;

    // Selection & Bulk Actions
    public array $selected = [];
    public bool $selectAll = false;

    // Inline Modals & Quick Action States
    public ?int $renamingId = null;
    public string $newName = '';

    public ?int $editingDestinationId = null;
    public string $newDestinationUrl = '';
    public string $editName = '';
    public string $editMode = 'dynamic';
    public string $editStatus = 'active';

    public ?int $movingId = null;
    public ?int $targetFolderId = null;

    public bool $folderModalOpen = false;
    public string $newFolderName = '';
    public string $newFolderColor = '#2563eb';
    public string $newFolderIcon = 'bi-folder';

    protected $queryString = [
        'search' => ['except' => ''],
        'type' => ['except' => 'all'],
        'mode' => ['except' => 'all'],
        'status' => ['except' => 'all'],
        'categoryId' => ['except' => 'all'],
        'folderId' => ['except' => 'all'],
        'tagId' => ['except' => 'all'],
        'onlyFavorites' => ['except' => false],
        'sort' => ['except' => 'newest'],
        'viewMode' => ['except' => 'grid'],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function updatingMode(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatingCategoryId(): void
    {
        $this->resetPage();
    }

    public function updatingFolderId(): void
    {
        $this->resetPage();
    }

    public function updatingTagId(): void
    {
        $this->resetPage();
    }

    public function updatingOnlyFavorites(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['grid', 'list']) ? $mode : 'grid';
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $ids = $this->buildQuery()->pluck('id')->map(fn($id) => (int) $id)->toArray();
            $this->selected = $ids;
        } else {
            $this->selected = [];
        }
    }

    public function toggleFavorite(int $id): void
    {
        $qrCode = QRCode::withTrashed()->findOrFail($id);
        $qrCode->is_favorite = ! $qrCode->is_favorite;
        $qrCode->save();

        session()->flash('success', $qrCode->is_favorite ? 'Added to favorites.' : 'Removed from favorites.');
    }

    public function startRename(int $id): void
    {
        $qr = QRCode::findOrFail($id);
        $this->renamingId = $id;
        $this->newName = $qr->name;
    }

    public function saveRename(): void
    {
        $this->validate([
            'newName' => 'required|string|min:1|max:150',
        ]);

        if ($this->renamingId) {
            $qr = QRCode::findOrFail($this->renamingId);
            $qr->update(['name' => $this->newName]);
            session()->flash('success', 'QR code renamed successfully.');
        }

        $this->renamingId = null;
        $this->newName = '';
    }

    public function cancelRename(): void
    {
        $this->renamingId = null;
        $this->newName = '';
    }

    public function startEditDestination(int $id): void
    {
        $qr = QRCode::findOrFail($id);
        $this->editingDestinationId = $id;
        $this->editName = $qr->name;
        $this->editMode = $qr->mode ?: 'dynamic';
        $this->editStatus = $qr->status ?: 'active';
        $this->newDestinationUrl = $qr->destination_url ?: ($qr->content_payload ?: '');
    }

    public function saveDestination(QRDestinationManager $destinationManager): void
    {
        if ($this->editingDestinationId) {
            $qr = QRCode::findOrFail($this->editingDestinationId);
            $targetMode = in_array($this->editMode, ['dynamic', 'static'], true) ? $this->editMode : $qr->mode;

            $rules = [
                'newDestinationUrl' => ($targetMode === 'dynamic' && in_array($qr->type, ['url', 'whatsapp', 'social', 'maps', 'location', 'file'], true))
                    ? 'required|url|max:2048'
                    : 'required|string|max:2048',
                'editName' => 'nullable|string|min:1|max:150',
                'editStatus' => 'nullable|in:active,paused,archived',
            ];
            $this->validate($rules);

            $updates = [];
            if (trim($this->editName) !== '') {
                $updates['name'] = trim($this->editName);
            }
            if (in_array($this->editStatus, ['active', 'paused', 'archived'], true)) {
                $updates['status'] = $this->editStatus;
            }
            $modeChanged = ($targetMode !== $qr->mode);
            $updates['mode'] = $targetMode;

            if ($targetMode === 'dynamic') {
                if (preg_match('/^https?:\/\//i', $this->newDestinationUrl)) {
                    $destinationManager->updateDestination($qr, $this->newDestinationUrl);
                } else {
                    $updates['destination_url'] = $this->newDestinationUrl;
                }
                $updates['content_payload'] = null;
            } else {
                $updates['content_payload'] = $this->newDestinationUrl;
            }

            $qr->update($updates);

            // Re-render master SVG if static payload changed or mode switched (static <-> dynamic)
            if ($targetMode === 'static' || $modeChanged) {
                try {
                    $generator = app(\App\Services\QR\QRGeneratorService::class);
                    $svgContent = $generator->generateForModel($qr->fresh());
                    $storagePath = "qrmaster/qrcodes/{$qr->public_id}.svg";
                    \Illuminate\Support\Facades\Storage::disk('public')->put($storagePath, $svgContent);
                } catch (\Throwable) {
                    // Ignore non-critical preview file cache failure
                }
            }

            session()->flash('success', 'QR code updated successfully.');
        }

        $this->editingDestinationId = null;
        $this->newDestinationUrl = '';
        $this->editName = '';
    }

    public function cancelEditDestination(): void
    {
        $this->editingDestinationId = null;
        $this->newDestinationUrl = '';
        $this->editName = '';
    }

    public function changeStatus(int $id, string $newStatus): void
    {
        if (! in_array($newStatus, ['active', 'paused', 'archived'])) {
            return;
        }

        $qr = QRCode::findOrFail($id);
        $qr->update(['status' => $newStatus]);

        session()->flash('success', "QR code status changed to {$newStatus}.");
    }

    public function duplicate(int $id): void
    {
        $orig = QRCode::with(['design', 'content', 'tags'])->findOrFail($id);

        $clone = $orig->replicate([
            'uuid',
            'public_id',
            'scan_count',
            'created_at',
            'updated_at',
            'deleted_at',
        ]);

        $clone->name = $orig->name . ' (Copy)';
        $clone->uuid = (string) Str::uuid();
        $clone->public_id = QRCode::generateUniquePublicId();
        $clone->scan_count = 0;
        $clone->status = 'active';
        $clone->save();

        if ($orig->design) {
            $designClone = $orig->design->replicate(['qr_code_id', 'created_at', 'updated_at']);
            $designClone->qr_code_id = $clone->id;
            $designClone->save();
            $clone->design_id = $designClone->id;
            $clone->save();
        }

        if ($orig->content) {
            $contentClone = $orig->content->replicate(['qr_code_id', 'created_at', 'updated_at']);
            $contentClone->qr_code_id = $clone->id;
            $contentClone->save();
        }

        if ($orig->tags->isNotEmpty()) {
            $clone->tags()->sync($orig->tags->pluck('id'));
        }

        session()->flash('success', "Duplicated '{$orig->name}' as '{$clone->name}'.");
    }

    public function openMoveModal(int $id): void
    {
        $qr = QRCode::findOrFail($id);
        $this->movingId = $id;
        $this->targetFolderId = $qr->folder_id;
    }

    public function saveMoveFolder(): void
    {
        if ($this->movingId) {
            $qr = QRCode::findOrFail($this->movingId);
            $qr->folder_id = $this->targetFolderId ? (int) $this->targetFolderId : null;
            $qr->save();
            session()->flash('success', 'QR code moved to folder.');
        }

        $this->movingId = null;
        $this->targetFolderId = null;
    }

    public function cancelMoveModal(): void
    {
        $this->movingId = null;
        $this->targetFolderId = null;
    }

    public function trash(int $id): void
    {
        $qr = QRCode::findOrFail($id);
        $qr->delete();

        session()->flash('success', "QR code '{$qr->name}' moved to trash.");
    }

    public function restore(int $id): void
    {
        $qr = QRCode::onlyTrashed()->findOrFail($id);
        $qr->restore();

        session()->flash('success', "QR code '{$qr->name}' restored.");
    }

    public function forceDelete(int $id): void
    {
        $qr = QRCode::onlyTrashed()->findOrFail($id);
        $name = $qr->name;
        $qr->forceDelete();

        session()->flash('success', "QR code '{$name}' permanently deleted.");
    }

    // Bulk Actions
    public function bulkTrash(): void
    {
        if (empty($this->selected)) {
            return;
        }

        $count = QRCode::whereIn('id', $this->selected)->count();
        QRCode::whereIn('id', $this->selected)->delete();

        $this->selected = [];
        $this->selectAll = false;
        session()->flash('success', "{$count} QR code(s) moved to trash.");
    }

    public function bulkRestore(): void
    {
        if (empty($this->selected)) {
            return;
        }

        $count = QRCode::onlyTrashed()->whereIn('id', $this->selected)->count();
        QRCode::onlyTrashed()->whereIn('id', $this->selected)->restore();

        $this->selected = [];
        $this->selectAll = false;
        session()->flash('success', "{$count} QR code(s) restored.");
    }

    public function bulkForceDelete(): void
    {
        if (empty($this->selected)) {
            return;
        }

        $count = QRCode::onlyTrashed()->whereIn('id', $this->selected)->count();
        QRCode::onlyTrashed()->whereIn('id', $this->selected)->forceDelete();

        $this->selected = [];
        $this->selectAll = false;
        session()->flash('success', "{$count} QR code(s) permanently deleted.");
    }

    public function bulkArchive(): void
    {
        if (empty($this->selected)) {
            return;
        }

        $count = QRCode::whereIn('id', $this->selected)->update(['status' => 'archived']);
        $this->selected = [];
        $this->selectAll = false;
        session()->flash('success', "{$count} QR code(s) archived.");
    }

    public function bulkFavorite(): void
    {
        if (empty($this->selected)) {
            return;
        }

        $count = QRCode::whereIn('id', $this->selected)->update(['is_favorite' => true]);
        $this->selected = [];
        $this->selectAll = false;
        session()->flash('success', "{$count} QR code(s) marked as favorite.");
    }

    public function bulkMoveToFolder(?int $folderId): void
    {
        if (empty($this->selected)) {
            return;
        }

        $folder = $folderId ? QRFolder::find($folderId) : null;
        $count = QRCode::whereIn('id', $this->selected)->update(['folder_id' => $folderId]);

        $this->selected = [];
        $this->selectAll = false;
        session()->flash('success', "{$count} QR code(s) moved to folder " . ($folder ? "'{$folder->name}'" : 'Root') . '.');
    }

    // Folder Management
    public function openCreateFolderModal(): void
    {
        $this->folderModalOpen = true;
        $this->newFolderName = '';
        $this->newFolderColor = '#2563eb';
        $this->newFolderIcon = 'bi-folder';
    }

    public function createFolder(): void
    {
        $this->validate([
            'newFolderName' => 'required|string|min:1|max:60|unique:qr_folders,name',
            'newFolderColor' => 'required|string|max:20',
            'newFolderIcon' => 'required|string|max:50',
        ]);

        QRFolder::create([
            'name' => $this->newFolderName,
            'color' => $this->newFolderColor,
            'icon' => $this->newFolderIcon,
        ]);

        $this->folderModalOpen = false;
        $this->newFolderName = '';
        session()->flash('success', 'Folder created successfully.');
    }

    public function deleteFolder(int $folderId): void
    {
        $folder = QRFolder::findOrFail($folderId);
        QRCode::where('folder_id', $folderId)->update(['folder_id' => null]);
        $name = $folder->name;
        $folder->delete();

        if ($this->folderId == (string) $folderId) {
            $this->folderId = 'all';
        }

        session()->flash('success', "Folder '{$name}' deleted. Contained QR codes were unassigned.");
    }

    public function render(): View
    {
        $generatorService = app(QRGeneratorService::class);
        $query = $this->buildQuery();

        /** @var LengthAwarePaginator $qrCodes */
        $qrCodes = $query->paginate($this->perPage);

        // Pre-generate thumbnail Data URIs for items in the current page
        $thumbnails = [];
        foreach ($qrCodes as $qr) {
            try {
                $thumbnails[$qr->id] = $generatorService->generateDataUriForModel($qr, ['size' => 180]);
            } catch (\Throwable) {
                $thumbnails[$qr->id] = null;
            }
        }

        $stats = [
            'total' => QRCode::count(),
            'active' => QRCode::where('status', 'active')->count(),
            'dynamic' => QRCode::where('mode', 'dynamic')->count(),
            'static' => QRCode::where('mode', 'static')->count(),
            'favorites' => QRCode::where('is_favorite', true)->count(),
            'trash' => QRCode::onlyTrashed()->count(),
        ];

        $categories = QRCategory::orderBy('sort_order')->get();
        $folders = QRFolder::withCount('qrCodes')->orderBy('name')->get();
        $tags = QRTag::withCount('qrCodes')->orderBy('name')->get();

        return view('livewire.qr.qr-library', [
            'qrCodes' => $qrCodes,
            'thumbnails' => $thumbnails,
            'stats' => $stats,
            'categories' => $categories,
            'folders' => $folders,
            'tags' => $tags,
        ]);
    }

    protected function buildQuery()
    {
        if ($this->status === 'trash') {
            $query = QRCode::onlyTrashed();
        } else {
            $query = QRCode::query();

            if ($this->status !== 'all') {
                $query->where('status', $this->status);
            }
        }

        if (trim($this->search) !== '') {
            $query->search($this->search);
        }

        if ($this->mode !== 'all') {
            $query->where('mode', $this->mode);
        }

        if ($this->type !== 'all') {
            $query->where('type', $this->type);
        }

        if ($this->categoryId !== 'all') {
            $query->where('category_id', $this->categoryId);
        }

        if ($this->folderId !== 'all') {
            if ($this->folderId === 'none') {
                $query->whereNull('folder_id');
            } else {
                $query->where('folder_id', (int) $this->folderId);
            }
        }

        if ($this->tagId !== 'all') {
            $query->whereHas('tags', fn($q) => $q->where('qr_tags.id', (int) $this->tagId));
        }

        if ($this->onlyFavorites) {
            $query->where('is_favorite', true);
        }

        // Sorting
        match ($this->sort) {
            'oldest' => $query->orderBy('created_at', 'asc'),
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            'most_scanned' => $query->orderBy('scan_count', 'desc'),
            'least_scanned' => $query->orderBy('scan_count', 'asc'),
            'updated' => $query->orderBy('updated_at', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        return $query->with(['category', 'folder', 'tags', 'design']);
    }
}
