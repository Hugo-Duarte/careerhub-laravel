<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use Illuminate\Http\Response;

final class LogoutController
{
    public function __invoke(AuthenticationUseCase $authentication): Response
    {
        $authentication->logOut();

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
