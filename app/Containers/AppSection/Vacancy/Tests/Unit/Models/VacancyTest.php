<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Models;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Vacancy::class)]
final class VacancyTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testDescriptionKeepsFormatting(): void
    {
        $html = '<h2>Про проєкт</h2><p>Ми шукаємо <strong>PHP</strong>-розробника, <em>команда &lt; 10 людей</em>.</p><ul><li>Laravel</li><li>Postgres</li></ul><blockquote><p>Цитата</p></blockquote><p><a href="https://macpaw.com">Сайт</a></p>';

        $vacancy = Vacancy::factory()->createOne(['description' => $html]);

        $this->assertSame($html, $vacancy->refresh()->description);
    }

    /**
     * @return void
     */
    public function testDescriptionDropsUnsafeMarkup(): void
    {
        $vacancy = Vacancy::factory()->createOne([
            'description' => '<p onclick="steal()">Текст</p><script>alert(1)</script><a href="javascript:alert(1)">лінк</a>',
        ]);

        $description = (string) $vacancy->refresh()->description;

        $this->assertStringContainsString('<p>Текст</p>', $description);
        $this->assertStringNotContainsString('<script', $description);
        $this->assertStringNotContainsString('alert', $description);
        $this->assertStringNotContainsString('onclick', $description);
        $this->assertStringNotContainsString('javascript:', $description);
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function emptyDescriptionProvider(): array
    {
        return [
            'empty editor' => ['<p></p>'],
            'only line breaks' => ['<p><br></p><p>&nbsp;</p>'],
            'only script' => ['<script>alert(1)</script>'],
            'whitespace' => ['   '],
            'empty string' => [''],
            'null' => [null],
        ];
    }

    /**
     * @param string|null $input
     *
     * @return void
     */
    #[DataProvider('emptyDescriptionProvider')]
    public function testDescriptionWithoutVisibleTextIsStoredAsNull(string|null $input): void
    {
        $vacancy = Vacancy::factory()->createOne(['description' => $input]);

        $this->assertNull($vacancy->refresh()->description);
    }

    /**
     * @return void
     */
    public function testAppliedAtIsNullWithoutSentCopies(): void
    {
        $user = User::factory()->createOne();
        $vacancy = Vacancy::factory()->createOne();
        $this->createCopy($vacancy, $user);

        $this->assertNull($vacancy->appliedAtFor($user->id));
        $this->assertNull($this->appliedAtFromScope($vacancy, $user));
    }

    /**
     * @return void
     */
    public function testAppliedAtIsEarliestSentDateOfUserCopies(): void
    {
        $user = User::factory()->createOne();
        $vacancy = Vacancy::factory()->createOne();
        $this->createCopy($vacancy, $user, '2026-11-22');
        $this->createCopy($vacancy, $user, '2026-11-20');
        $this->createCopy($vacancy, $user);

        $this->assertSame('2026-11-20', $vacancy->appliedAtFor($user->id)?->toDateString());
        $this->assertSame('2026-11-20', $this->appliedAtFromScope($vacancy, $user)?->toDateString());
    }

    /**
     * @return void
     */
    public function testAppliedAtIgnoresCopiesOfOtherUsers(): void
    {
        $user = User::factory()->createOne();
        $vacancy = Vacancy::factory()->createOne();
        $this->createCopy($vacancy, User::factory()->createOne(), '2026-11-18');
        $this->createCopy(Vacancy::factory()->createOne(), $user, '2026-11-19');

        $this->assertNull($vacancy->appliedAtFor($user->id));
        $this->assertNull($this->appliedAtFromScope($vacancy, $user));
    }

    /**
     * @param Vacancy $vacancy
     * @param User $user
     * @param string|null $sentAt
     *
     * @return VacancyResume
     */
    private function createCopy(Vacancy $vacancy, User $user, string|null $sentAt = null): VacancyResume
    {
        return VacancyResume::factory()->createOne([
            'vacancy_id' => $vacancy->id,
            'resume_id' => Resume::factory()->application()->createOne(['user_id' => $user->id])->id,
            'sent_at' => $sentAt,
        ]);
    }

    /**
     * @param Vacancy $vacancy
     * @param User $user
     *
     * @return CarbonImmutable|null
     */
    private function appliedAtFromScope(Vacancy $vacancy, User $user): CarbonImmutable|null
    {
        return Vacancy::query()->withAppliedAt($user->id)->findOrFail($vacancy->id)->applied_at;
    }
}
