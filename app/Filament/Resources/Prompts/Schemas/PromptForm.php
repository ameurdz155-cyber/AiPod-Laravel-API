<?php

namespace App\Filament\Resources\Prompts\Schemas;

use App\Models\Category;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PromptForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Prompt Template Information')
                    ->schema([
                        Select::make('category_id')
                            ->label('Category')
                            ->options(Category::where('is_active', true)->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),

                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('positive_prompt')
                            ->label('Positive Prompt')
                            ->required()
                            ->rows(5)
                            ->columnSpanFull()
                            ->helperText('Use {prompt} as a placeholder that will be replaced with user input.')
                            ->placeholder('e.g., A beautiful landscape of {prompt} at sunset'),

                        Textarea::make('negative_prompt')
                            ->label('Negative Prompt')
                            ->rows(5)
                            ->columnSpanFull()
                            ->helperText('Use {prompt} as a placeholder that will be replaced with user input.')
                            ->placeholder('e.g., blurry, low quality, {prompt}'),

                        FileUpload::make('image')
                            ->label('Template Preview Image (16:9 Ratio)')
                            ->image()
                            ->directory('assets/prompts')
                            ->disk('public')
                            ->imageResizeMode('cover')
                            ->imageCropAspectRatio('16:9')
                            ->imageResizeTargetWidth('1920')
                            ->imageResizeTargetHeight('1080')
                            ->maxSize(5120)
                            ->helperText('Upload a 16:9 ratio image. It will be automatically resized to 1920x1080px. Max size: 5MB')
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->inline(false),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
            ]);
    }
}
