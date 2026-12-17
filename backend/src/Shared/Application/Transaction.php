<?php

declare(strict_types=1);

namespace App\Shared\Application;

interface Transaction
{
    /**
     * @template T
     *
     * @param \Closure(): T $work
     *
     * @return T
     */
    public function run(\Closure $work): mixed;
}
