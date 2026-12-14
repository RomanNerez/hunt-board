# Tasks

## 1. Модель і збереження довідника

- [x] 1.1 Створити міграцію `create_career_references_table` у `app/Containers/AppSection/Resume/Data/Migrations` (`user_id` унікальний з каскадним видаленням, `content` `longText`, timestamps); перевірити, що `php artisan migrate` (у контейнері `app`) і `migrate:rollback --step=1` проходять
- [x] 1.2 Додати модель `CareerReference`, `CareerReferenceFactory` і `CareerReferenceRepository` за зразком `Resume`; перевірити unit-тестом моделі, що фабрика створює запис, а видалення користувача видаляє його довідник
- [x] 1.3 Додати `FindUserCareerReferenceTask` і `SaveCareerReferenceTask` (`updateOrCreate` за `user_id`); перевірити unit-тестами, що перше збереження створює запис, повторне замінює текст без другого запису, а довідник іншого користувача лишається без змін
- [x] 1.4 Додати `UpdateCareerReferenceAction` (транзакція, межа 200 000 символів через `ValidationException`, порожній рядок дає `''`); перевірити unit-тестом збереження, очищення й відхилення тексту з 200 001 символу без зміни збереженого довідника

## 2. Сторінка «Довідник досвіду»

- [x] 2.1 Створити `app/Containers/AppSection/Resume/UI/Filament/Pages/EditCareerReference.php` (slug `career-reference`, мітка «Довідник досвіду», `Heroicon::OutlinedBookOpen`, `navigationSort` 16) з `MarkdownEditor` (`maxLength(200000)`) і дією «Зберегти» через `UpdateCareerReferenceAction` зі сповіщенням «Збережено»; перевірити, що пункт з'являється в навігації після «Резюме», а файлів в `app/Filament` не з'явилося
- [x] 2.2 Написати `Tests/Functional/Filament/Pages/EditCareerReferenceTest` (Livewire::test): заповнення поточним довідником, порожній редактор без довідника, збереження зі сповіщенням, відсутність чужого довідника, помилка поля для задовгого тексту, редирект гостя з `/admin/career-reference` на `/admin/login`; перевірити, що тести проходять (`DB_DATABASE=hunt-board_testing vendor/bin/phpunit --filter EditCareerReferenceTest`)

## 3. Спільні фрагменти JSON-промту

- [x] 3.1 Додати в `BuildVacancyResumeJsonPromptTaskTest` еталонну перевірку повного тексту промту для фіксованої вакансії й резюме, поки шаблон ще не змінено; перевірити, що тест проходить на поточному коді
- [x] 3.2 Винести розділи «ФОРМАТ JSON», «СИНТАКСИС JSON» і «ВІДПОВІДЬ» з `prompts/vacancy-resume-json.blade.php` у `prompts/partials/json-format`, `json-syntax`, `json-answer`, а метод `values()` у `Support\PromptEnumValues`; перевірити, що еталонний тест із 3.1 проходить без змін еталону

## 4. Побудова промтів із довідника

- [x] 4.1 Створити шаблони `prompts/career-reference-master.blade.php` і `prompts/career-reference-vacancy.blade.php` на спільних фрагментах (фіксований `locale`, `icon: null`, правила чесного складання за довідником, тексти обраною мовою, технології англійською, для вакансії ще блок вакансії з `VacancyPromptText` і вимога підкреслити релевантний досвід)
- [x] 4.2 Додати `BuildCareerReferencePromptTask::run(int $userId, ResumeLocale $locale, ?Vacancy $vacancy = null)`; перевірити unit-тестами, що промт містить довідник без змін, `"locale": "en"` / `"locale": "uk"`, допустимі значення `level` і `employment_type`, формат `РРРР-ММ`, заборону вигадувати й вимогу лише JSON, а з вакансією ще назву, компанію й опис без HTML (і назву з компанією для вакансії без опису)

## 5. Дія «Промт з довідника»

- [x] 5.1 Винести JS копіювання з `CopyResumeTextAction::clipboardHandler()` у метод, що приймає JS-вираз тексту; `clipboardHandler(string $text)` лишається обгорткою над ним. Перевірити, що наявні тести копіювання в контейнерах `Resume` і `Vacancy` проходять
- [x] 5.2 Створити `CopyCareerReferencePromptAction::make(?Vacancy $vacancy = null)` і Blade-модалку `career-reference-prompt-modal` (перемикач мови на Alpine з English за замовчуванням, кнопка «Скопіювати промт», промти для всіх `ResumeLocale` у `Js::from`, без кнопки submit); неактивна з підказкою «Спершу заповніть довідник досвіду», коли `trim(content) === ''`
- [x] 5.3 Додати дію першою в `ListResumes::getHeaderActions()`; написати функціональний тест: дія видима, неактивна без довідника й для довідника з пробілів, а модалка містить промти з `"locale": "en"` і `"locale": "uk"`; перевірити, що тест проходить
- [x] 5.4 Додати дію першою в `ManageVacancyResumes::getHeaderActions()` з `hidden(vacancyHasOwnSentResume())`; написати функціональний тест: модалка містить промт із даними вакансії, дія прихована за наявності надісланої копії й з'являється після скасування надсилання; перевірити, що тест проходить

## 6. Перевірка

- [x] 6.1 Запустити повні тести контейнерів `Resume` і `Vacancy` на тестовій БД (`DB_DATABASE=hunt-board_testing vendor/bin/phpunit app/Containers/AppSection/Resume app/Containers/AppSection/Vacancy`) і переконатися, що всі проходять
- [x] 6.2 Запустити `vendor/bin/phpstan analyse` і `composer fixer`; перевірити, що PHPStan без помилок, а нові файли мають лише теговий PHPDoc без коментарів
- [x] 6.3 Вручну в браузері: зберегти довідник, скопіювати промт з довідника в розділі «Резюме» й на сторінці вакансії для обох мов і переконатися, що в буфері правильний промт, а сповіщення «Скопійовано» з'являється

## Workflow follow-up

- Після проходження тестів і перевірки архівувати зміну командою `openspec archive add-career-reference`.
