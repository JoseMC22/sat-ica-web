<?php

declare(strict_types=1);

/**
 * SQL kit runner (Laravel 13 has no `artisan db --file=`).
 *
 * Executes SQL files from database/mysql/ against the default database
 * connection using the app's configured credentials. Handles DELIMITER
 * blocks (procedures) and drops comment lines.
 *
 * Usage (cPanel terminal / SSH):
 *   php scripts/deploy/sql/run.php database/mysql/02_indexes.sql \
 *       database/mysql/03_views.sql database/mysql/04_procedures.sql
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (\PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

$paths = array_slice($argv, 1);

if ($paths === []) {
    fwrite(STDERR, "Usage: php scripts/deploy/sql/run.php <file.sql> [more.sql ...]\n");

    exit(1);
}

require __DIR__ . '/../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/**
 * Split a file that may contain DELIMITER // blocks into individual
 * statements PDO can run one by one. Comment lines are dropped.
 */
$splitStatements = static function (string $sql): array {
    $lines = array_filter(
        explode("\n", $sql),
        static fn (string $line): bool => trim($line) !== ''
            && ! str_starts_with(ltrim($line), '--'),
    );

    $clean      = implode("\n", $lines);
    $statements = [];
    $buffer     = '';
    $delimiter  = ';';

    foreach (preg_split('/\R/', $clean) as $line) {
        if (preg_match('/^DELIMITER\s+(\S+)\s*$/i', $line, $m) === 1) {
            $delimiter = $m[1];

            continue;
        }

        $buffer .= "\n" . $line;

        if (str_ends_with(rtrim($buffer), $delimiter) && rtrim($buffer) !== '') {
            $body         = rtrim($buffer);
            $body         = substr($body, 0, strlen($body) - strlen($delimiter));
            $statements[] = trim($body);
            $buffer       = '';
        }
    }

    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }

    return array_values(array_filter($statements, static fn (string $s): bool => trim($s) !== ''));
};

foreach ($paths as $path) {
    $full = base_path($path);

    if (! is_file($full)) {
        fwrite(STDERR, "Missing file: {$full}\n");

        exit(1);
    }

    $sql = file_get_contents($full);

    if ($sql === false || trim($sql) === '') {
        fwrite(STDERR, "Empty file: {$path}\n");

        exit(1);
    }

    $statements = $splitStatements($sql);
    $applied    = 0;

    foreach ($statements as $statement) {
        $statement = trim($statement);

        try {
            DB::statement($statement);
            $applied++;
        } catch (Throwable $e) {
            fwrite(STDERR, "FAILED in {$path}:\n  " . mb_substr($statement, 0, 140) . "\n  " . $e->getMessage() . "\n");

            exit(1);
        }
    }

    echo "OK: {$path} ({$applied} statements)\n";
}
