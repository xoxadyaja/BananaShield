<?php

namespace App\Console\Commands;

use DomainException;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use PDOException;

class CopyMysqlToPgsql extends Command
{
    protected $signature = 'db:copy-mysql-to-pgsql
        {--dry-run : Check table schemas and count source rows without writing}';

    protected $description = 'Copy BananaShield data from MySQL into empty, migrated PostgreSQL tables';

    // Copy parents first. Migrations and sessions belong to the destination installation.
    private const TABLE_KEYS = [
        'users' => 'id',
        'user_profiles' => 'id',
        'farm_profiles' => 'id',
        'farm_sections' => 'id',
        'model_versions' => 'id',
        'disease_classes' => 'id',
        'cases' => 'id',
        'follow_ups' => 'id',
        'case_images' => 'id',
        'predictions' => 'id',
        'professional_consultations' => 'id',
        'advisories' => 'id',
        'audit_logs' => 'id',
        'password_reset_tokens' => 'email',
        'cache' => 'key',
        'cache_locks' => 'key',
        'jobs' => 'id',
        'job_batches' => 'id',
        'failed_jobs' => 'id',
    ];

    private string $operation = 'connecting to the databases';

    public function handle(): int
    {
        try {
            $source = DB::connection('mysql_source');
            $target = DB::connection('pgsql');
            $dryRun = $this->option('dry-run');

            if (blank($source->getDatabaseName()) || blank($source->getConfig('username'))) {
                $this->error('Set MYSQL_SOURCE_DATABASE and MYSQL_SOURCE_USERNAME before running this command.');

                return self::FAILURE;
            }

            $source->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');

            $counts = $target->transaction(function () use ($source, $target, $dryRun) {
                if ($dryRun) {
                    $target->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
                }

                $schema = $target->scalar('SELECT current_schema()');
                if ($schema === null) {
                    throw new DomainException('Create the configured PostgreSQL schema and run Laravel migrations first.');
                }

                if (! $dryRun) {
                    $this->operation = 'locking the destination tables';
                    $tables = array_map(
                        fn (string $table) => $target->getQueryGrammar()->wrapTable("{$schema}.{$table}"),
                        array_keys(self::TABLE_KEYS),
                    );
                    $target->statement('LOCK TABLE '.implode(', ', $tables).' IN SHARE ROW EXCLUSIVE MODE');
                }

                [$counts, $plan] = $source->transaction(function () use ($source, $target, $schema, $dryRun) {
                    $plan = $this->buildPlan($source, $target, $schema);
                    $counts = [];

                    foreach ($plan as $table => [$booleans]) {
                        $this->operation = ($dryRun ? 'counting ' : 'copying ').$table;
                        $counts[$table] = $dryRun
                            ? $source->table($table)->count()
                            : $this->copyTable($source, $target, $schema, $table, $booleans);
                        if (! $dryRun && $table === 'farm_profiles') {
                            // Users and farms reference each other. Restore preferences once both exist.
                            $this->operation = 'restoring default farm preferences';
                            $source->table('users')->whereNotNull('default_farm_profile_id')
                                ->chunkById(500, function ($users) use ($target, $schema) {
                                    foreach ($users as $user) {
                                        $target->table("{$schema}.users")->where('id', $user->id)
                                            ->update(['default_farm_profile_id' => $user->default_farm_profile_id]);
                                    }
                                });
                        }
                    }

                    return [$counts, $plan];
                });

                if (! $dryRun) {
                    $this->operation = 'checking deferred foreign keys';
                    $target->statement('SET CONSTRAINTS ALL IMMEDIATE');

                    foreach ($plan as $table => [, $columns]) {
                        $this->operation = 'synchronizing sequences for '.$table;
                        foreach ($columns as $column) {
                            $this->advanceSequence($target, "{$schema}.{$table}", $column);
                        }
                    }
                }

                $this->operation = 'committing the destination transaction';

                return $counts;
            });
        } catch (DomainException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (PDOException $exception) {
            // Query exceptions can include raw bindings, including account and token data.
            $state = $exception->errorInfo[0] ?? $exception->getCode();
            $this->error("Database error while {$this->operation} (SQLSTATE {$state}).");

            return self::FAILURE;
        } finally {
            DB::purge('mysql_source');
        }

        $this->table(['Table', 'Rows'], array_map(null, array_keys($counts), array_values($counts)));
        $this->info($dryRun
            ? 'Dry run complete. Both databases were read-only.'
            : 'Copy complete. PostgreSQL sequences are ready for new inserts.');

        return self::SUCCESS;
    }

    private function buildPlan(Connection $source, Connection $target, string $schema): array
    {
        $this->operation = 'checking source table engines';
        $sourceTables = $source->table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', $source->getDatabaseName())
            ->whereIn('TABLE_NAME', array_keys(self::TABLE_KEYS))
            ->pluck('ENGINE', 'TABLE_NAME');

        $plan = [];
        foreach (self::TABLE_KEYS as $table => $key) {
            $this->operation = 'checking schemas for '.$table;
            if (! $sourceTables->has($table)) {
                throw new DomainException("Missing MySQL source table {$table}. Migrate the source to the current Laravel schema first.");
            }
            if ($sourceTables[$table] !== 'InnoDB') {
                throw new DomainException("The source table {$table} must use InnoDB for a consistent snapshot.");
            }

            $targetTable = "{$schema}.{$table}";
            $sourceColumns = collect($source->getSchemaBuilder()->getColumns($table))->keyBy('name');
            $targetColumns = collect($target->getSchemaBuilder()->getColumns($targetTable))->keyBy('name');
            if (! $sourceColumns->has($key) || $sourceColumns->diffKeys($targetColumns)->isNotEmpty()
                || $targetColumns->diffKeys($sourceColumns)->isNotEmpty()) {
                throw new DomainException("Column mismatch for {$table}. Run the current Laravel migrations on both databases first.");
            }
            if ($target->table($targetTable)->exists()) {
                throw new DomainException("PostgreSQL table {$targetTable} already contains rows. Use an empty, migrated destination.");
            }

            $booleans = $targetColumns->where('type_name', 'bool')->keys()->all();
            $sequenceColumns = $targetColumns->where('auto_increment', true)->keys()->all();
            $plan[$table] = [$booleans, $sequenceColumns];
        }

        return $plan;
    }

    private function copyTable(Connection $source, Connection $target, string $schema, string $table, array $booleans): int
    {
        $count = 0;
        $destination = $target->table("{$schema}.{$table}");

        $source->table($table)->chunkById(500, function ($rows) use ($destination, $table, $booleans, &$count) {
            $batch = $rows->map(function (object $row) use ($table, $booleans) {
                $values = (array) $row;
                if ($table === 'users') {
                    $values['default_farm_profile_id'] = null;
                }
                foreach ($booleans as $column) {
                    if ($values[$column] !== null) {
                        $values[$column] = (bool) $values[$column];
                    }
                }

                return $values;
            });

            // PDO returns MySQL JSON and timestamps as strings. Pass them through without model casts.
            $destination->insert($batch->all());
            $count += $batch->count();
        }, self::TABLE_KEYS[$table]);

        return $count;
    }

    private function advanceSequence(Connection $target, string $table, string $column): void
    {
        $grammar = $target->getQueryGrammar();
        $quotedTable = $grammar->wrapTable($table);
        $quotedColumn = $grammar->wrap($column);

        // setval is not rolled back. Only advance sequences, after all inserts and constraint checks.
        $target->select(
            "SELECT setval(sequence_name, max_id)
             FROM (SELECT pg_get_serial_sequence(?, ?)::regclass AS sequence_name,
                          MAX({$quotedColumn}) AS max_id FROM {$quotedTable}) AS imported
             WHERE max_id >= COALESCE(pg_sequence_last_value(sequence_name), 1)",
            [$quotedTable, $column],
        );
    }
}
