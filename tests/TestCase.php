<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Last migration already contained in tests/database/schema.sql. */
    private const SCHEMA_BASELINE = '2026_12_17_000002_add_employee_columns_to_consignment_items';

    private static bool $schemaLoaded = false;

    protected function setUpTraits()
    {
        $this->guardAgainstRealDatabase();

        if (! self::$schemaLoaded) {
            $this->loadBaselineSchema();

            foreach ($this->newMigrations() as $file) {
                (require $file)->up();
            }

            self::$schemaLoaded = true;
        }

        return parent::setUpTraits();
    }

    /** Recreate every table as it was before the migrations added after the baseline. */
    protected function loadBaselineSchema(): void
    {
        $this->guardAgainstRealDatabase();

        self::$schemaLoaded = false;
        DB::connection()->getSchemaBuilder()->dropAllTables();
        DB::unprepared(file_get_contents(__DIR__.'/database/schema.sql'));
        DB::disconnect();
    }

    /** @return array<int, string> */
    private function newMigrations(): array
    {
        return array_values(array_filter(
            glob(database_path('migrations/*.php')),
            fn (string $file) => strcmp(basename($file, '.php'), self::SCHEMA_BASELINE) > 0
        ));
    }

    private function guardAgainstRealDatabase(): void
    {
        $database = (string) DB::connection()->getDatabaseName();

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Refusing to run tests against database [{$database}]: its name must end in _test.");
        }
    }
}
