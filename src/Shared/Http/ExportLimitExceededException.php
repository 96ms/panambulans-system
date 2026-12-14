<?php

declare(strict_types=1);

namespace App\Shared\Http;

use RuntimeException;

final class ExportLimitExceededException extends RuntimeException {}
