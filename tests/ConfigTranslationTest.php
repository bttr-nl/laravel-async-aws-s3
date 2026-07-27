<?php

declare(strict_types=1);
use Bttr\Laravel\AsyncAwsS3\AsyncAwsS3Adapter;
use Illuminate\Filesystem\AwsS3V3Adapter;
use League\Flysystem\Filesystem;
use League\Flysystem\PathPrefixing\PathPrefixedAdapter;

it('honours a custom endpoint with path style addressing', function () {
    $url = disk([
        'endpoint' => 'http://localhost:9000',
        'use_path_style_endpoint' => true,
    ])->temporaryUrl('file.txt', now()->addMinutes(5));

    expect($url)->toStartWith('http://localhost:9000/test-bucket/file.txt?');
});

it('uses virtual hosted addressing against a custom endpoint by default', function () {
    $url = disk(['endpoint' => 'http://localhost:9000'])->temporaryUrl('file.txt', now()->addMinutes(5));

    expect($url)->toStartWith('http://test-bucket.localhost:9000/file.txt?');
});

it('signs with the configured region', function () {
    expect(disk(['region' => 'us-west-2'])->temporaryUrl('file.txt', now()->addMinutes(5)))
        ->toContain('%2Fus-west-2%2Fs3%2Faws4_request');
});

it('includes the session token when one is configured', function () {
    expect(disk(['token' => 'session-token'])->temporaryUrl('file.txt', now()->addMinutes(5)))
        ->toContain('X-Amz-Security-Token=session-token');
});

it('falls back to the AsyncAws credential chain when no key is configured', function () {
    putenv('AWS_ACCESS_KEY_ID=env-key');
    putenv('AWS_SECRET_ACCESS_KEY=env-secret');

    try {
        expect(disk(['key' => null, 'secret' => null])->temporaryUrl('file.txt', now()->addMinutes(5)))
            ->toContain('X-Amz-Credential=env-key');
    } finally {
        putenv('AWS_ACCESS_KEY_ID');
        putenv('AWS_SECRET_ACCESS_KEY');
    }
});

it('wraps the adapter the way Laravel does for read-only and prefixed disks', function () {
    expect(disk(['read-only' => true])->getDriver())
        ->toBeInstanceOf(Filesystem::class);

    // Both wrappers still have to generate URLs, or url()/temporaryUrl() break.
    expect(disk(['prefix' => 'tenant-1'])->url('file.txt'))
        ->toBe('https://test-bucket.s3.eu-central-1.amazonaws.com/tenant-1/file.txt');
})->skip(
    ! class_exists(PathPrefixedAdapter::class),
    'league/flysystem-path-prefixing is not installed'
);

it('declares every method Laravel\'s aws-sdk disk declares', function () {
    $ours = get_class_methods(AsyncAwsS3Adapter::class);

    $theirs = array_map(
        fn (ReflectionMethod $method) => $method->getName(),
        (new ReflectionClass(AwsS3V3Adapter::class))->getMethods(ReflectionMethod::IS_PUBLIC),
    );

    // Fails loudly when Laravel adds an override we would silently not mirror.
    expect(array_diff($theirs, $ours))->toBe([]);
})->skip(
    ! class_exists(AwsS3V3Adapter::class),
    'league/flysystem-aws-s3-v3 is not installed'
);
