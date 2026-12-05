<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['db']->connection();
        $database = $connection->getDatabaseName();
        if ($database !== ':memory:' && ! str_starts_with($database, 'project_library_test_')) {
            throw new \RuntimeException('Choose a dedicated project_library_test_ database before running tests.');
        }

        return $app;
    }
}
