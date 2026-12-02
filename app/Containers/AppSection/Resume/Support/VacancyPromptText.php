<?php

namespace App\Containers\AppSection\Resume\Support;

use App\Containers\AppSection\Vacancy\Models\Vacancy;

final class VacancyPromptText
{
    /**
     * @param Vacancy $vacancy
     *
     * @return string
     */
    public static function from(Vacancy $vacancy): string
    {
        $text = "Посада: {$vacancy->title}\nКомпанія: {$vacancy->loadMissing('company')->company->name}";
        $description = HtmlToPlainText::convert($vacancy->description);

        return '' === $description ? $text : "{$text}\n\n{$description}";
    }
}
