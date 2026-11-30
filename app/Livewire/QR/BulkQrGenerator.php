<?php

namespace App\Livewire\QR;

use App\Models\QRCategory;
use App\Models\QRFolder;
use App\Services\QR\QRBulkGeneratorService;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class BulkQrGenerator extends Component
{
    use WithFileUploads;

    public string $inputMethod = 'text'; // 'text' or 'csv'
    public string $rawText = "Summer Promo A, https://example.com/summer-a\nSummer Promo B, https://example.com/summer-b\nSummer Promo C, https://example.com/summer-c";
    public $csvFile = null;

    public string $defaultMode = 'dynamic'; // dynamic or static
    public ?int $targetFolderId = null;
    public ?int $targetCategoryId = null;

    // Design options
    public string $foregroundColor = '#1e293b';
    public string $backgroundColor = '#ffffff';
    public string $moduleShape = 'square';
    public string $eyeShape = 'square';

    // State
    public array $parsedItems = [];
    public int $validCount = 0;
    public int $invalidCount = 0;
    public bool $isParsed = false;
    public bool $isCompleted = false;
    public int $generatedCount = 0;
    public ?string $zipFilename = null;

    public function loadSampleData(): void
    {
        $this->rawText = "VIP Ticket #101, https://event.local/tickets/101\nVIP Ticket #102, https://event.local/tickets/102\nVIP Ticket #103, https://event.local/tickets/103\nVIP Ticket #104, https://event.local/tickets/104\nVIP Ticket #105, https://event.local/tickets/105";
        $this->inputMethod = 'text';
    }

    public function parse(QRBulkGeneratorService $bulkService): void
    {
        $raw = '';

        if ($this->inputMethod === 'csv' && $this->csvFile) {
            $this->validate([
                'csvFile' => 'required|file|mimes:csv,txt|max:5120',
            ]);
            $raw = file_get_contents($this->csvFile->getRealPath());
        } else {
            $this->validate([
                'rawText' => 'required|string|min:3',
            ]);
            $raw = $this->rawText;
        }

        $this->parsedItems = $bulkService->parseInput($raw, $this->defaultMode, 'url');
        $this->validCount = count(array_filter($this->parsedItems, fn($i) => $i['is_valid']));
        $this->invalidCount = count($this->parsedItems) - $this->validCount;
        $this->isParsed = true;
        $this->isCompleted = false;

        if ($this->validCount === 0) {
            session()->flash('error', 'No valid rows found to generate. Please verify format.');
        } else {
            session()->flash('success', "Parsed {$this->validCount} valid QR item(s).");
        }
    }

    public function generate(QRBulkGeneratorService $bulkService): void
    {
        $validItems = array_values(array_filter($this->parsedItems, fn($i) => $i['is_valid']));

        if (empty($validItems)) {
            session()->flash('error', 'No valid items to generate.');
            return;
        }

        $designOptions = [
            'foreground_color' => $this->foregroundColor,
            'background_color' => $this->backgroundColor,
            'module_shape' => $this->moduleShape,
            'eye_shape' => $this->eyeShape,
        ];

        $result = $bulkService->generateBatch(
            $validItems,
            $designOptions,
            $this->targetFolderId,
            $this->targetCategoryId
        );

        $zipPath = $bulkService->createZipArchive($result['created']);
        $this->zipFilename = basename($zipPath);
        $this->generatedCount = $result['count'];
        $this->isCompleted = true;

        session()->flash('success', "Batch generation completed! Generated {$this->generatedCount} QR codes.");
    }

    public function resetBatch(): void
    {
        $this->isParsed = false;
        $this->isCompleted = false;
        $this->parsedItems = [];
        $this->validCount = 0;
        $this->invalidCount = 0;
        $this->zipFilename = null;
    }

    public function render(): View
    {
        $folders = QRFolder::orderBy('name')->get();
        $categories = QRCategory::orderBy('sort_order')->get();

        return view('livewire.qr.bulk-qr-generator', [
            'folders' => $folders,
            'categories' => $categories,
        ]);
    }
}
