<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Driver name
    |--------------------------------------------------------------------------
    |
    | The filesystem driver name this package claims. It defaults to "s3", which
    | replaces Laravel's AWS SDK backed driver, so existing disks keep working
    | unchanged. Set this to something else (or to "async-s3") to leave the
    | built-in "s3" driver alone.
    |
    | The "async-s3" driver name is always registered as well.
    |
    */

    'driver' => env('ASYNC_AWS_S3_DRIVER', 's3'),

];
