<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    if (! getenv('MINIO_ENDPOINT')) {
        $this->markTestSkipped('MINIO_ENDPOINT is not set');
    }

    disk([
        'key' => getenv('MINIO_KEY') ?: 'minioadmin',
        'secret' => getenv('MINIO_SECRET') ?: 'minioadmin',
        'region' => 'us-east-1',
        'bucket' => getenv('MINIO_BUCKET') ?: 'test-bucket',
        'endpoint' => getenv('MINIO_ENDPOINT'),
        'use_path_style_endpoint' => true,
    ]);
});

afterEach(function () {
    if (getenv('MINIO_ENDPOINT')) {
        Storage::disk('s3')->deleteDirectory('it');
    }
});

it('writes, reads and deletes', function () {
    $disk = Storage::disk('s3');

    $disk->put('it/file.txt', 'hello');

    expect($disk->exists('it/file.txt'))->toBeTrue()
        ->and($disk->get('it/file.txt'))->toBe('hello')
        ->and($disk->mimeType('it/file.txt'))->toBe('text/plain')
        ->and($disk->size('it/file.txt'))->toBe(5)
        ->and($disk->checksum('it/file.txt'))->toBe(md5('hello'));

    $disk->delete('it/file.txt');

    expect($disk->exists('it/file.txt'))->toBeFalse();
});

it('lists contents', function () {
    $disk = Storage::disk('s3');

    $disk->put('it/a.txt', 'a');
    $disk->put('it/nested/b.txt', 'b');

    expect($disk->files('it'))->toBe(['it/a.txt'])
        ->and($disk->allFiles('it'))->toContain('it/nested/b.txt')
        ->and($disk->directories('it'))->toBe(['it/nested']);
});

it('copies and moves', function () {
    $disk = Storage::disk('s3');

    $disk->put('it/a.txt', 'a');
    $disk->copy('it/a.txt', 'it/b.txt');
    $disk->move('it/b.txt', 'it/c.txt');

    expect($disk->get('it/c.txt'))->toBe('a')
        ->and($disk->exists('it/b.txt'))->toBeFalse();
});

it('uploads a stream larger than the multipart part size', function () {
    $disk = Storage::disk('s3');

    $stream = fopen('php://temp', 'r+');
    for ($i = 0; $i < 70; $i++) {
        fwrite($stream, str_repeat('x', 1024 * 1024));
    }
    rewind($stream);

    $disk->writeStream('it/big.bin', $stream);
    fclose($stream);

    expect($disk->size('it/big.bin'))->toBe(70 * 1024 * 1024);
})->group('slow');

it('applies the disk options to writes', function () {
    $disk = disk(['options' => ['ContentType' => 'application/x-custom']]);

    $disk->put('it/typed.bin', 'x');

    expect($disk->mimeType('it/typed.bin'))->toBe('application/x-custom');
});

it('serves a temporary url', function () {
    $disk = Storage::disk('s3');

    $disk->put('it/file.txt', 'hello');

    $body = file_get_contents($disk->temporaryUrl('it/file.txt', now()->addMinutes(5)));

    expect($body)->toBe('hello');
});

it('accepts an upload through a temporary upload url', function () {
    $disk = Storage::disk('s3');

    $upload = $disk->temporaryUploadUrl('it/uploaded.txt', now()->addMinutes(5));

    file_get_contents($upload['url'], context: stream_context_create(['http' => [
        'method' => 'PUT',
        'header' => ['Content-Type: text/plain'],
        'content' => 'uploaded',
    ]]));

    expect($disk->get('it/uploaded.txt'))->toBe('uploaded');
});
