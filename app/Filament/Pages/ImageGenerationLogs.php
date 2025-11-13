<?php

namespace App\Filament\Pages;

use App\Models\ImageGenerationLog;
use Filament\Pages\Page;

class ImageGenerationLogs extends Page
{
    protected static ?string $navigationLabel = 'Image Generation Logs';

    protected string $view = 'filament.pages.image-generation-logs';

    protected static ?int $navigationSort = 10;
    
    protected static bool $shouldRegisterNavigation = false;

    public $logs = [];
    
    public function mount(): void
    {
        $this->logs = ImageGenerationLog::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get()
            ->toArray();
    }
}
