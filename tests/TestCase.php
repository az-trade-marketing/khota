<?php

namespace Tests;

use App\Support\GroupContext;
use App\Support\Viewer;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Guard (CLAUDE.md §10): never let the suite touch a real database.
     * Refuses unless APP_ENV=testing, DB is sqlite :memory: and no cached config exists.
     */
    public function createApplication()
    {
        $base = dirname(__DIR__);
        if (file_exists($base.'/bootstrap/cache/config.php')) {
            fwrite(STDERR, "\n[TestCase guard] bootstrap/cache/config.php exists (config cached) — refusing to run tests. Run `php artisan config:clear`.\n");
            exit(1);
        }

        $app = parent::createApplication();
        Viewer::$override = null; // UPDATE-02: per-request static (kid mode) must not leak between tests
        GroupContext::reset();

        $conn = $app['config']->get('database.default');
        $db = $app['config']->get("database.connections.$conn.database");
        if ($app->environment() !== 'testing' || $conn !== 'sqlite' || $db !== ':memory:') {
            fwrite(STDERR, "\n[TestCase guard] refusing: env={$app->environment()} conn=$conn db=$db (need testing / sqlite / :memory:).\n");
            exit(1);
        }

        return $app;
    }
}
