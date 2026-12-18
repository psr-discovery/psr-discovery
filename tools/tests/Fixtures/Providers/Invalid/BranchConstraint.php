<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Invalid;

use PsrDiscovery\Internal\Builds;

final class BranchConstraint
{
    #[Builds('Fixture\Speaker', package: 'fixture/a', constraint: 'dev-main || ^1.0')]
    public static function speaker(): \Fixture\Speaker
    {
        return new \Fixture\Loud();
    }
}
