<?php

namespace App\Http\Controllers;

use App\Models\Catalogue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CatalogueController extends Controller
{
    /**
     * Streams the current master catalogue for a download button.
     *
     * The storefront only ever calls this when the shared `catalogues` prop
     * says a file exists, so a 404 here means the row was unpublished or the
     * file removed between page load and click.
     */
    public function download(string $type): Response
    {
        abort_unless(array_key_exists($type, Catalogue::TYPES), 404);

        $catalogue = Catalogue::forType($type);

        abort_if($catalogue === null, 404);

        // Remote URLs are served as-is.
        if (str_starts_with($catalogue->file, 'http://') || str_starts_with($catalogue->file, 'https://')) {
            return redirect()->away($catalogue->file_url);
        }

        // Static paths ("/assets/…", "/uploads/…") live directly under public/.
        if (str_starts_with($catalogue->file, '/')) {
            $fullPath = public_path(ltrim($catalogue->file, '/'));

            abort_unless(is_file($fullPath), 404);

            return response()->download($fullPath, $catalogue->download_name);
        }

        $disk = Storage::disk('public_uploads');

        abort_unless($disk->exists($catalogue->file), 404);

        return $disk->download($catalogue->file, $catalogue->download_name);
    }
}
