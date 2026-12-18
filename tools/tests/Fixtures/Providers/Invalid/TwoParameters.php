<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Invalid;

use PsrDiscovery\Internal\Builds;

final class TwoParameters
{
    #[Builds('Fixture\Speaker', package: 'fixture/a', constraint: '^1.0')]
    public static function speaker(\PsrDiscovery\Discovery $discovery, \PsrDiscovery\Discovery $other): \Fixture\Speaker
    {
        return new \Fixture\Loud($discovery, $other);
    }
}
