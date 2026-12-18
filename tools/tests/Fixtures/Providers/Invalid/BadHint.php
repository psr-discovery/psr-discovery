<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Tests\Fixtures\Providers\Invalid;

use PsrDiscovery\Internal\Hint;

#[Hint('Fixture\Speaker', package: 'fixture/a', constraint: 'dev-main')]
final class BadHint {}
