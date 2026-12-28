<?php

namespace App\Http\Middleware;

use App\Support\Presets\PresetManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePresetFeature
{
    public function __construct(private readonly PresetManager $presets) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless($this->presets->hasFeature($feature), 404);

        return $next($request);
    }
}
