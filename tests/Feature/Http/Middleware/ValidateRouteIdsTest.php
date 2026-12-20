<?php

namespace Tests\Feature\Http\Middleware;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ValidateRouteIdsTest extends TestCase
{
    private const ROUTE_ID_PARAMETERS = [
        'user',
        'exercise',
        'chapter',
        'solution',
        'comment',
    ];

    private const BIGINT_MAX = '9223372036854775807';

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::ROUTE_ID_PARAMETERS as $parameter) {
            Route::middleware('web')->get(
                '/__route-id-probe/' . $parameter . '/{' . $parameter . '}',
                fn() => 'ok'
            );
        }
    }

    public function testOversizedRouteIdsReturnNotFound(): void
    {
        $this->withExceptionHandling();

        $oversizedId = '9223372036854775808';

        foreach (self::ROUTE_ID_PARAMETERS as $parameter) {
            $response = $this->get(
                '/__route-id-probe/' . $parameter . '/' . $oversizedId
            );

            $response->assertNotFound();
        }
    }

    public function testMaximumBigintRouteIdPassesValidation(): void
    {
        $response = $this->get(
            '/__route-id-probe/user/' . self::BIGINT_MAX
        );

        $response->assertOk();
        $response->assertSeeText('ok');
    }
}
