<?php

declare(strict_types=1);

trigger_error('Old is deprecated', E_USER_DEPRECATED);
trigger_error('Old is deprecated', E_USER_DEPRECATED);
trigger_error('Old warns', E_USER_WARNING);
@trigger_error('Old warns in silence', E_USER_WARNING);
