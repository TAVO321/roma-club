<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Base pública para imágenes
    |--------------------------------------------------------------------------
    |
    | Permite reescribir el origen de las URLs de imágenes, logos e iconos
    | hacia un bucket/CDN sin tocar los datos de la base de datos. Útil al
    | migrar de un dominio a otro.
    |
    */
    'public_url' => env('IMAGES_PUBLIC_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Asumir que las variantes WebP existen
    |--------------------------------------------------------------------------
    |
    | Cuando está activo, el sistema no realiza peticiones HEAD síncronas para
    | verificar si una variante WebP remota existe. Esto reduce drásticamente
    | el TTFB en producción con bucket, asumiendo que uploadImage() o
    | images:optimize generaron las variantes. Si una variante no existe, el
    | navegador recibe 404 y usa la imagen original como fallback.
    |
    */
    'assume_variants_exist' => env('IMAGES_ASSUME_VARIANTS_EXIST', false),
];
