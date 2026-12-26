<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use PDO;

abstract class TestCase extends BaseTestCase
{
    /**
     * Shared hosting often hands numbers back from the database as text, while SQLite
     * does not. The tests run the stricter way, so that difference is caught here.
     */
    protected function setUp(): void
    {
        parent::setUp();
        DB::connection()->getPdo()->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);
    }
}
