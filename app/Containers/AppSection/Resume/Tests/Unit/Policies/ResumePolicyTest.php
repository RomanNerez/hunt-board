<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Policies;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Policies\ResumePolicy;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\User\Models\User;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ResumePolicy::class)]
final class ResumePolicyTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testIsDiscoveredForResumeModel(): void
    {
        $this->assertInstanceOf(ResumePolicy::class, Gate::getPolicyFor(Resume::class));
    }

    /**
     * @return void
     */
    public function testAllowsAnyUserToListAndCreate(): void
    {
        $user = User::factory()->createOne();

        $this->assertTrue(Gate::forUser($user)->allows('viewAny', Resume::class));
        $this->assertTrue(Gate::forUser($user)->allows('create', Resume::class));
    }

    /**
     * @return list<array{string}>
     */
    public static function recordAbilityProvider(): array
    {
        return [['view'], ['update'], ['delete']];
    }

    /**
     * @param string $ability
     *
     * @return void
     */
    #[DataProvider('recordAbilityProvider')]
    public function testAllowsOwnerOnly(string $ability): void
    {
        $owner = User::factory()->createOne();
        $resume = Resume::factory()->createOne(['user_id' => $owner->id]);

        $this->assertTrue(Gate::forUser($owner)->allows($ability, $resume));
        $this->assertFalse(Gate::forUser(User::factory()->createOne())->allows($ability, $resume));
    }

    /**
     * @return list<array{string}>
     */
    public static function changeAbilityProvider(): array
    {
        return [['update'], ['delete']];
    }

    /**
     * @param string $ability
     *
     * @return void
     */
    #[DataProvider('changeAbilityProvider')]
    public function testSentCopyCannotBeChangedButCanBeViewed(string $ability): void
    {
        $link = VacancyResume::factory()->sent()->createOne();
        $owner = $link->resume->user;

        $this->assertFalse(Gate::forUser($owner)->allows($ability, $link->resume));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $link->resume));
    }

    /**
     * @param string $ability
     *
     * @return void
     */
    #[DataProvider('changeAbilityProvider')]
    public function testUnsentCopyCanBeChangedByOwner(string $ability): void
    {
        $link = VacancyResume::factory()->createOne();

        $this->assertTrue(Gate::forUser($link->resume->user)->allows($ability, $link->resume));
    }

    /**
     * @param string $ability
     *
     * @return void
     */
    #[DataProvider('changeAbilityProvider')]
    public function testSiblingOfSentCopyCannotBeChangedButCanBeViewed(string $ability): void
    {
        $sent = VacancyResume::factory()->sent()->createOne();
        $sibling = Resume::factory()->application()->createOne(['user_id' => $sent->resume->user_id]);
        VacancyResume::factory()->createOne(['vacancy_id' => $sent->vacancy_id, 'resume_id' => $sibling->id]);

        $this->assertFalse(Gate::forUser($sent->resume->user)->allows($ability, $sibling));
        $this->assertTrue(Gate::forUser($sent->resume->user)->allows('view', $sibling));
    }
}
