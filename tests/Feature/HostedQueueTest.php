<?php

use Illuminate\Foundation\Testing\DatabaseMigrations;

uses(DatabaseMigrations::class);

test('cron işleyicisi dış sınırdan kısa kuyruk rezervasyonunu reddeder', function () {
    config(['queue.connections.database.retry_after' => 75]);

    $this->artisan('queue:hosted', ['queue' => 'seo'])
        ->expectsOutput('Kuyruk rezervasyon süresi işleyicinin dış zaman sınırından uzun olmalıdır.')
        ->assertFailed();
});
