<?php

declare(strict_types=1);

namespace Bttr\Laravel\AsyncAwsS3;

use AsyncAws\SimpleS3\SimpleS3Client;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use League\Flysystem\AsyncAwsS3\PortableVisibilityConverter;
use League\Flysystem\Visibility;

class AsyncAwsS3ServiceProvider extends ServiceProvider
{
    /**
     * Disk options only the AWS SDK can honour. These fail loudly instead of
     * being dropped, since silently ignoring e.g. encryption or endpoint
     * options is how data ends up in the wrong place. Options AsyncAws
     * satisfies anyway (stream_reads, ua_append) are not listed.
     *
     * @var list<string>
     */
    public const UNSUPPORTED_OPTIONS = [
        'credentials',
        'signature_version',
        'use_accelerate_endpoint',
        'use_dual_stack_endpoint',
        'bucket_endpoint',
        'endpoint_provider',
        'http',
    ];

    /**
     * Laravel disk options translated to AsyncAws client options. AsyncAws
     * casts the values itself, booleans included.
     *
     * @var array<string, string>
     */
    private const CLIENT_OPTIONS = [
        'region' => 'region',
        'endpoint' => 'endpoint',
        'key' => 'accessKeyId',
        'secret' => 'accessKeySecret',
        'token' => 'sessionToken',
        'profile' => 'profile',
        'use_path_style_endpoint' => 'pathStyleEndpoint',
        'send_chunked_body' => 'sendChunkedBody',
    ];

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/async-aws-s3.php' => config_path('async-aws-s3.php'),
            ], 'async-aws-s3-config');
        }

        // Registering on resolve keeps the filesystem manager out of the boot
        // path for requests that never touch a disk.
        $this->callAfterResolving('filesystem', function (FilesystemManager $manager) {
            $drivers = array_unique([(string) config('async-aws-s3.driver', 's3'), 'async-s3']);

            foreach ($drivers as $driver) {
                $manager->extend($driver, function (Application $app, array $config) {
                    [$client, $adapter] = AsyncAwsS3ServiceProvider::createAdapter($config);

                    // extend() rebinds this callback to the FilesystemManager,
                    // which is what makes its protected createFlysystem()
                    // reachable — read-only, prefix and endpoint quirks all stay
                    // the framework's business.
                    return new AsyncAwsS3Adapter(
                        $this->createFlysystem($adapter, $config), $adapter, $config, $client
                    );
                });
            }
        });
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{SimpleS3Client, WriteOptionsAdapter}
     */
    public static function createAdapter(array $config): array
    {
        foreach (static::UNSUPPORTED_OPTIONS as $option) {
            if (isset($config[$option])) {
                throw new InvalidArgumentException(sprintf(
                    'The AsyncAws S3 driver does not support the "%s" disk option, which only Laravel\'s '
                    .'aws-sdk "s3" driver honours. Remove it, or set ASYNC_AWS_S3_DRIVER=async-s3 to keep '
                    .'this disk on the SDK.',
                    $option,
                ));
            }
        }

        if (empty($config['bucket'])) {
            throw new InvalidArgumentException('The AsyncAws S3 driver requires a "bucket" option.');
        }

        $options = [];
        foreach (static::CLIENT_OPTIONS as $from => $to) {
            // Empty credentials are omitted so the AsyncAws credential chain applies.
            if (isset($config[$from]) && $config[$from] !== '') {
                $options[$to] = $config[$from];
            }
        }

        // SimpleS3Client is a superset of S3Client: the Flysystem adapter uses
        // its upload() for multipart uploads (so objects may exceed 5GB) and
        // its getUrl() for public URLs.
        $client = new SimpleS3Client($options);

        return [$client, new WriteOptionsAdapter(
            $client,
            (string) $config['bucket'],
            (string) ($config['root'] ?? ''),
            new PortableVisibilityConverter($config['visibility'] ?? Visibility::PUBLIC),
            $config['options'] ?? [],
        )];
    }
}
