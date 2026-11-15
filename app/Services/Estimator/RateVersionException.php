<?php

declare(strict_types=1);

namespace App\Services\Estimator;

use RuntimeException;

/**
 * A rate version action that was refused. errors() lists every reason, in plain words for the admin.
 */
final class RateVersionException extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(private readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
