<?php

declare(strict_types=1);

namespace Bttr\Laravel\AsyncAwsS3;

use AsyncAws\S3\S3Client;
use League\Flysystem\AsyncAwsS3\AsyncAwsS3Adapter;
use League\Flysystem\AsyncAwsS3\VisibilityConverter;
use League\Flysystem\Config;

/**
 * Applies a disk's "options" to writes, the way Laravel's aws-sdk driver passes
 * them to the S3 adapter constructor. The upstream adapter takes option *names*
 * to forward, not values, so they are applied as per-write defaults instead —
 * writes only, so they cannot leak into reads, copies or checksums.
 */
class WriteOptionsAdapter extends AsyncAwsS3Adapter
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        S3Client $client,
        string $bucket,
        string $prefix,
        VisibilityConverter $visibility,
        private array $options = [],
    ) {
        parent::__construct($client, $bucket, $prefix, $visibility);
    }

    public function write(string $path, string $contents, Config $config): void
    {
        parent::write($path, $contents, $config->withDefaults($this->options));
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        parent::writeStream($path, $contents, $config->withDefaults($this->options));
    }

    public function createDirectory(string $path, Config $config): void
    {
        parent::createDirectory($path, $config->withDefaults($this->options));
    }
}
