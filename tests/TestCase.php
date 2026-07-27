<?php

declare(strict_types=1);

namespace Bttr\Laravel\AsyncAwsS3\Tests;

use Bttr\Laravel\AsyncAwsS3\AsyncAwsS3ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [AsyncAwsS3ServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('filesystems.disks.s3', [
            'driver' => 's3',
            'key' => 'test-key',
            'secret' => 'test-secret',
            'region' => 'eu-central-1',
            'bucket' => 'test-bucket',
        ]);
    }
}
