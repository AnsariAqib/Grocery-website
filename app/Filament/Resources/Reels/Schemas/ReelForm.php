<?php

namespace App\Filament\Resources\Reels\Schemas;

use App\Models\Reel;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ReelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('How to Use Reel')
                ->description('Add up to 6 reels shown in the "How to Use" section on the Home Page. Supports Video Upload or YouTube.')
                ->columnSpanFull()
                ->schema([
                    Select::make('source_type')
                        ->label('Video Source')
                        ->options(Reel::SOURCES)
                        ->default('upload')
                        ->live()
                        ->native(false)
                        ->required()
                        ->helperText('Choose how you want to add this reel.')
                        ->columnSpanFull(),

                    FileUpload::make('video_file')
                        ->label('Upload Reel Video (MP4 / WebM)')
                        ->disk('public_uploads')
                        ->directory('reels/videos')
                        ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                        ->maxSize(51200)
                        ->visible(fn (Get $get) => ($get('source_type') ?? 'youtube') === 'upload')
                        ->required(fn (Get $get) => ($get('source_type') ?? 'youtube') === 'upload')
                        ->helperText('Vertical 9:16 video plays smoothly on hover & click (max 50MB).')
                        ->columnSpanFull(),

                    TextInput::make('youtube_url')
                        ->label('YouTube Link (Shorts or Video)')
                        ->url()
                        ->visible(fn (Get $get) => ($get('source_type') ?? 'youtube') === 'youtube')
                        ->required(fn (Get $get) => ($get('source_type') ?? 'youtube') === 'youtube')
                        ->placeholder('https://www.youtube.com/shorts/XXXXXXXXXXX')
                        ->rule(static function (): Closure {
                            return static function (string $attribute, mixed $value, Closure $fail): void {
                                if (filled($value) && Reel::youtubeIdFrom($value) === null) {
                                    $fail('Please enter a valid YouTube Shorts or video link.');
                                }
                            };
                        })
                        ->helperText('Paste any YouTube Shorts, youtu.be, or watch?v= link.')
                        ->columnSpanFull(),

                    TextInput::make('title')
                        ->label('Reel Title')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('e.g. Marination Prep')
                        ->helperText('Short caption shown at the bottom of the reel card.'),

                    TextInput::make('sort_order')
                        ->label('Display Order')
                        ->numeric()
                        ->default(0)
                        ->helperText('Lower numbers appear first (0, 1, 2...).'),

                    FileUpload::make('cover_image')
                        ->label('Cover / Poster Image (9:16 Portrait)')
                        ->image()
                        ->disk('public_uploads')
                        ->directory('reels')
                        ->imagePreviewHeight('180')
                        ->maxSize(24000)
                        ->imageEditor()
                        ->imageEditorAspectRatios(['9:16'])
                        ->helperText('Optional for YouTube (auto thumbnail), recommended for Uploaded reels.')
                        ->columnSpanFull(),

                    Toggle::make('is_active')
                        ->label('Show on Home Page')
                        ->helperText('Turn OFF to hide this reel without deleting it.')
                        ->default(true)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }
}
