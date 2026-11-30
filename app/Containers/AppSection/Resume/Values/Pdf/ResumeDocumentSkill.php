<?php

namespace App\Containers\AppSection\Resume\Values\Pdf;

use App\Ship\Parents\Values\Value as ParentValue;

final readonly class ResumeDocumentSkill extends ParentValue
{
    /**
     * @param string|null $category
     * @param list<string> $stack
     */
    public function __construct(
        public string|null $category,
        public array $stack,
    ) {
    }
}
