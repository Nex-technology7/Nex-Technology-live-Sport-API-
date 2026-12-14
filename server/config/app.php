<?php
declare(strict_types=1);
return [
    'name' => getenv('APP_NAME') ?: 'Nex Sports API',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => getenv('APP_DEBUG') === 'true',
    'url' => getenv('APP_URL') ?: 'https://nex-sports-api.vercel.app',
    'sports' => [
        'football' => ['name' => 'Football / Soccer', 'provider_sport' => 'Soccer'],
        'basketball' => ['name' => 'Basketball', 'provider_sport' => 'Basketball'],
        'tennis' => ['name' => 'Tennis', 'provider_sport' => 'Tennis'],
        'cricket' => ['name' => 'Cricket', 'provider_sport' => 'Cricket'],
        'hockey' => ['name' => 'Ice Hockey', 'provider_sport' => 'Ice Hockey'],
        'american-football' => ['name' => 'American Football', 'provider_sport' => 'American Football'],
        'baseball' => ['name' => 'Baseball', 'provider_sport' => 'Baseball'],
        'formula-1' => ['name' => 'Formula 1', 'provider_sport' => 'Motorsport'],
        'rugby' => ['name' => 'Rugby', 'provider_sport' => 'Rugby'],
        'volleyball' => ['name' => 'Volleyball', 'provider_sport' => 'Volleyball'],
        'golf' => ['name' => 'Golf', 'provider_sport' => 'Golf'],
        'mma' => ['name' => 'MMA', 'provider_sport' => 'MMA'],
        'boxing' => ['name' => 'Boxing', 'provider_sport' => 'Boxing'],
        'athletics' => ['name' => 'Athletics', 'provider_sport' => 'Athletics'],
        'cycling' => ['name' => 'Cycling', 'provider_sport' => 'Cycling'],
        'handball' => ['name' => 'Handball', 'provider_sport' => 'Handball'],
        'esports' => ['name' => 'Esports', 'provider_sport' => 'Esports'],
    ],
    'cache_ttl' => [
        'live' => 20, 'fixtures' => 300, 'match' => 30, 'standings' => 300,
        'team' => 43200, 'player' => 43200, 'history' => 86400, 'competition' => 86400,
    ],
];
