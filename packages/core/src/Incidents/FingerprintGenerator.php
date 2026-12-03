<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Incidents;

final class FingerprintGenerator
{
    public function forCheck(string $checkId, ?string $resource = null): string
    {
        return $this->hash(['check', $checkId, $resource ?? 'default']);
    }

    public function forSignal(string $source, string $identifier, ?string $resource = null): string
    {
        return $this->hash([$source, $identifier, $resource ?? 'default']);
    }

    /**
     * @param  list<string>  $parts
     */
    private function hash(array $parts): string
    {
        $normalized = array_map(
            static fn (string $part): string => strtolower(trim($part)),
            $parts,
        );

        return hash('sha256', implode('|', $normalized));
    }
}
