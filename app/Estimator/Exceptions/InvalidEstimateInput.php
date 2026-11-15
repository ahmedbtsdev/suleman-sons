<?php

declare(strict_types=1);

namespace App\Estimator\Exceptions;

use InvalidArgumentException;

/**
 * An input that passed (or skipped) validation but cannot be resolved against the catalog, e.g. an
 * inactive package. The API layer turns it into a 422 for the given field.
 */
final class InvalidEstimateInput extends InvalidArgumentException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}
