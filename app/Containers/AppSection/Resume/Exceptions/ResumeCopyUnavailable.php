<?php

namespace App\Containers\AppSection\Resume\Exceptions;

use App\Ship\Parents\Exceptions\HttpException as ParentHttpException;
use Symfony\Component\HttpFoundation\Response;

final class ResumeCopyUnavailable extends ParentHttpException
{
    /**
     * @return self
     */
    public static function becauseSourceIsMissing(): self
    {
        return new self(Response::HTTP_NOT_FOUND, 'Основне резюме для копіювання не знайдено.');
    }
}
