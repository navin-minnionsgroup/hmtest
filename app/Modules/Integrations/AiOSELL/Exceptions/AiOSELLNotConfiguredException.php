<?php

namespace App\Modules\Integrations\AiOSELL\Exceptions;

use RuntimeException;

/** Thrown when a live AiOSELL call is attempted before official API docs/credentials exist. */
class AiOSELLNotConfiguredException extends RuntimeException
{
}
