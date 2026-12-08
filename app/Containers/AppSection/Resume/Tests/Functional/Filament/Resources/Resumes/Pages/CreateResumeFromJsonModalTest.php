<?php

namespace App\Containers\AppSection\Resume\Tests\Functional\Filament\Resources\Resumes\Pages;

use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tests\FunctionalTestCase;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions\CreateResumeFromJsonModalAction;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\ListResumes;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\ResumeResource;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Schemas\ResumeJsonEditor;
use App\Containers\AppSection\User\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\CodeEditor;
use Illuminate\Support\MessageBag;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CreateResumeFromJsonModalAction::class)]
#[CoversClass(ResumeJsonEditor::class)]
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
    public function testSyntaxErrorNamesLineOnJsonField(): void
    {
        $page = Livewire::test(ListResumes::class)
            ->callAction('createFromJson', ['json' => '{"first_name": "Роман",'])
            ->assertHasFormErrors(['json']);

        $this->assertStringStartsWith('Некоректний JSON: рядок 1', $this->jsonError($page));
        $this->assertDatabaseCount(Resume::class, 0);
    }

    /**
     * @return void
     */
    public function testJsonFieldIsCodeEditor(): void
    {
        Livewire::test(ListResumes::class)
            ->mountAction('createFromJson')
            ->assertFormFieldExists('json', 'mountedActionSchema0', static fn (mixed $field): bool => $field instanceof CodeEditor);
    }

    /**
     * @return void
     */
    public function testFormatActionFormatsValidJson(): void
    {
        $json = '{"first_name":"Роман","last_name":"Нерез","links":[]}';

        Livewire::test(ListResumes::class)
            ->mountAction('createFromJson')
            ->fillForm(['json' => $json])
            ->callAction(TestAction::make('formatJson')->schemaComponent('json'))
            ->assertSchemaStateSet(['json' => $this->formatted($json)], 'mountedActionSchema0');
    }

    /**
     * @return void
     */
    public function testFormatActionKeepsInvalidJsonAndNotifies(): void
    {
        $json = "{\n\"first_name\": \"Роман\"\n\"last_name\": \"Нерез\"\n}";

        Livewire::test(ListResumes::class)
            ->mountAction('createFromJson')
            ->fillForm(['json' => $json])
            ->callAction(TestAction::make('formatJson')->schemaComponent('json'))
            ->assertSchemaStateSet(['json' => $json], 'mountedActionSchema0')
            ->assertNotified('Некоректний JSON: рядок 3');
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
            ->assertHasFormErrors(['json'])
            ->assertSchemaStateSet(['json' => $this->formatted($json)], 'mountedActionSchema0');

        $this->assertStringStartsWith('links.0.url: ', $this->jsonError($page));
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

    /**
     * @param string $json
     *
     * @return string
     */
    private function formatted(string $json): string
    {
        return json_encode(json_decode($json, flags: JSON_THROW_ON_ERROR), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param Testable<Component> $page
     *
     * @return string
     */
    private function jsonError(Testable $page): string
    {
        /** @var MessageBag $errors */
        $errors = $page->errors();

        return $errors->first('mountedActions.0.data.json');
    }
}
