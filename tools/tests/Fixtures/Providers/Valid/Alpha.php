<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Valid;

use PsrDiscovery\Discovery;
use PsrDiscovery\Internal\Builds;
use PsrDiscovery\Internal\Hint;

#[Hint('Fixture\Speaker', package: 'fixture/configured', constraint: '^2.0')]
final class Alpha
{
    #[Builds('Fixture\Speaker', package: 'fixture/mock', constraint: '^1.0', testing: true)]
    public static function mock(): \Fixture\Speaker
    {
        return new \Fixture\Loud();
    }

    #[Builds(['Fixture\Speaker', 'Fixture\Listener'], package: 'fixture/both', constraint: '^1.0 || ^3.2')]
    public static function both(Discovery $discovery): \Fixture\Speaker&\Fixture\Listener
    {
        return new \Fixture\Both($discovery);
    }

    public static function helper(): void {}
}
