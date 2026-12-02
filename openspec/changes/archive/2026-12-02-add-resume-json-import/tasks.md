# Tasks

Тести запускати з `DB_DATABASE=hunt-board_testing` всередині контейнера `app`, щоб не стерти dev-базу.

## 1. Технології за назвою

- [x] 1.1 Реалізувати `Stack/Tasks/FindOrCreateStacksByNamesTask.php` (`run(list<string>): list<int>`: обрізання пробілів, дедуплікація без урахування регістру з першою появою, пошук наявних за `lower(name)` одним запитом, створення відсутніх через `StackRepository`); перевірити `Stack/Tests/Unit/Tasks/FindOrCreateStacksByNamesTaskTest.php` (наявна технологія іншим регістром, нова технологія, повтор назви, порядок id, порожній список)

## 2. JSON-подання резюме

- [x] 2.1 Реалізувати `Resume/Tasks/BuildResumeJsonTask.php` (`run(Resume): array`, `encode(Resume): string` з pretty print і без екранування юнікоду та слешів): поля верхнього рівня, `links`, `skills` зі `stack`, `experiences` з `projects` і `stack`, `educations`, `languages`, дати `РРРР-ММ`, значення enum, приховані елементи з `is_visible: false`, без `id`/`kind`/`user_id`/`sort_order`; перевірити `Resume/Tests/Unit/Tasks/BuildResumeJsonTaskTest.php` за сценаріями вимог «Структура JSON-подання резюме», «Значення полів JSON-подання» і «Порядок елементів у JSON»
- [x] 2.2 Додати `Resume/Support/ResumeJsonRules.php` з правилами створення (обовʼязкові `first_name`/`last_name`, довжини, схеми адрес посилань, іконки з `ResumeLinkIcon::all()`, enum-значення, `date_format:Y-m`, `after_or_equal` для дат досвіду й освіти, `stack` щонайменше з однією назвою до 100 символів, `distinct:ignore_case` для мов, `boolean` для `is_visible`), звірити з `ResumeForm` і `Resume*Repeater`; перевірити разом із 2.3
- [x] 2.3 Реалізувати `Resume/Tasks/ParseResumeJsonTask.php` (`run(string $json): array`): зняття Markdown-огорожі, декодування, перевірка кореня-обʼєкта, валідація з `ValidationException` на ключі `json` і префіксом шляху в повідомленнях, нормалізація (лише відомі ключі, без `kind`, відсутні масиви → порожні, дати → `РРРР-ММ-01`); перевірити `Resume/Tests/Unit/Tasks/ParseResumeJsonTaskTest.php` за сценаріями вимоги «Валідація JSON» (синтаксис, огорожа, корінь-масив, `links.0.url`, `languages.0.level`, відсутнє імʼя, мінімальний JSON, ігнорування `kind`)

## 3. Застосування JSON у контейнері Resume

- [x] 3.1 Додати трейт `Resume/Actions/Concerns/ResolvesStackNames.php`, що замінює `stack` (назви) на `stacks` (id) у `skills` і `experiences.*.projects` через `FindOrCreateStacksByNamesTask`
- [x] 3.2 Реалізувати `Resume/Actions/CreateResumeFromJsonAction.php` (транзакція: розбір → технології → `CreateResumeAction` з `kind = master`); перевірити `Resume/Tests/Unit/Actions/ResumeJsonActionsTest.php`: повне створення, мінімальний JSON, `kind` із JSON ігнорується, наявна й нова технологія, тест «туди й назад» (`BuildResumeJsonTask` джерела == нового резюме), невалідний JSON не створює ні резюме, ні технологій
- [x] 3.3 Реалізувати `Resume/Actions/CreateVacancyResumeFromJsonAction.php` (транзакція: розбір → технології → `CreateResumeAction` з `kind = application` → `CreateVacancyResumeTask`); перевірити в `ResumeJsonActionsTest`: копія типу `application` повʼязана з вакансією без `sent_at`, невалідний JSON не створює ні резюме, ні звʼязку

## 4. Filament: розділ «Резюме»

- [x] 4.1 Додати `Resumes/Schemas/ResumeJsonTextarea.php` (`Textarea` `json`, обовʼязкове, моноширинне, правило-замикання через `ParseResumeJsonTask`); перевірити разом із 4.3
- [x] 4.2 Додати `Resumes/Actions/CopyResumeJsonAction.php` і підключити в `ResumesTable::recordActions()`; перевірити в `ListResumesTest`, що дія є на картці й її Alpine-обробник містить JSON-подання резюме
- [x] 4.3 Додати `Resumes/Actions/CreateResumeFromJsonModalAction.php` у шапку `ListResumes`; перевірити `Resume/Tests/Functional/Filament/Resources/Resumes/Pages/CreateResumeFromJsonModalTest.php` (успіх і редірект на редагування, помилка «Некоректний JSON» на полі, помилка зі шляхом `links.0.url`)

## 5. Filament: сторінка «Резюме» вакансії й промт

- [x] 5.1 Винести побудову тексту вакансії з `BuildVacancyResumePromptTask` у `Resume/Support/VacancyPromptText.php`; перевірити, що `BuildVacancyResumePromptTaskTest` проходить без змін
- [x] 5.2 Додати шаблон `Resume/UI/WEB/Views/prompts/vacancy-resume-json.blade.php` (роль, завдання, опис полів і допустимих значень `locale`/`level`/`employment_type`, дати `РРРР-ММ`, HTML у `summary`/`description`, `stack` назвами, правила чесної адаптації, вимога відповіді лише повним JSON без огорожі) і `Resume/Tasks/BuildVacancyResumeJsonPromptTask.php`; перевірити `BuildVacancyResumeJsonPromptTaskTest.php` за сценаріями вимоги «Копіювання промту для JSON-резюме»
- [x] 5.3 Додати `Vacancy/.../Actions/CopyResumeJsonPromptAction.php` і `CopyResumeJsonAction` у `VacancyResumesTable::recordActions()`; перевірити в `ManageVacancyResumesTest`, що обидві дії є на картках ненадісланої й надісланої копії, а «Скопіювати промт для ШІ» не змінилась
- [x] 5.4 Додати дію «Створити з JSON» у шапку `ManageVacancyResumes` через `CreateVacancyResumeFromJsonAction`; перевірити в `ManageVacancyResumesTest`: успіх зі появою картки копії, невалідний JSON без нової копії

## 6. Перевірка

- [x] 6.1 Запустити `vendor/bin/phpunit` для контейнерів `Resume`, `Stack`, `Vacancy` (з `DB_DATABASE=hunt-board_testing`) — усі тести зелені
- [x] 6.2 Запустити `vendor/bin/phpstan analyse` і `composer fixer` — без помилок, код без коментарів і з тег-only PHPDoc
- [x] 6.3 Вручну в панелі: скопіювати JSON master-резюме, створити з нього копію під вакансію через «Створити з JSON» — дані у вкладках копії відповідають JSON; скопіювати промт для JSON і переконатися, що він містить вакансію й JSON копії

## Workflow follow-up

- Після проходження тестів і рев'ю — `openspec archive add-resume-json-import`.
