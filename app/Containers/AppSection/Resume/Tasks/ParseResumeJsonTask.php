<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Resume\Support\ResumeJsonRules;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

use function Safe\preg_match;

final class ParseResumeJsonTask extends ParentTask
{
    /**
     * @var string
     */
    public const ERROR_KEY = 'json';

    /**
     * @var string
     */
    public const INVALID_JSON_MESSAGE = 'Некоректний JSON';

    /**
     * @param string $json
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function run(string $json): array
    {
        $data = $this->decode($this->withoutFence($json));

        $validator = Validator::make($data, ResumeJsonRules::rules());

        if ($validator->fails()) {
            throw ValidationException::withMessages([self::ERROR_KEY => $this->messages($validator->errors()->messages())]);
        }

        return $this->normalize($data);
    }

    /**
     * @param string $json
     *
     * @return string
     */
    private function withoutFence(string $json): string
    {
        $trimmed = trim($json);

        preg_match('/\A```[\w-]*\s*(.*?)\s*```\z/s', $trimmed, $matches);

        return $matches[1] ?? $trimmed;
    }

    /**
     * @param string $json
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function decode(string $json): array
    {
        try {
            $root = json_decode($json, flags: JSON_THROW_ON_ERROR);

            if (!$root instanceof \stdClass) {
                throw $this->invalidJson();
            }

            /** @var array<string, mixed> $data */
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

            return $data;
        } catch (\JsonException) {
            throw $this->invalidJson();
        }
    }

    /**
     * @return ValidationException
     */
    private function invalidJson(): ValidationException
    {
        return ValidationException::withMessages([self::ERROR_KEY => self::INVALID_JSON_MESSAGE]);
    }

    /**
     * @param array<string, array<array-key, string>> $errors
     *
     * @return list<string>
     */
    private function messages(array $errors): array
    {
        $messages = [];

        foreach ($errors as $path => $pathMessages) {
            foreach ($pathMessages as $message) {
                $messages[] = "{$path}: {$message}";
            }
        }

        return $messages;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        return [
            'locale' => $this->text($data, 'locale') ?? ResumeLocale::default()->value,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'headline' => $this->text($data, 'headline'),
            'summary' => $this->text($data, 'summary'),
            'links' => $this->items($data, 'links', fn (array $link): array => [
                'icon' => $this->text($link, 'icon'),
                'label' => $link['label'],
                'url' => $link['url'],
                'is_visible' => $this->visible($link),
            ]),
            'skills' => $this->items($data, 'skills', fn (array $skill): array => [
                'category' => $this->text($skill, 'category'),
                'stack' => $this->stack($skill),
                'is_visible' => $this->visible($skill),
            ]),
            'experiences' => $this->items($data, 'experiences', fn (array $experience): array => [
                'company' => $experience['company'],
                'company_url' => $this->text($experience, 'company_url'),
                'position' => $experience['position'],
                'location' => $this->text($experience, 'location'),
                'employment_type' => $this->text($experience, 'employment_type'),
                'start_date' => $this->month($experience, 'start_date'),
                'end_date' => $this->month($experience, 'end_date'),
                'is_visible' => $this->visible($experience),
                'projects' => $this->items($experience, 'projects', fn (array $project): array => [
                    'name' => $project['name'],
                    'role' => $this->text($project, 'role'),
                    'description' => $this->text($project, 'description'),
                    'stack' => $this->stack($project),
                    'is_visible' => $this->visible($project),
                ]),
            ]),
            'educations' => $this->items($data, 'educations', fn (array $education): array => [
                'institution' => $education['institution'],
                'institution_url' => $this->text($education, 'institution_url'),
                'degree' => $this->text($education, 'degree'),
                'field_of_study' => $this->text($education, 'field_of_study'),
                'location' => $this->text($education, 'location'),
                'start_date' => $this->month($education, 'start_date'),
                'end_date' => $this->month($education, 'end_date'),
                'description' => $this->text($education, 'description'),
                'is_visible' => $this->visible($education),
            ]),
            'languages' => $this->items($data, 'languages', fn (array $language): array => [
                'language' => $language['language'],
                'level' => $this->text($language, 'level'),
                'level_label' => $this->text($language, 'level_label'),
                'is_visible' => $this->visible($language),
            ]),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @param string $key
     * @param \Closure(array<string, mixed>): array<string, mixed> $map
     *
     * @return list<array<string, mixed>>
     */
    private function items(array $data, string $key, \Closure $map): array
    {
        /** @var list<array<string, mixed>> $items */
        $items = is_array($data[$key] ?? null) ? $data[$key] : [];

        return array_map($map, $items);
    }

    /**
     * @param array<string, mixed> $item
     * @param string $key
     *
     * @return string|null
     */
    private function text(array $item, string $key): string|null
    {
        $value = $item[$key] ?? null;

        return is_string($value) && '' !== $value ? $value : null;
    }

    /**
     * @param array<string, mixed> $item
     * @param string $key
     *
     * @return string|null
     */
    private function month(array $item, string $key): string|null
    {
        $value = $this->text($item, $key);

        return null === $value ? null : "{$value}-01";
    }

    /**
     * @param array<string, mixed> $item
     *
     * @return bool
     */
    private function visible(array $item): bool
    {
        return (bool) ($item['is_visible'] ?? true);
    }

    /**
     * @param array<string, mixed> $item
     *
     * @return list<string>
     */
    private function stack(array $item): array
    {
        /** @var list<string> $names */
        $names = is_array($item['stack'] ?? null) ? $item['stack'] : [];

        return $names;
    }
}
