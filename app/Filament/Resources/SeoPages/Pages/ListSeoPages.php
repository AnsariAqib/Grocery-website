<?php

namespace App\Filament\Resources\SeoPages\Pages;

use App\Filament\Resources\SeoPages\SeoPageResource;
use Filament\Resources\Pages\ListRecords;

class ListSeoPages extends ListRecords
{
    protected static string $resource = SeoPageResource::class;

    public function getSubheading(): ?string
    {
        return 'Blank fields keep the page\'s built-in text. Product pages are tuned on each product, under Products → edit → SEO.';
    }
}
