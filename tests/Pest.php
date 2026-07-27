<?php

declare(strict_types=1);

use Bttr\Laravel\AsyncAwsS3\AsyncAwsS3Adapter;
use Bttr\Laravel\AsyncAwsS3\Tests\TestCase;
use Illuminate\Support\Facades\Storage;

uses(TestCase::class)->in(__DIR__);

/**
 * Override the s3 disk config for a single test.
 */
function disk(array $config = []): AsyncAwsS3Adapter
{
    config()->set('filesystems.disks.s3', array_merge(config('filesystems.disks.s3'), $config));

    Storage::forgetDisk('s3');

    return Storage::disk('s3');
}
