<?php

$proxies = env('TRUSTED_PROXIES');

return [
    // Dibaca middleware saat request; tetap berlaku setelah config:cache.
    'proxies' => $proxies ? ($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies))) : [],
];
