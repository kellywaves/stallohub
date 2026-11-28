<?php

declare(strict_types=1);

namespace App\Actions;

/**
 * How many SMS segments a text takes, which is what the provider bills. Plain text uses the GSM-7
 * alphabet: 160 characters in one segment, 153 per segment when split, with ^{}\[~]|€ and form feed
 * counting twice. Any other character (₵, emoji, most accents) switches the whole text to UCS-2:
 * 70 UTF-16 code units in one segment, 67 per segment when split.
 */
final readonly class CountSmsSegments
{
    private const string GSM_BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    private const string GSM_EXTENSION = "^{}\\[~]|€\f";

    public function handle(string $text): int
    {
        $septets = $this->gsmSeptets($text);

        if ($septets !== null) {
            return $septets <= 160 ? 1 : (int) ceil($septets / 153);
        }

        $codeUnits = intdiv(mb_strlen(mb_convert_encoding($text, 'UTF-16BE', 'UTF-8'), '8bit'), 2);

        return $codeUnits <= 70 ? 1 : (int) ceil($codeUnits / 67);
    }

    /**
     * The text's length in GSM-7 septets, or null when a character is outside the alphabet.
     */
    private function gsmSeptets(string $text): ?int
    {
        $septets = 0;

        foreach (mb_str_split($text) as $character) {
            if (str_contains(self::GSM_BASIC, $character)) {
                $septets++;
            } elseif (str_contains(self::GSM_EXTENSION, $character)) {
                $septets += 2;
            } else {
                return null;
            }
        }

        return $septets;
    }
}
