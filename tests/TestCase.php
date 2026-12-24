<?php

namespace RealZone22\PenguTables\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use RealZone22\PenguTables\PenguTablesServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app)
    {
        return [
            PenguTablesServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        // Livewire snapshots are checksummed with the app key.
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));

        // Setup default database to use sqlite :memory:
        $app['config']->set('database.default', 'testbench');
        $app['config']->set('database.connections.testbench', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }
}
