<?php

namespace App\Containers\AppSection\Resume\Tests\Functional\Filament\Resources\Resumes\Pages;

use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tests\FunctionalTestCase;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions\CreateResumeFromJsonModalAction;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\ListResumes;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\ResumeResource;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Schemas\ResumeJsonTextarea;
use App\Containers\AppSection\User\Models\User;
use Illuminate\Support\MessageBag;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CreateResumeFromJsonModalAction::class)]
#[CoversClass(ResumeJsonTextarea::class)]
final class CreateResumeFromJsonModalTest extends FunctionalTestCase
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
    public function testCreatesMasterResumeAndRedirectsToEditPage(): void
    {
        $json = json_encode([
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'links' => [['label' => 'GitHub', 'url' => 'https://github.com/roman']],
            'experiences' => [['company' => 'Acme', 'position' => 'Developer', 'start_date' => '2022-03', 'projects' => [['name' => 'Equally']]]],
        ], JSON_THROW_ON_ERROR);

        $page = Livewire::test(ListResumes::class)
            ->callAction('createFromJson', ['json' => $json])
            ->assertHasNoFormErrors();

        $resume = Resume::query()->sole();
        $page->assertRedirect(ResumeResource::getUrl('edit', ['record' => $resume]));

        $this->assertSame($this->user->id, $resume->user_id);
        $this->assertSame(ResumeKind::Master, $resume->kind);
        $this->assertSame('Роман Нерез', "{$resume->first_name} {$resume->last_name}");
        $this->assertSame(['GitHub'], $resume->links()->pluck('label')->all());
        $this->assertSame(['Equally'], $resume->experiences()->sole()->projects()->pluck('name')->all());
    }

    /**
     * @return void
     */
    public function testSyntaxErrorIsShownOnJsonField(): void
    {
        Livewire::test(ListResumes::class)
            ->callAction('createFromJson', ['json' => '{"first_name": "Роман",'])
            ->assertHasFormErrors(['json' => 'Некоректний JSON']);

        $this->assertDatabaseCount(Resume::class, 0);
    }

    /**
     * @return void
     */
    public function testRuleViolationNamesPathOnJsonField(): void
    {
        $json = json_encode([
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'links' => [['label' => 'X', 'url' => 'javascript:alert(1)']],
        ], JSON_THROW_ON_ERROR);

        $page = Livewire::test(ListResumes::class)
            ->callAction('createFromJson', ['json' => $json])
            ->assertHasFormErrors(['json']);

        /** @var MessageBag $errors */
        $errors = $page->errors();

        $this->assertStringStartsWith('links.0.url: ', $errors->first('mountedActions.0.data.json'));
        $this->assertDatabaseCount(Resume::class, 0);
    }

    /**
     * @return void
     */
    public function testJsonIsRequired(): void
    {
        Livewire::test(ListResumes::class)
            ->callAction('createFromJson', ['json' => ''])
            ->assertHasFormErrors(['json' => 'required']);
    }
}
