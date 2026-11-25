# Tasks

Тести запускати з `DB_DATABASE=hunt-board_testing` всередині контейнера `app`, щоб не стерти dev-базу.

## 1. Дані: таблиця `vacancy_resume` і модель

- [x] 1.1 Створити міграцію `Resume/Data/Migrations/*_create_vacancy_resume_table.php` (`vacancy_id` FK cascade, `resume_id` FK cascade unique, `sent_at` date nullable, timestamps) з часовою міткою після `create_resumes_table`; перевірити `docker compose exec app php artisan migrate` і тестом у `Resume/Tests/Unit/Data/MigrationTest.php` (колонки, унікальність `resume_id`, каскад з боку вакансії й резюме)
- [x] 1.2 Додати модель `Resume/Models/VacancyResume.php` (fillable, cast `sent_at` → date, `vacancy()`, `resume()`), фабрику `VacancyResumeFactory` зі станом `sent()` і репозиторій `VacancyResumeRepository`; перевірити unit-тестом створення через фабрику
- [x] 1.3 Додати `Resume::vacancyResume(): HasOne` і `Resume::isSent(): bool`, а також `Vacancy::resumes(): BelongsToMany` через `vacancy_resume` з `withPivot('sent_at')`; перевірити unit-тестами звʼязків і `isSent()` для ненадісланої, надісланої й master-резюме

## 2. Текстове подання резюме

- [x] 2.1 Реалізувати `Resume/Support/HtmlToPlainText.php` (абзаци, `<br>`, `ul`/`ol`, посилання `текст (url)`, декодування сутностей, стискання порожніх рядків); перевірити unit-тестом `HtmlToPlainTextTest` на абзаці з жирним, маркованому й нумерованому списках, посиланні, порожньому HTML і `null`
- [x] 2.2 Реалізувати `Resume/Tasks/BuildResumeTextTask.php` поверх `BuildResumeDocumentTask`: шапка `# Імʼя Прізвище`, заголовок, посилання `Підпис: url`, секції `## …` з перекладами `pdf.sections.*`, навички, досвід `### Посада | Компанія` з рядком мета й проєктами (`Role:` / `Tech Stack:`), освіта, мови; перевірити `BuildResumeTextTaskTest` за сценаріями спеку `resume-plain-text` (приховані записи, порожня секція, лише імʼя, en/uk заголовки, досвід із проєктом, група навичок, рівень мови)

## 3. Копіювання резюме під вакансію

- [x] 3.1 Додати виключення `Resume/Exceptions/ResumeCopyUnavailable.php` (404) і `Resume/Exceptions/ResumeLocked.php` (403)
- [x] 3.2 Реалізувати `Resume/Tasks/ReplicateResumeTask.php`: копія резюме з `kind = application` і всіх дочірніх записів (посилання, навички зі стеком, досвід із проєктами й стеком, освіта, мови) зі збереженням `sort_order`, `is_visible` і `sort` технологій; перевірити `ReplicateResumeTaskTest` (повнота копії, незалежність копії від джерела в обидва боки)
- [x] 3.3 Реалізувати `Resume/Tasks/CreateVacancyResumeTask.php` і `Resume/Actions/CreateVacancyResumeAction.php` (транзакція: пошук master-резюме користувача → реплікація → звʼязок), де не-master або чуже резюме дає `ResumeCopyUnavailable`; перевірити unit-тестом дії (успіх, чуже резюме, копія як джерело, дві копії однієї вакансії)

## 4. Позначка надсилання й блокування

- [x] 4.1 Реалізувати `UpdateVacancyResumeTask`, `MarkVacancyResumeSentAction` і `UnmarkVacancyResumeSentAction`; перевірити unit-тестами запис і очищення `sent_at`
- [x] 4.2 Заборонити `update` і `delete` надісланого резюме в `ResumePolicy`; перевірити розширеним `ResumePolicyTest`
- [x] 4.3 Додати перевірку блокування на початку `UpdateResumeAction` і `DeleteResumeAction` (кидає `ResumeLocked`); перевірити в `ResumeActionsTest`, що надіслана копія не змінюється й не видаляється, а ненадіслана змінюється

## 5. Видалення вакансії видаляє копії

- [x] 5.1 Реалізувати `Resume/Tasks/DeleteVacancyResumesTask.php` і викликати його в `DeleteVacancyAction` перед `DeleteVacancyTask` у тій самій транзакції; перевірити unit-тестом дії (надіслана й ненадіслана копії видалені, копія іншої вакансії й master лишаються)

## 6. Розділ «Резюме»: лише master і режим лише для читання

- [x] 6.1 Відфільтрувати таблицю `/admin/resumes` за `kind = master` через `modifyQueryUsing` (не в `getEloquentQuery`) і виділити колонки картки в `ResumesTable::cardColumns()`; перевірити Livewire-тестом `ListResumes`, що копія не показується, а master показується
- [x] 6.2 У `EditsResumeSection` перевизначити `authorizeAccess()` на `view`, вимкнути форму й прибрати кнопки форми для надісланого резюме, приховати `DeleteAction` в `EditResume`; перевірити Livewire-тестами, що вкладки надісланої копії відкриваються з вимкненими полями без «Зберегти»/«Видалити», а ненадіслана копія зберігається
- [x] 6.3 Додати трейт `Pages/Concerns/LinksBackToVacancy.php` (хлібні крихти через вакансію й дія «До вакансії») і підключити його до всіх вкладок і `PreviewResume`; перевірити Livewire-тестом, що копія має дію «До вакансії» з URL сторінки «Резюме» вакансії, а master не має

## 7. Сторінка «Резюме» вакансії

- [x] 7.1 Створити сторінку `Vacancy/UI/Filament/Resources/Vacancies/Pages/ManageVacancyResumes.php` (`ManageRelatedRecords`, звʼязок `resumes`, маршрут `/{record}/resumes`, заголовок і хлібні крихти з назвою вакансії) і додати її третьою в `getRecordSubNavigation`; перевірити функціональними тестами відкриття сторінки, редирект гостя та наявність пунктів «Огляд», «Нотатки», «Резюме»
- [x] 7.2 Створити `Vacancy/.../Tables/VacancyResumesTable.php`: колонки з `ResumesTable::cardColumns()`, бейдж «Надіслано dd.mm.yyyy», фільтр за поточним користувачем, eager load, порядок від нещодавно змінених, порожній стан; перевірити Livewire-тестом показ лише копій цієї вакансії й поточного користувача та бейдж
- [x] 7.3 Додати дію «Створити резюме» в шапку й порожній стан (Select з master-резюме користувача, обовʼязковий) з викликом `CreateVacancyResumeAction`; перевірити Livewire-тестом успішне створення, опції вибору (лише власні master) і помилку валідації без вибору
- [x] 7.4 Додати дії картки: «Переглянути» (`PreviewResumeAction`), «Редагувати» (URL `ResumeResource` edit), «Видалити» (`DeleteResumeAction`), «Позначити надісланим» (DatePicker, за замовчуванням сьогодні), «Скасувати надсилання» (з підтвердженням) з видимістю за `isSent()`; перевірити Livewire-тестами видимість дій для надісланої й ненадісланої копій, позначку, скасування й видалення

## 8. Копіювання тексту й промту

- [x] 8.1 Перенести текст промту дослівно в `Resume/UI/WEB/Views/prompts/vacancy-resume-match.blade.php` з `{!! $vacancyText !!}` і `{!! $resumeText !!}` та реалізувати `Resume/Tasks/BuildVacancyResumePromptTask.php` (рядки «Посада», «Компанія», опис без розмітки); перевірити unit-тестом, що промт містить назву, компанію, опис без HTML і текст резюме, не містить `{{vacancy_description}}`/`{{resume_text}}`, і що вакансія без опису дає лише назву й компанію
- [x] 8.2 Додати дії `CopyResumeTextAction` і `CopyResumePromptAction` з `alpineClickHandler` (`navigator.clipboard.writeText` + сповіщення «Скопійовано» або помилка в `.catch`) на картку копії, доступні й для надісланих; перевірити Livewire-тестом, що дії присутні на картці, а згенерований обробник містить текст резюме

## 9. Перевірка

- [x] 9.1 Запустити `composer fixer`, `vendor/bin/phpstan analyse` і тести контейнерів `Resume` та `Vacancy`, переконатися, що все зелене
- [x] 9.2 Вручну в браузері: створити копію з master, відредагувати її, позначити надісланою (вкладки лише для перегляду), скасувати надсилання, скопіювати текст і промт та вставити в редактор, видалити вакансію й переконатися, що копії зникли

## Workflow follow-up

- Після проходження перевірок заархівувати зміну через `openspec archive add-vacancy-resumes`.
