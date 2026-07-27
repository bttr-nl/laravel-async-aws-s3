<?php

declare(strict_types=1);

namespace Bttr\Laravel\AsyncAwsS3;

use AsyncAws\S3\Input\PutObjectRequest;
use AsyncAws\SimpleS3\SimpleS3Client;
use DateTimeImmutable;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Uri;
use League\Flysystem\FilesystemAdapter as FlysystemAdapter;
use League\Flysystem\FilesystemOperator;

/**
 * Laravel disk for the AsyncAws S3 client.
 *
 * These overrides exist because Laravel's base adapter detects URL support by
 * looking for getUrl()/getTemporaryUrl() methods and ignores Flysystem's
 * PublicUrlGenerator/TemporaryUrlGenerator interfaces, and because
 * temporaryUploadUrl() has no Flysystem equivalent at all.
 */
class AsyncAwsS3Adapter extends FilesystemAdapter
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        FilesystemOperator $driver,
        FlysystemAdapter $adapter,
        array $config,
        protected SimpleS3Client $client,
    ) {
        $config['directory_separator'] = '/';

        parent::__construct($driver, $adapter, $config);
    }

    /**
     * @param  string  $path
     * @return string
     */
    public function url($path)
    {
        // An explicit base URL on the disk config wins, so the developer keeps
        // full control over the generated URLs.
        if (isset($this->config['url'])) {
            return $this->concatPathToUrl($this->config['url'], $this->prefixer->prefixPath($path));
        }

        return $this->driver->publicUrl($path);
    }

    /**
     * @return bool
     */
    public function providesTemporaryUrls()
    {
        return true;
    }

    /**
     * @return bool
     */
    public function providesTemporaryUploadUrls()
    {
        return true;
    }

    /**
     * @param  string  $path
     * @param  \DateTimeInterface  $expiration
     * @param  array<string, mixed>  $options
     * @return string
     */
    public function temporaryUrl($path, $expiration, array $options = [])
    {
        return $this->rebase(
            $this->driver->temporaryUrl($path, $expiration, ['get_object_options' => $options])
        );
    }

    /**
     * @param  string  $path
     * @param  \DateTimeInterface  $expiration
     * @param  array<string, mixed>  $options
     * @return array{url: string, headers: array<string, string>}
     */
    public function temporaryUploadUrl($path, $expiration, array $options = [])
    {
        $url = $this->rebase($this->client->presign(
            new PutObjectRequest(array_merge([
                'Bucket' => $this->config['bucket'],
                'Key' => $this->prefixer->prefixPath($path),
            ], $options)),
            DateTimeImmutable::createFromInterface($expiration),
        ));

        // ponytail: no headers needed — SigV4 query signing only signs the host,
        // which the client sends anyway. Options such as ContentType are part of
        // the signed request itself.
        return ['url' => $url, 'headers' => []];
    }

    public function getClient(): SimpleS3Client
    {
        return $this->client;
    }

    /**
     * Point a presigned URL at the configured "temporary_url" host, if any.
     */
    protected function rebase(string $url): string
    {
        if (! isset($this->config['temporary_url'])) {
            return $url;
        }

        // AsyncAws presigns to a string, so wrap it for replaceBaseUrl().
        return (string) $this->replaceBaseUrl(Uri::of($url), $this->config['temporary_url']);
    }
}
