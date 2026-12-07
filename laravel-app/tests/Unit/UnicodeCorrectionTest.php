<?php

namespace Tests\Unit;

use App\Http\Middleware\UnicodeCorrection;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class UnicodeCorrectionTest extends TestCase
{
    public function test_password_and_token_fields_are_not_normalized(): void
    {
        $request = Request::create('/test', 'POST', [
            'name' => '  first   name  ',
            'password' => '  pass  word  ',
            'token' => '  token value  ',
        ]);
        $normalized = null;

        (new UnicodeCorrection())->handle($request, function (Request $request) use (&$normalized): Response {
            $normalized = $request->all();

            return new Response();
        });

        $this->assertSame('first name', $normalized['name']);
        $this->assertSame('  pass  word  ', $normalized['password']);
        $this->assertSame('  token value  ', $normalized['token']);
    }
}
