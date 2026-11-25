# Tasks

Тести запускати з `DB_DATABASE=hunt-board_testing`.

## 1. Дані

- [x] 1.1 Створити міграцію `2026_11_25_100000_create_resume_skills_table.php` (`resume_id` FK cascade, `category` nullable, `sort_order`, `is_visible`, timestamps, індекс `(resume_id, sort_order)`). Оновити `Resume/Tests/Unit/Data/MigrationTest`. Перевірка: тест проходить, у dev виконано `migrate`.
- [x] 1.2 Створити модель `ResumeSkill` (`Stackable`, `HasStacks`, casts, `belongsTo` на резюме), фабрику `ResumeSkillFactory` і репозиторій `ResumeSkillRepository` за зразком `ResumeLanguage`. Додати `Resume::skills(): HasMany` з сортуванням за `sort_order`. Перевірка: тест на порядок `skills` і каскадне видалення груп разом із резюме.

## 2. Збереження

- [x] 2.1 Створити `ReplaceResumeSkillsTask` (відʼєднує технології старих груп, видаляє їх, створює нові з `sort_order` за позицією, порожня `category` стає `null`, `is_visible` за замовчуванням `true`, повертає створені групи). Перевірка: юніт-тест `ReplaceResumeSkillsTaskTest`, зокрема відсутність у `stackables` рядків видалених груп.
- [x] 2.2 У `UpdateResumeAction` і `CreateResumeAction` обробляти ключ `skills`: викликати `ReplaceResumeSkillsTask`, а для кожної створеної групи `SyncStacksTask`. Перевірка: `ResumeActionsTest` покриває заміну груп, порядок технологій, атомарність (помилка синхронізації відкочує зміни груп) і незмінність груп без ключа `skills`.
- [x] 2.3 У `DeleteResumeTask` відʼєднувати технології груп навичок резюме. Перевірка: тест, що після видалення резюме в `stackables` немає рядків його груп, а технології лишаються в довіднику.

## 3. Вкладка «Навички»

- [x] 3.1 Створити `Schemas/ResumeSkillsRepeater` (поля `category` max 255, `StackSelect` required, `is_visible` default true; перетягування, згортання, підпис за категорією або «Без категорії», «Додати групу») зі `stateFrom()`.
- [x] 3.2 Створити сторінку `Pages/EditResumeSkills` з `EditsResumeSection` і заповненням зі `skills.stacks`. Зареєструвати маршрут `skills` у `ResumeResource` і поставити вкладку між «Посилання» і «Досвід». Перевірка: `EditResumeSkillsTest` покриває заповнення наявних груп у порядку, збереження груп з технологіями й видимістю, помилки валідації (група без технологій, задовга категорія) без змін у БД, незмінність інших розділів після збереження. Оновити тест порядку вкладок (`ResumeResourceTest` або `EditResumeTest`) під новий рядок вкладок.

## 4. PDF

- [x] 4.1 Створити `Values/Pdf/ResumeDocumentSkill` і додати `skills` у `ResumeDocument`. У `BuildResumeDocumentTask` будувати видимі групи з технологіями в порядку. У `FindUserResumeTask` завантажувати `skills.stacks`. Перевірка: `BuildResumeDocumentTaskTest` (невидиму групу відкинуто, порядок груп і технологій, порожня категорія стає `null`) і `FindUserResumeTaskTest`.
- [x] 4.2 Додати ключ `sections.skills` у `Languages/{en,uk}/pdf.php`, секцію `pdf/sections/skills.blade.php` між `summary` і `experience` у `classic.blade.php` та стиль `.skills`. Перевірка: `ClassicResumePdfTemplateTest` за сценаріями «Група з категорією», «Група без категорії», «Немає видимих груп» і «Приховані групи навичок».

## 5. Перевірка

- [x] 5.1 Прогнати тести контейнерів `Resume` і `Stack` (`DB_DATABASE=hunt-board_testing vendor/bin/phpunit app/Containers/AppSection/Resume app/Containers/AppSection/Stack`), `vendor/bin/phpstan analyse` і `composer fixer`. Перевірка: тести зелені, нових помилок phpstan немає.
- [x] 5.2 Вручну у вкладці «Навички» додати групи «Backend» і без категорії, зберегти й перевірити вкладку «Перегляд»: секція навичок іде після короткого опису у форматі зі специфікації.

## Workflow follow-up

- Після перевірки архівувати зміну через `openspec archive add-resume-skills`.
