<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

/**
 * The CREATE TABLE statement the real migration sends to MySQL. Pretending needs no server, so
 * this holds in the default SQLite run too; CI migrates against a real MySQL and MariaDB.
 */
function mysqlPreferencesTable(string $keyType): string
{
    config()->set('database.connections.pretend', [
        'driver' => 'mysql',
        'database' => 'pretend',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
    ]);
    config()->set('notification-delivery.keys', [
        'primary_key_type' => $keyType,
        'notifiable_morph_key_type' => $keyType,
    ]);

    $migration = require __DIR__.'/../../database/migrations/0001_01_01_000002_create_notification_preferences_table.php';

    $default = DB::getDefaultConnection();
    DB::setDefaultConnection('pretend');

    try {
        $queries = DB::connection('pretend')->pretend(fn () => $migration->up());
    } finally {
        DB::setDefaultConnection($default);
    }

    return $queries[0]['query'];
}

it('keeps the unique preference within the 3072 bytes MySQL allows an index', function (string $keyType, int $channel) {
    $sql = mysqlPreferencesTable($keyType);
    $bytes = 0;

    foreach (['notifiable_type', 'notifiable_id', 'type', 'channel'] as $column) {
        expect(preg_match("/`{$column}` (?:(?:var)?char\((\d+)\)|bigint)/", $sql, $match))->toBe(1);

        $bytes += isset($match[1]) ? (int) $match[1] * 4 : 8;
    }

    // 255 for an integer key is the schema every existing installation has.
    expect($bytes)->toBeLessThanOrEqual(3072)
        ->and($sql)->toContain("`channel` varchar({$channel})");
})->with([
    'id' => ['id', 255],
    'uuid' => ['uuid', 191],
    'ulid' => ['ulid', 191],
]);
