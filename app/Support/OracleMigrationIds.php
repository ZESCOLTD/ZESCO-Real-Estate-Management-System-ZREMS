<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use Yajra\Oci8\Oci8Connection;

final class OracleMigrationIds
{
    public static function ensure(string $table, string $sequence, string $trigger): void
    {
        $connection = Schema::getConnection();

        if (! $connection instanceof Oci8Connection) {
            return;
        }

        $sequences = $connection->getSequence();
        $owner = strtoupper($connection->getSchema());
        $tableName = strtoupper($connection->getTablePrefix().$table);
        $triggerNames = array_map('strtoupper', [
            $connection->getTablePrefix().$trigger,
            $tableName.'_id_trg',
        ]);
        $existingTrigger = $connection->scalar(
            "select count(*) from all_triggers
             where owner = ? and table_owner = ? and table_name = ?
             and trigger_name in (?, ?) and status = 'ENABLED'",
            [$owner, $owner, $tableName, ...$triggerNames]
        );

        if ($existingTrigger) {
            return;
        }

        $grammar = $connection->getQueryGrammar();
        $sequenceName = $grammar->wrapTable($sequence);
        $triggerName = $grammar->wrapTable($trigger);

        if (! $sequences->exists($sequenceName)) {
            $sequences->create($sequenceName, max(1, (int) $connection->table($table)->max('id') + 1));
        }

        $connection->getTrigger()->autoIncrement($table, 'id', $triggerName, $sequenceName);
    }

    public static function dropSequence(string $sequence): void
    {
        $connection = Schema::getConnection();

        if ($connection instanceof Oci8Connection) {
            $connection->getSequence()->drop($connection->getQueryGrammar()->wrapTable($sequence));
        }
    }
}
