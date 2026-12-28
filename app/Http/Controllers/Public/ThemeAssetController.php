<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class ThemeAssetController extends Controller
{
    public function stylesheet(string $slug): Response
    {
        abort_unless(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1, 404);

        $path = base_path("themes/{$slug}/theme.css");
        abort_unless(File::isFile($path), 404);

        return response((string) File::get($path), 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
