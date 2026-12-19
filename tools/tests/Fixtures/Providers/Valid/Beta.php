<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Valid;

use PsrDiscovery\Internal\Builds;

final class Beta
{
    #[Builds('Fixture\Speaker', package: 'fixture/beta', constraint: '>=2.1 <2.5', with: ['fixture/framework', 'fixture/runtime'])]
    public static function beta(): \Fixture\Speaker
    {
        return new \Fixture\Quiet();
    }
}
