<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

use SmileCore\Exception\SmileException;

/**
 * The target already contains files Landing Studio did not create. The CLI maps this to
 * exit code 7 so scripts never treat a refused publish as success.
 */
final class ConflictException extends SmileException
{
}
