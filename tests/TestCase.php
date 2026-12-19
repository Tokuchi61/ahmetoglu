<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $mysql = $app['config']->get('database.connections.mysql');
        if (! $app->environment('testing')
            || $app['config']->get('database.default') !== 'mysql'
            || $mysql['driver'] !== 'mysql'
            || $mysql['database'] !== 'ahmetoglu_app_02'
            || $mysql['host'] !== '127.0.0.1'
            || (int) $mysql['port'] !== 3306
            || ! empty($mysql['url'])
            || ! empty($mysql['unix_socket'])
            || isset($mysql['read']) || isset($mysql['write'])) {
            throw new \RuntimeException('Testler yalnızca yerel ahmetoglu_app_02 MySQL veritabanında çalıştırılabilir.');
        }

        $app['config']->set('database.connections', ['mysql' => $mysql]);
        $app['config']->set('cache.stores.file.path', storage_path('framework/testing/cache/data'));
        $app['config']->set('cache.stores.file.lock_path', storage_path('framework/testing/cache/locks'));
        if ($app['db']->connection()->scalar('SELECT DATABASE()') !== 'ahmetoglu_app_02') {
            throw new \RuntimeException('MySQL test veritabanı doğrulanamadı.');
        }

        return $app;
    }
}
