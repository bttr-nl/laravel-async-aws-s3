<?php

declare(strict_types=1);

it('builds a public url from the bucket and region', function () {
    expect(disk()->url('dir/file.txt'))->toBe('https://test-bucket.s3.eu-central-1.amazonaws.com/dir/file.txt');
});

it('prefers an explicit base url', function () {
    expect(disk(['url' => 'https://cdn.example.com'])->url('dir/file.txt'))
        ->toBe('https://cdn.example.com/dir/file.txt');
});

it('prefixes the disk root', function () {
    expect(disk(['root' => 'uploads'])->url('file.txt'))
        ->toBe('https://test-bucket.s3.eu-central-1.amazonaws.com/uploads/file.txt');
});

it('signs temporary urls', function () {
    $url = disk()->temporaryUrl('dir/file.txt', now()->addMinutes(5));

    expect($url)
        ->toContain('test-bucket.s3.eu-central-1.amazonaws.com/dir/file.txt')
        ->toContain('X-Amz-Signature=')
        ->toContain('X-Amz-Credential=test-key')
        ->toContain('X-Amz-Expires=300');
});

it('forwards options into the signed request', function () {
    expect(disk()->temporaryUrl('file.txt', now()->addMinutes(5), ['ResponseContentDisposition' => 'attachment']))
        ->toContain('response-content-disposition=attachment');
});

it('rewrites the temporary url host when temporary_url is set', function () {
    expect(disk(['temporary_url' => 'https://signed.example.com'])->temporaryUrl('file.txt', now()->addMinutes(5)))
        ->toStartWith('https://signed.example.com/file.txt?');
});

it('signs temporary upload urls', function () {
    $upload = disk()->temporaryUploadUrl('file.txt', now()->addMinutes(5));

    expect($upload)->toHaveKeys(['url', 'headers'])
        ->and($upload['url'])->toContain('X-Amz-Signature=')
        ->and($upload['headers'])->toBe([]);
});
