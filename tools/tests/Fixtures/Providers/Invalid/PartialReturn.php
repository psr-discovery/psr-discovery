<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Invalid;

use PsrDiscovery\Internal\Builds;

final class PartialReturn
{
    #[Builds(['Fixture\Speaker', 'Fixture\Listener'], package: 'fixture/a', constraint: '^1.0')]
    public static function speaker(): \Fixture\Speaker
    {
        return new \Fixture\Loud();
    }
}
