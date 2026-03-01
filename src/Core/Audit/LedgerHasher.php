<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Audit;

class LedgerHasher
{
    /**
     * @param array<string, mixed> $payload
     */
    public function canonicalJson(array $payload): string
    {
        $normalized = $this->normalize($payload);

        return (string) json_encode(
            $normalized,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function payloadHash(array $payload): string
    {
        return hash('sha256', $this->canonicalJson($payload));
    }

    public function entryHash(string $previousHash, string $payloadHash): string
    {
        return hash('sha256', $previousHash . $payloadHash);
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    private function normalize(mixed $value): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }

        if ($this->isList($value)) {
            foreach ($value as $index => $item) {
                $value[$index] = $this->normalize($item);
            }

            return $value;
        }

        ksort($value);

        foreach ($value as $key => $item) {
            $value[$key] = $this->normalize($item);
        }

        return $value;
    }

    /**
     * @param array<mixed> $value
     */
    private function isList(array $value): bool
    {
        if (\function_exists('array_is_list')) {
            return array_is_list($value);
        }

        return array_keys($value) === range(0, \count($value) - 1);
    }
}
