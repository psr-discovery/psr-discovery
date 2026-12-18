<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Invalid;

use PsrDiscovery\Internal\Builds;

final class AnyConstraint
{
    #[Builds('Fixture\Speaker', package: 'fixture/a', constraint: '*')]
    public static function speaker(): \Fixture\Speaker
    {
        return new \Fixture\Loud();
    }
}
