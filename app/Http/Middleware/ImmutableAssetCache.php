<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica caché inmutable (1 año) a los assets servidos por la app bajo /storage.
 * Las URLs de imágenes son únicas por subida, así que son candidatas a immutable.
 * Laravel Cloud respeta este Cache-Control y lo propaga a su red CDN.
 */
class ImmutableAssetCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('storage/*')) {
            $response->headers->set('Cache-Control', 'public, max-age=31536000, immutable');
            $response->headers->set('Expires', now()->addYear()->toRfc7231String());
        }

        return $response;
    }
}
