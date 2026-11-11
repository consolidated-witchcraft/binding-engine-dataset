<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

/** @internal */
final class Portable
{
    /** @param array<array-key, mixed> $data */
    public static function json(array $data): string
    {
        try {
            return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (\JsonException $exception) {
            throw new DatasetException('Invalid portable dataset: ' . $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<array-key, mixed> $data
     * @return array<array-key, mixed>
     */
    public static function canonical(array $data): array
    {
        if (!array_is_list($data)) {
            ksort($data, SORT_STRING);
        }
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::canonical($value);
            } elseif ($value !== null && !is_scalar($value)) {
                throw new DatasetException('Non-portable projection field: ' . $key);
            }
        }
        return $data;
    }
}
