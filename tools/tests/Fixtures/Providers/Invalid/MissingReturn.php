<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Invalid;

use PsrDiscovery\Internal\Builds;

final class MissingReturn
{
    #[Builds('Fixture\Speaker', package: 'fixture/a', constraint: '^1.0')]
    public static function speaker()
    {
        return new \Fixture\Loud();
    }
}
