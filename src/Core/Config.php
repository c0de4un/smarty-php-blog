<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    private const ENV_FILE = '/.env';

    /** @var array<string,string> */
    private array $data = [];

    public function __construct(?string $path = null)
    {
        $this->load($path ?? dirname(__DIR__, 2) . self::ENV_FILE);
    }

    public function load(string $path): void
    {
        if (! is_file($path) || ! is_readable($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }


        foreach ($lines as $line) {
            $pair = $this->parseLine($line);

            if ($pair === null) {
                continue;
            }

            [$key, $value] = $pair;
            $this->data[$key] = $value;
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->data)) {
            return $this->data[$key];
        }

        $env = getenv($key);

        return $env === false ? $default : $env;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data) || getenv($key) !== false;
    }

    /**
     * @return array<string,string>|null
     */
    private function parseLine(string $line): ?array
    {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            return null;
        }
        if (str_starts_with($line, 'export ')) {
            $line = trim(substr($line, 7));
        }


        $separator = strpos($line, '=');
        if ($separator === false) {
            return null;
        }


        $key = trim(substr($line, 0, $separator));
        if ($key === '') {
            return null;
        }


        $value = trim(substr($line, $separator + 1));
        return [$key, $this->stripQuotes($value)];
    }

    private function stripQuotes(string $value): string
    {
        $length = strlen($value);
        if ($length < 2) {
            return $value;
        }

        $first = $value[0];
        $last = $value[$length - 1];
        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
            return substr($value, 1, -1);
        }

        return $value;
    }
}
