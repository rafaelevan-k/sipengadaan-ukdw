<?php

namespace Tests;

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Existing domain contract tests predate the authentication layer and
        // exercise services with explicit demo selectors. Keep those legacy
        // tests focused on their payload contracts; AuthenticationApiTest
        // explicitly re-enables the middleware to verify the real boundary.
        $this->withoutMiddleware([
            Authenticate::class,
            EnsureUserHasRole::class,
        ]);
    }
}
