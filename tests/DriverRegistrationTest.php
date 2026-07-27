<?php

declare(strict_types=1);

use AsyncAws\SimpleS3\SimpleS3Client;
use Bttr\Laravel\AsyncAwsS3\AsyncAwsS3Adapter;
use Bttr\Laravel\AsyncAwsS3\AsyncAwsS3ServiceProvider;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\Storage;

it('replaces the built-in s3 driver', function () {
    expect(Storage::disk('s3'))->toBeInstanceOf(AsyncAwsS3Adapter::class)
        ->and(Storage::disk('s3')->getClient())->toBeInstanceOf(SimpleS3Client::class);
});

it('always registers the async-s3 driver name', function () {
    config()->set('filesystems.disks.async', ['driver' => 'async-s3', 'bucket' => 'test-bucket', 'region' => 'eu-central-1']);

    expect(Storage::disk('async'))->toBeInstanceOf(AsyncAwsS3Adapter::class);
});

it('leaves the built-in s3 driver alone when another driver name is configured', function () {
    config()->set('async-aws-s3.driver', 'async-s3');

    // Throw the manager away and re-boot the provider so it claims the
    // configured driver name only.
    $this->app->forgetInstance('filesystem');
    Storage::clearResolvedInstances();
    (new AsyncAwsS3ServiceProvider($this->app))->boot();

    expect(Storage::disk('s3'))->toBeInstanceOf(AwsS3V3Adapter::class);
})->skip(
    ! class_exists(League\Flysystem\AwsS3V3\AwsS3V3Adapter::class),
    'league/flysystem-aws-s3-v3 is not installed'
);

it('requires a bucket', function () {
    disk(['bucket' => null]);
})->throws(InvalidArgumentException::class, '"bucket" option');

it('throws on aws-sdk only disk options', function (string $option) {
    disk([$option => 'whatever']);
})->with(AsyncAwsS3ServiceProvider::UNSUPPORTED_OPTIONS)
    ->throws(InvalidArgumentException::class, 'does not support');
