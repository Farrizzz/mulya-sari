<?php

namespace Tests\Unit;

use PDO;
use Tests\TestCase;

class DatabaseConfigTest extends TestCase
{
    public function test_pgsql_connection_enables_emulated_prepares_for_neon_pgbouncer_pooling(): void
    {
        $options = config('database.connections.pgsql.options');

        $this->assertIsArray($options);
        $this->assertArrayHasKey(PDO::ATTR_EMULATE_PREPARES, $options);
        $this->assertTrue($options[PDO::ATTR_EMULATE_PREPARES]);
    }
}
