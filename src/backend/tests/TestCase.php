<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase vide la base : ne jamais l'exécuter sur une vraie base.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']['database.default'];
        $database = $app['config']["database.connections.$connection.database"];

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException("Les tests doivent utiliser la base SQLite en mémoire, pas « $connection » ($database).");
        }

        return $app;
    }
}
