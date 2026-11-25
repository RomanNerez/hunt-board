<?php

namespace App\Containers\AppSection\Resume\Values\Pdf;

use App\Ship\Parents\Values\Value as ParentValue;

final readonly class ResumeDocumentLanguage extends ParentValue
{
    /**
     * @param string $language
     * @param string $level
     */
    public function __construct(
        public string $language,
        public string $level,
    ) {
    }
}
