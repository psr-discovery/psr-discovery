<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Invalid;

use PsrDiscovery\Internal\Builds;

final class WrongParameter
{
    #[Builds('Fixture\Speaker', package: 'fixture/a', constraint: '^1.0')]
    public static function speaker(string $name): \Fixture\Speaker
    {
        return new \Fixture\Loud($name);
    }
}
