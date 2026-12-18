<?php

declare(strict_types=1);

namespace PsrDiscovery\Tools\Matrix;

enum Status: string
{
    case Failed = 'failed';
    case Unresolvable = 'unresolvable';
    case Unsupported = 'unsupported';
    case Passed = 'passed';
}
