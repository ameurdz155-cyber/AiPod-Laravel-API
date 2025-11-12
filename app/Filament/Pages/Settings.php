<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 999;

    public ?array $data = [];

    public function getView(): string
    {
        return 'filament.pages.settings';
    }

    public function mount(): void
    {
        $this->form->fill([
            'image_generation_model' => Setting::get('image_generation_model', 'gemini-2.5-flash-image'),
            'upscale_model' => Setting::get('upscale_model', 'imagen-03-002'),
            'maintenance_mode' => (bool) Setting::get('maintenance_mode', false),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('image_generation_model')
                    ->label('Image Generation Model')
                    ->options([
                        'gemini-2.5-flash-image' => 'Gemini 2.5 Flash Image',
                    ])
                    ->default('gemini-2.5-flash-image')
                    ->required()
                    ->native(false),
                    
                Select::make('upscale_model')
                    ->label('Upscale Model')
                    ->options([
                        'imagen-03-002' => 'Imagen 03-002',
                    ])
                    ->default('imagen-03-002')
                    ->required()
                    ->native(false),
                    
                Toggle::make('maintenance_mode')
                    ->label('Maintenance Mode')
                    ->helperText('Enable maintenance mode to restrict access to the application')
                    ->default(false),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::set('image_generation_model', $data['image_generation_model']);
        Setting::set('upscale_model', $data['upscale_model']);
        Setting::set('maintenance_mode', $data['maintenance_mode'] ? '1' : '0');

        Notification::make()
            ->success()
            ->title('Settings updated')
            ->body('Your settings have been saved successfully.')
            ->send();
    }
}
