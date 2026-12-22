<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Override;

abstract class TestCase extends BaseTestCase
{
    #[Override]
    public function setUpTraits(): array
    {
        $dbUsed = DB::connection()->getDatabaseName();
        
        if (! Str::endsWith($dbUsed, '_testing')) {
            throw new InvalidArgumentException("Wrong database($dbUsed)");
        }

        return parent::setUpTraits();
    }
}
