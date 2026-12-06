<?php

namespace App\Services\Portal;

final class PortalNameCorrection
{
    public function matchesFormatting(string $reference, string $candidate): bool
    {
        $normalize = fn (string $name) => preg_replace('/[\p{Z}\p{P}\s]+/u', '', mb_strtolower($name));
        $normalized = $normalize($reference);

        return is_string($normalized) && $normalized !== '' && $normalized === $normalize($candidate);
    }
}
