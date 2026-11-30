<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Support\HtmlToPlainText;
use App\Containers\AppSection\Resume\Values\Pdf\ResumeDocument;
use App\Containers\AppSection\Resume\Values\Pdf\ResumeDocumentEducation;
use App\Containers\AppSection\Resume\Values\Pdf\ResumeDocumentExperience;
use App\Containers\AppSection\Resume\Values\Pdf\ResumeDocumentProject;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class BuildResumeTextTask extends ParentTask
{
    /**
     * @var string
     */
    private const META_SEPARATOR = ' · ';

    /**
     * @param BuildResumeDocumentTask $buildResumeDocumentTask
     */
    public function __construct(
        private readonly BuildResumeDocumentTask $buildResumeDocumentTask,
    ) {
    }

    /**
     * @param Resume $resume
     *
     * @return string
     */
    public function run(Resume $resume): string
    {
        $document = $this->buildResumeDocumentTask->run($resume);
        $locale = $document->locale;

        $blocks = array_filter([
            $this->header($document),
            $this->section($locale, 'summary', [HtmlToPlainText::convert($document->summaryHtml)]),
            $this->section($locale, 'skills', [$this->skills($document)]),
            $this->section($locale, 'experience', array_map(fn (ResumeDocumentExperience $experience): string => $this->experience($experience, $locale), $document->experiences)),
            $this->section($locale, 'education', array_map(fn (ResumeDocumentEducation $education): string => $this->education($education), $document->educations)),
            $this->section($locale, 'languages', [$this->languages($document)]),
        ], static fn (string $block): bool => '' !== $block);

        return implode("\n\n", $blocks);
    }

    /**
     * @param ResumeDocument $document
     *
     * @return string
     */
    private function header(ResumeDocument $document): string
    {
        $lines = ["# {$document->fullName}"];

        if (null !== $document->headline) {
            $lines[] = $document->headline;
        }

        foreach ($document->links as $link) {
            $lines[] = "{$link->label}: {$link->url}";
        }

        return implode("\n", $lines);
    }

    /**
     * @param ResumeLocale $locale
     * @param string $key
     * @param list<string> $parts
     *
     * @return string
     */
    private function section(ResumeLocale $locale, string $key, array $parts): string
    {
        $parts = array_values(array_filter($parts, static fn (string $part): bool => '' !== $part));

        if ([] === $parts) {
            return '';
        }

        return '## ' . $this->translate($locale, "sections.{$key}") . "\n\n" . implode("\n\n", $parts);
    }

    /**
     * @param ResumeDocument $document
     *
     * @return string
     */
    private function skills(ResumeDocument $document): string
    {
        $lines = [];

        foreach ($document->skills as $skill) {
            $stack = implode(', ', $skill->stack);
            $lines[] = null === $skill->category ? "- {$stack}" : "- {$skill->category}: {$stack}";
        }

        return implode("\n", $lines);
    }

    /**
     * @param ResumeDocumentExperience $experience
     * @param ResumeLocale $locale
     *
     * @return string
     */
    private function experience(ResumeDocumentExperience $experience, ResumeLocale $locale): string
    {
        $meta = implode(self::META_SEPARATOR, array_filter(
            [$experience->location, $experience->employmentType],
            static fn (string|null $part): bool => null !== $part,
        ));

        $blocks = [
            "### {$experience->position} | {$experience->company}\n" . ('' === $meta ? $experience->period : "{$meta} | {$experience->period}"),
        ];

        foreach ($experience->projects as $project) {
            $blocks[] = $this->project($project, $locale);
        }

        return implode("\n\n", $blocks);
    }

    /**
     * @param ResumeDocumentProject $project
     * @param ResumeLocale $locale
     *
     * @return string
     */
    private function project(ResumeDocumentProject $project, ResumeLocale $locale): string
    {
        $lines = ["#### {$project->name}"];

        if (null !== $project->role) {
            $lines[] = $this->translate($locale, 'role') . ": {$project->role}";
        }

        $description = HtmlToPlainText::convert($project->descriptionHtml);

        if ('' !== $description) {
            $lines[] = $description;
        }

        if ([] !== $project->stack) {
            $lines[] = $this->translate($locale, 'tech_stack') . ': ' . implode(', ', $project->stack);
        }

        return implode("\n", $lines);
    }

    /**
     * @param ResumeDocumentEducation $education
     *
     * @return string
     */
    private function education(ResumeDocumentEducation $education): string
    {
        $lines = ["### {$education->institution}"];

        $meta = implode(' ', array_filter(
            [$education->qualification, null === $education->years ? null : "({$education->years})"],
            static fn (string|null $part): bool => null !== $part,
        ));

        if ('' !== $meta) {
            $lines[] = $meta;
        }

        $description = HtmlToPlainText::convert($education->descriptionHtml);

        if ('' !== $description) {
            $lines[] = $description;
        }

        return implode("\n", $lines);
    }

    /**
     * @param ResumeDocument $document
     *
     * @return string
     */
    private function languages(ResumeDocument $document): string
    {
        $lines = [];

        foreach ($document->languages as $language) {
            $lines[] = "- {$language->language}: {$language->level}";
        }

        return implode("\n", $lines);
    }

    /**
     * @param ResumeLocale $locale
     * @param string $key
     *
     * @return string
     */
    private function translate(ResumeLocale $locale, string $key): string
    {
        $translation = __("appSection@resume::pdf.{$key}", locale: $locale->value);

        return is_string($translation) ? $translation : $key;
    }
}
