<?php

declare(strict_types=1);

namespace YusufSaif\LaravelOpsCore\Support;

final class MetadataRedactor
{
    /** @var list<string> */
    private const SENSITIVE_KEY_FRAGMENTS = [
        'password',
        'passwd',
        'secret',
        'token',
        'api_key',
        'apikey',
        'authorization',
        'auth',
        'cookie',
        'session',
        'dsn',
        'credential',
        'private_key',
        'access_key',
    ];

    public function __construct(
        private readonly int $maxStringLength = 500,
    ) {}

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    public function redact(array $metadata): array
    {
        $sanitized = [];

        foreach ($metadata as $key => $value) {
            $stringKey = (string) $key;

            if ($this->isSensitiveKey($stringKey)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            $sanitized[$key] = $this->sanitizeValue($value);
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private function sanitizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->redact($value);
        }

        if (is_string($value)) {
            if (mb_strlen($value) > $this->maxStringLength) {
                return mb_substr($value, 0, $this->maxStringLength).'...[TRUNCATED]';
            }

            return $value;
        }

        if (is_int($value) || is_float($value) || is_bool($value) || $value === null) {
            return $value;
        }

        return '[UNSERIALIZABLE]';
    }
}
