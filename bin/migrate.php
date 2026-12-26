<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;

require dirname(__DIR__) . '/vendor/autoload.php';

$schemaPath = dirname(__DIR__) . '/database/schema.sql';

if (! is_file($schemaPath)) {
    fwrite(STDERR, sprintf('Schema file not found: %s%s', $schemaPath, PHP_EOL));
    exit(1);
}

$sql = (string) file_get_contents($schemaPath);

// Strip SQL line comments, then split the script into individual statements.
$lines = array_filter(
    preg_split('/\R/', $sql) ?: [],
    static fn (string $line): bool => ! str_starts_with(trim($line), '--'),
);

$statements = array_filter(
    array_map('trim', explode(';', implode("\n", $lines))),
    static fn (string $statement): bool => $statement !== '',
);

$config = new Config();
$database = new Database($config);

try {
    foreach ($statements as $statement) {
        $database->connection()->exec($statement);
    }

    fwrite(STDOUT, 'Schema migrated successfully' . PHP_EOL);
} catch (\Throwable $e) {
    fwrite(STDERR, sprintf('Migration failed: %s%s', $e->getMessage(), PHP_EOL));
    exit(1);
}
