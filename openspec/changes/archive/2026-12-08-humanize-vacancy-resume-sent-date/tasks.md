# Tasks

## 1. Відносна дата в позначці «Надіслано»

- [x] 1.1 У `app/Containers/AppSection/Vacancy/UI/Filament/Resources/Vacancies/Tables/VacancyResumesTable.php` додати приватний статичний метод `sentForHumans(CarbonImmutable $sentAt): string` зі стандартним `diffForHumans()` Carbon щодо поточного моменту (`parts` = 1, `locale` застосунку); PHPDoc лише з тегами, без коментарів
- [x] 1.2 У `sentBadgeColumn()` замінити `formatStateUsing()` на `'Надіслано ' . self::sentForHumans($state)` і додати `->tooltip()` з точною датою `d.m.Y`; перевірити на `/admin/vacancies/{id}/resumes`, що бейдж показує відносну дату, а підказка — точну
- [x] 1.3 У `ManageVacancyResumesTest` оновити `testSentCopyShowsSentBadge` (зафіксувати `Carbon::setTestNow('2026-11-23')`, очікувати «Надіслано 3 дні тому» і «20.11.2026»), `testMarkSentDefaultsToNowAndStoresDateTime` (зафіксований час 25.11.2026 10:00, очікувати «Надіслано 10 годин тому») і `testUnmarkSentClearsDate` (перевіряти відсутність «Надіслано »); тести зелені
- [x] 1.4 Додати в `ManageVacancyResumesTest` тест із `#[DataProvider]` для сценаріїв «10 годин тому», «1 день тому», «2 тижні тому» зі специфікації; прогнати `DB_DATABASE=hunt-board_testing vendor/bin/phpunit --filter ManageVacancyResumesTest` — усі зелені

## 2. Відносна дата створення на картці резюме

- [x] 2.1 Перенести `sentForHumans()` з `VacancyResumesTable` у `ResumesTable` як публічний `dateForHumans(CarbonInterface $date): string` (стандартний `diffForHumans()` щодо поточного моменту); `VacancyResumesTable::sentBadgeColumn()` викликає `ResumesTable::dateForHumans()`
- [x] 2.2 У `ResumesTable::cardColumns()` колонка `created_at` показує `'Створено ' . self::dateForHumans($state)` замість `dateTime('d.m.Y')` і має `->tooltip()` з точними датою й часом `d.m.Y H:i`
- [x] 2.3 У `ListResumesTest` додати тест «Відносна дата створення» (зафіксований час 23.11.2026 10:00, резюме створене о 09:55 → «Створено 5 хвилин тому» і «23.11.2026 09:55»); у `ManageVacancyResumesTest` — тест «Створено 11 годин тому» для копії, створеної 22.11.2026 о 23:00; прогнати `ListResumesTest` і `ManageVacancyResumesTest` на `hunt-board_testing` — усі зелені

## 3. Дата й час надсилання

- [x] 3.1 Додати міграцію в `app/Containers/AppSection/Resume/Data/Migrations/`, що змінює `vacancy_resume.sent_at` на `dateTime` (nullable), з `down()` назад у `date`; оновити очікуваний тип у `MigrationTest`
- [x] 3.2 Каст `sent_at` у `VacancyResume` → `datetime`; прибрати `startOfDay()` з `MarkVacancyResumeSentAction`; оновити `VacancyResumeSentActionsTest` і `VacancyResumeTest` (час зберігається)
- [x] 3.3 У `VacancyResumesTable::markSentAction()` замінити `DatePicker` на `DateTimePicker` без секунд із поточним моментом за замовчуванням; підказка позначки «Надіслано» — `d.m.Y H:i`; оновити `ManageVacancyResumesTest` під сценарії специфікації; прогнати тести контейнерів Resume і Vacancy — усі зелені

## 4. Перевірка якості

- [x] 4.1 Прогнати `vendor/bin/phpstan analyse` без нових помилок
- [x] 4.2 Прогнати `composer fixer` і переконатися, що змінені файли не містять коментарів, а PHPDoc лишився лише з тегами

## Workflow follow-up

- Після злиття заархівувати зміну: `openspec archive humanize-vacancy-resume-sent-date` і перевірити `openspec validate --specs --strict`.
