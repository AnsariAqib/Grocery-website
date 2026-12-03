<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Filament\Helpers\IconHelper;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Client Review Details')
                ->description('Add or edit customer reviews shown in the "What Our Customers Are Saying" section on the Home Page.')
                ->columnSpanFull()
                ->schema([
                    Textarea::make('quote')
                        ->label('Customer Review / Feedback')
                        ->rows(4)
                        ->required()
                        ->maxLength(600)
                        ->placeholder('Example: The spices are super fresh and aromatic. Delivery was on time and packaging was neat.')
                        ->helperText('Write what the customer said. Quotation marks are added automatically on the card.')
                        ->columnSpanFull(),

                    TextInput::make('name')
                        ->label('Customer Name')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('e.g. Rajesh Patel')
                        ->helperText('Full name shown below the review.'),

                    TextInput::make('role')
                        ->label('City or Role')
                        ->maxLength(255)
                        ->placeholder('e.g. Bareilly, UP  or  Regular Buyer')
                        ->helperText('Shown right under the customer name.'),

                    Select::make('rating')
                        ->label('Star Rating')
                        ->options([
                            5 => '★★★★★  (5 Stars)',
                            4 => '★★★★☆  (4 Stars)',
                            3 => '★★★☆☆  (3 Stars)',
                            2 => '★★☆☆☆  (2 Stars)',
                            1 => '★☆☆☆☆  (1 Star)',
                        ])
                        ->default(5)
                        ->native(false)
                        ->required()
                        ->helperText('How many stars to show on the card.'),

                    Select::make('icon')
                        ->label('Avatar Icon')
                        ->options(IconHelper::getFontAwesomeSolidIcons())
                        ->allowHtml()
                        ->searchable()
                        ->default('fa-user-tie')
                        ->helperText('Icon shown in the round avatar circle.'),

                    TextInput::make('tag')
                        ->label('Tag / Label (Optional)')
                        ->maxLength(40)
                        ->placeholder('e.g. Verified Buyer')
                        ->helperText('Optional label if City/Role is left empty.'),

                    TextInput::make('sort_order')
                        ->label('Display Order')
                        ->numeric()
                        ->default(0)
                        ->helperText('Lower numbers appear first (0, 1, 2...).'),

                    Toggle::make('is_active')
                        ->label('Show on Home Page')
                        ->helperText('Turn OFF to hide this review from the website without deleting it.')
                        ->default(true)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }
}
