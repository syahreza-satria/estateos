<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Pengaman: RefreshDatabase menghapus semua tabel, jangan pernah di DB dev.
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Test menolak berjalan pada database '{$database}'. Gunakan database berakhiran _test.");
        }
    }
}
