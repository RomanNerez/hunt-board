# Tasks

Тести запускати з `DB_DATABASE=hunt-board_testing` всередині контейнера `app`, щоб не стерти dev-базу. Шляхи нижче відносні до `app/Containers/AppSection/`.

## 1. Залежність

- [x] 1.1 Додати `"seld/jsonlint": "^1.11"` у `Resume/composer.json` і виконати `docker compose exec app composer update seld/jsonlint`; переконатися, що пакет є у `vendor/seld/jsonlint` і в `composer.lock`

## 2. Позиція синтаксичної помилки

- [x] 2.1 Додати `Resume/Support/ResumeJsonSyntax.php`: `withoutFence(string): array{0: string, 1: int}` (вміст і кількість рядків оригіналу перед ним) і `syntaxError(string $json, int $lineOffset): ValidationException` (jsonlint → «Некоректний JSON: рядок N, позиція M» / «… рядок N» / «Некоректний JSON» за правилами з design.md, рішення 2); перевірити в `Resume/Tests/Unit/Support/ResumeJsonSyntaxTest.php` на реальних прикладах: обрізаний кінець `{"first_name": "Роман",` (рядок 1), пропущена кома між рядками 3 і 4 (рядок 4), кома в кінці обʼєкта, незакритий рядок, помилка всередині огорожі (зсув рядка), огорожа з провідними порожніми рядками
- [x] 2.2 Перевести `Resume/Tasks/ParseResumeJsonTask.php` на `ResumeJsonSyntax` (зняття огорожі й помилка синтаксису з позицією; `json_decode` лишається єдиним критерієм валідності, корінь-не-обʼєкт дає «Некоректний JSON»); оновити `ParseResumeJsonTaskTest` (синтаксична помилка тепер з рядком, решта тестів без змін) і переконатися, що `ResumeJsonActionsTest` проходить

## 3. Форматування

- [x] 3.1 Реалізувати `Resume/Tasks/FormatResumeJsonTask.php` (`run(string): string`: зняття огорожі, декодування в обʼєкти, кодування з `JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES`, при синтаксичній помилці `ValidationException` з `ResumeJsonSyntax`); перевірити в `Resume/Tests/Unit/Tasks/FormatResumeJsonTaskTest.php`: однорядковий JSON стає багаторядковим із тим самим `json_decode`, кирилиця й `https://` не екрануються, огорожа знімається, `{}` лишається обʼєктом, синтаксична помилка кидає виняток із рядком

## 4. Редактор у Filament

- [x] 4.1 Замінити `Resumes/Schemas/ResumeJsonTextarea.php` на `ResumeJsonEditor.php`: `CodeEditor::make('json')` з `Language::Json`, `wrap()`, `required()`, тим самим правилом через `ParseResumeJsonTask`, класом `hb-json-editor`, `hintAction` «Форматувати» (за design.md, рішення 4) і статичним `formatBeforeValidation(): Closure` (рішення 5; спосіб доступу до компонента поля в `beforeFormValidated` уточнити через `search-docs`)
- [x] 4.2 Додати `Resume/UI/WEB/Assets/css/json-editor.css` (мінімальна висота, максимальна 60vh з прокруткою) і зареєструвати його в `ResumeServiceProvider` через `FilamentAsset::register`; після `php artisan filament:assets` переконатися, що файл опубліковано в `public/css/...`
- [x] 4.3 Підключити `ResumeJsonEditor::make()` і `->beforeFormValidated(ResumeJsonEditor::formatBeforeValidation())` у `Resumes/Actions/CreateResumeFromJsonModalAction.php`; оновити `CreateResumeFromJsonModalTest` (`#[CoversClass(ResumeJsonEditor::class)]`): синтаксична помилка дає «Некоректний JSON: рядок 1…», поле JSON є `CodeEditor`, «Форматувати» форматує валідний однорядковий JSON у стані поля, «Форматувати» на некоректному JSON не змінює стан і показує сповіщення, після відхилення через `links.0.url` поле містить відформатований JSON, успішне створення з однорядкового JSON
- [x] 4.4 Підключити `ResumeJsonEditor::make()` і `beforeFormValidated` у `Vacancy/UI/Filament/Resources/Vacancies/Pages/ManageVacancyResumes.php::createResumeFromJsonAction()`; перевірити в `ManageVacancyResumesTest`, що створення з JSON і відхилення невалідного JSON працюють як раніше, а поле є `CodeEditor`

## 5. Перевірка

- [x] 5.1 Запустити `vendor/bin/phpunit` для контейнерів `Resume` і `Vacancy` (з `DB_DATABASE=hunt-board_testing`): усі тести мають бути зелені
- [x] 5.2 Запустити `vendor/bin/phpstan analyse` і `composer fixer`: без помилок, код без коментарів і з PHPDoc лише з тегів
- [x] 5.3 Перевірити вручну в панелі обидва модальні вікна «Створити з JSON»: редактор має номери рядків і підсвітку, порожнє поле не схлопується, довгий JSON прокручується; вставити однорядкову відповідь ШІ в огорожі й натиснути «Форматувати»; зіпсувати кому й переконатися, що рядок у помилці збігається з рядком у редакторі

## Workflow follow-up

- Після проходження тестів і рев'ю виконати `openspec archive add-resume-json-code-editor`.
