<?php

declare(strict_types=1);

namespace Ladumor\Veil\Logging;

use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;

/**
 * Log channel tap: 'tap' => [\Ladumor\Veil\Logging\MaskPersonalData::class] in config/logging.php.
 */
final class MaskPersonalData
{
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if ($monolog instanceof Monolog) {
            $monolog->pushProcessor(new MaskPersonalDataProcessor);
        }
    }
}
