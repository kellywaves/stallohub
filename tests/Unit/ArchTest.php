<?php

declare(strict_types=1);

arch()->preset()->php();
arch()->preset()->security();
arch()->preset()->laravel()->ignoring([
    'App\Notifications\Messages',
    'App\Notifications\Channels',
]);
