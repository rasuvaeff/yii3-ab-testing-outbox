<?php

declare(strict_types=1);

return [
    'rasuvaeff/yii3-ab-testing-outbox' => [
        // true: an exposure that cannot be recorded goes to the log and the page lives;
        // conversions and refunds throw either way
        'failSafeExposures' => false,
    ],
];
