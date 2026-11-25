<?php

namespace App\Containers\AppSection\Resume\Tests\Functional\Filament\Resources\Resumes\Pages;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeLanguage;
use App\Containers\AppSection\Resume\Models\ResumeLink;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Containers\AppSection\Resume\Tests\FunctionalTestCase;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\EditResumeSkills;
use App\Containers\AppSection\Stack\Models\Stack;
use App\Containers\AppSection\User\Models\User;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(EditResumeSkills::class)]
final class EditResumeSkillsTest extends FunctionalTestCase
{
    /**
     * @var User
     */
    private User $user;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->createOne();
        $this->actingAs($this->user);
    }

    /**
     * @return void
     */
    public function testFillsExistingSkillsInSavedOrder(): void
    {
        $php = Stack::factory()->createOne();
        $laravel = Stack::factory()->createOne();
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id]);
        $backend = ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Backend', 'sort_order' => 1]);
        $backend->stacks()->attach([$laravel->id => ['sort' => 0], $php->id => ['sort' => 1]]);
        ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Soft skills', 'sort_order' => 0, 'is_visible' => false]);

        $rows = array_values(Livewire::test(EditResumeSkills::class, ['record' => $resume->id])->get('data.skills'));

        $this->assertSame(['Soft skills', 'Backend'], array_column($rows, 'category'));
        $this->assertSame([false, true], array_column($rows, 'is_visible'));
        $this->assertIsArray($rows[1]['stacks']);
        $this->assertSame([$laravel->id, $php->id], array_map(intval(...), $rows[1]['stacks']));
    }

    /**
     * @return void
     */
    public function testShowsPlaceholderLabelForSkillWithoutCategory(): void
    {
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id]);
        ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => null]);

        Livewire::test(EditResumeSkills::class, ['record' => $resume->id])
            ->assertSeeText('Без категорії');
    }

    /**
     * @return void
     */
    public function testSavesSkillsWithStacksAndVisibilityAndStaysOnPage(): void
    {
        $php = Stack::factory()->createOne();
        $laravel = Stack::factory()->createOne();
        $git = Stack::factory()->createOne();
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id]);
        ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Frontend']);

        Livewire::test(EditResumeSkills::class, ['record' => $resume->id])
            ->fillForm(['skills' => [
                ['category' => 'Backend', 'is_visible' => true, 'stacks' => [$laravel->id, $php->id]],
                ['category' => '', 'is_visible' => false, 'stacks' => [$git->id]],
            ]])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNoRedirect();

        $skills = $resume->skills()->with('stacks')->get();

        $this->assertSame(['Backend', null], $skills->pluck('category')->all());
        $this->assertSame([true, false], $skills->pluck('is_visible')->all());
        $this->assertSame([$laravel->id, $php->id], $skills[0]->stacks->modelKeys());
        $this->assertSame([$git->id], $skills[1]->stacks->modelKeys());
    }

    /**
     * @return void
     */
    public function testSavingSkillsDoesNotTouchOtherSections(): void
    {
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id, 'first_name' => 'Роман']);
        ResumeLink::factory()->createOne(['resume_id' => $resume->id, 'label' => 'GitHub']);
        ResumeLanguage::factory()->createOne(['resume_id' => $resume->id, 'language' => 'Англійська']);

        Livewire::test(EditResumeSkills::class, ['record' => $resume->id])
            ->fillForm(['skills' => []])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Роман', $resume->refresh()->first_name);
        $this->assertSame(['GitHub'], $resume->links()->pluck('label')->all());
        $this->assertSame(['Англійська'], $resume->languages()->pluck('language')->all());
        $this->assertSame(0, $resume->skills()->count());
    }

    /**
     * @param array<string, mixed> $skill
     * @param string $errorKey
     *
     * @return void
     */
    #[DataProvider('invalidSkills')]
    public function testRejectsInvalidSkillsWithoutChanges(array $skill, string $errorKey): void
    {
        $stack = Stack::factory()->createOne();
        $resume = Resume::factory()->createOne(['user_id' => $this->user->id]);
        $existing = ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Backend']);

        Livewire::test(EditResumeSkills::class, ['record' => $resume->id])
            ->fillForm(['skills' => [$skill + ['stacks' => [$stack->id]]]])
            ->call('save')
            ->assertHasFormErrors([$errorKey]);

        $this->assertModelExists($existing);
        $this->assertSame(['Backend'], $resume->skills()->pluck('category')->all());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidSkills(): array
    {
        return [
            'без технологій' => [['category' => 'DevOps', 'stacks' => []], 'skills.0.stacks'],
            'довга категорія' => [['category' => str_repeat('a', 256)], 'skills.0.category'],
        ];
    }
}
