<?php

declare(strict_types=1);

return static fn(array $context): ArrayObject => new ArrayObject(['project' => $context['project']]);
