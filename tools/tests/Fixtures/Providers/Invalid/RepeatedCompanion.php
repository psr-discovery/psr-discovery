<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Invalid;

use PsrDiscovery\Internal\Builds;

final class RepeatedCompanion
{
    #[Builds('Fixture\Speaker', package: 'fixture/a', constraint: '^1.0', with: ['fixture/framework', 'fixture/framework'])]
    public static function speaker(): \Fixture\Speaker
    {
        return new \Fixture\Loud();
    }
}
