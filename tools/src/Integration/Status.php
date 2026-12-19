<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Integration;

enum Status: string
{
    case Failed = 'failed';
    case Passed = 'passed';
    case Skipped = 'skipped';
}
