<?php

declare(strict_types=1);

use App\Actions\CountSmsSegments;

test('counts segments', function (string $text, int $expected): void {
    expect(app(CountSmsSegments::class)->handle($text))->toBe($expected);
})->with([
    '160 gsm characters fit one segment' => [str_repeat('a', 160), 1],
    '161 gsm characters need two' => [str_repeat('a', 161), 2],
    '306 gsm characters fit two' => [str_repeat('a', 306), 2],
    '307 gsm characters need three' => [str_repeat('a', 307), 3],
    'extension characters count twice' => [str_repeat('€', 80), 1],
    'one extension character too many' => [str_repeat('€', 81), 2],
    'the cedi sign switches to ucs-2' => ['Pay ₵5', 1],
    '70 ucs-2 characters fit one segment' => [str_repeat('₵', 70), 1],
    '71 ucs-2 characters need two' => [str_repeat('₵', 71), 2],
    'an emoji is two code units' => [str_repeat('😀', 35), 1],
    'one emoji too many' => [str_repeat('😀', 36), 2],
]);
