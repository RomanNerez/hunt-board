<?php

namespace App\Containers\AppSection\Resume\Exceptions;

use App\Ship\Parents\Exceptions\HttpException as ParentHttpException;
use Symfony\Component\HttpFoundation\Response;

final class ResumeLocked extends ParentHttpException
{
    /**
     * @return self
     */
    public static function becauseItWasSent(): self
    {
        return new self(Response::HTTP_FORBIDDEN, 'Резюме вже надіслано, його не можна змінити чи видалити.');
    }
}
