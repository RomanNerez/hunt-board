# Tasks

## 1. Схема й модель

- [x] 1.1 Додати міграцію `app/Containers/AppSection/Vacancy/Data/Migrations/2026_12_08_100000_drop_applied_at_from_vacancies_table.php` за зразком `drop_notes_from_vacancies_table` (`up` — видалити `applied_at`, `down` — повернути `date('applied_at')->nullable()`); оновити `Tests/Unit/Data/Migrations/MigrationTest.php`, щоб `vacancies` не мала `applied_at`; перевірка: тест міграцій проходить
- [x] 1.2 У `Vacancy` прибрати `applied_at` з `$fillable`, лишивши cast `date` і `@property CarbonImmutable|null $applied_at`; перевірка: `CreateVacancyActionTest` оновлено (без `applied_at` у даних і асертах) і він проходить
- [x] 1.3 Додати в `Vacancy` scope `scopeWithAppliedAt(Builder $query, int $userId)` через `withMin` по `resumes` з `resumes.user_id = $userId` і псевдонімом `applied_at`, та метод `appliedAtFor(int $userId): CarbonImmutable|null`; PHPDoc лише з тегами; перевірка: unit-тест у `Tests/Unit/Models/` — без надісланих копій `null`, найраніша з кількох `sent_at`, чужі копії не враховуються, для scope і методу
- [x] 1.4 Прибрати `applied_at` з `VacancyFactory`; перевірка: тести контейнера Vacancy не падають на фабриці

## 2. Filament UI

- [x] 2.1 `VacancyForm`: прибрати `DatePicker::make('applied_at')` із секції «Дати»; перевірка: functional-тест, що форма створення/редагування не має поля `applied_at` (`assertFormFieldDoesNotExist`)
- [x] 2.2 `VacanciesTable`: додати `modifyQueryUsing` з `withAppliedAt((int) Auth::id())`, колонку «Дата відгуку» лишити sortable з форматом `d.m.Y` і `—`; перевірка: у `ListVacanciesTest` тести — дата з надісланої копії показується, без копії `—`, сортування за `applied_at` за зростанням
- [x] 2.3 `VacancyInfolist`: `TextEntry::make('applied_at')` отримує `->state(fn (Vacancy $record) => $record->appliedAtFor((int) Auth::id()))`; перевірка: у `ViewVacancyTest` `testShowsAllAttributes` створює надіслану копію замість `applied_at` і бачить «20.11.2026»; додати тест, що після «Позначити надісланим» на сторінці «Резюме» огляд показує нову дату, а після «Скасувати надсилання» — `—`
- [x] 2.4 Перевірити, що редагування вакансії в боковій панелі на «Огляді» не падає (strict mode) і після збереження показує дату відгуку; перевірка: наявний `testEditChangesStatusAndRefreshesOverview` проходить з вакансією, що має надіслану копію

## 3. Блокування копій вакансії після надсилання

- [x] 3.1 Додати `ResumeLocked::becauseVacancyResumeWasSent()`, а в `Resume` — метод `isLocked(): bool`, який повертає true, коли у вакансії копії є надіслана копія того самого `user_id`; перевірка: unit-тест моделі — надіслана копія заблокована, сусідня копія заблокована, копія іншої вакансії й копія з чужим надсиланням не заблоковані
- [x] 3.2 Розширити `EnsureResumeIsNotLockedTask` на сусідні копії й викликати його в `MarkVacancyResumeSentAction`; перевірка: у `VacancyResumeSentActionsTest` позначити другу копію надісланою не можна, а `UpdateResumeAction` / `DeleteResumeAction` для сусідньої копії кидають `ResumeLocked`
- [x] 3.3 Створити Task `EnsureVacancyHasNoSentResumeTask` і викликати її в `CreateVacancyResumeAction` та `CreateVacancyResumeFromJsonAction`; перевірка: unit-тести — створення з master і з JSON для вакансії з надісланою копією кидає `ResumeLocked`, і кількість резюме не змінюється
- [x] 3.4 Перевести `ResumePolicy::update/delete`, `EditResume` і `EditsResumeSection` з `isSent()` на `isLocked()`; перевірка: тест Policy для сусідньої копії й functional-тест, що `/admin/resumes/{id}/edit` сусідньої копії має вимкнені поля без «Зберегти» та «Видалити»
- [x] 3.5 Додати `Vacancy::hasSentResumeOf(int $userId): bool` і сховати «Створити резюме» (у шапці й у порожньому стані) та «Створити з JSON» у `ManageVacancyResumes`; перевірка: у `ManageVacancyResumesTest` дії приховані при надісланій копії й знову видимі після скасування надсилання
- [x] 3.6 У `VacancyResumesTable` перевести «Редагувати», «Видалити» й «Позначити надісланим» на `isLocked()` і оновити описи модалок `markSent` / `unmarkSent`, щоб вони згадували блокування інших копій; перевірка: тест картки сусідньої копії (немає цих трьох дій, але є перегляд і копіювання) і тест, що чужа надіслана копія не блокує

## 4. Меню дій картки копії

- [x] 4.1 Перевірити через `search-docs` (Filament 5), як `ActionGroup` показує дії, налаштовані через `iconButton()`, і як тести викликають дії в групі; записати висновок у design.md, якщо він відрізняється від рішення 7
- [x] 4.2 Загорнути всі `recordActions()` у `VacancyResumesTable` в один `ActionGroup` з іконкою `OutlinedEllipsisVertical` і підказкою «Дії»; прибрати `iconButton()` / `tooltip()` з дій усередині групи; спільні класи дій не змінювати; перевірка: `testUnsentCopyActions` і `testSentCopyActions` проходять (якщо треба, оновлені під групу), а картки розділу «Резюме» без змін
- [x] 4.4 Прибрати `recordUrl` у `VacancyResumesTable` і додати в меню дію «Відкрити» (`open`, видима лише для заблокованої копії, веде на `/admin/resumes/{id}/edit`); перевірка: тест, що таблиця не має URL запису, «Відкрити» видима для надісланої й сусідньої копії з правильною адресою і прихована для незаблокованої
- [x] 4.3 Вручну відкрити `/admin/vacancies/{id}/resumes`: на картці лише кнопка меню, у меню пункти з назвами, а набір дій для ненадісланої, надісланої й заблокованої копій відповідає спеці

## 5. Перевірка

- [x] 5.1 Прогнати `grep -rn "applied_at" app` і переконатися, що лишилися лише scope, cast/PHPDoc моделі, таблиця, infolist, міграції й тести; прогнати `grep -rn "isSent()" app`, щоб `isSent()` лишився лише в бейджі, «Скасувати надсилання» й `isLocked()`
- [x] 5.2 Запустити тести контейнерів Vacancy і Resume з тестовою БД (`DB_DATABASE=hunt-board_testing vendor/bin/phpunit --filter 'Vacancy|Resume'` у контейнері `app`) — усі зелені
- [x] 5.3 Запустити `vendor/bin/phpstan analyse` і `composer fixer` — без помилок
- [x] 5.4 Застосувати міграцію в dev (`docker compose exec app php artisan migrate`) і перевірити вручну `/admin/vacancies`: колонка «Дата відгуку» відображає дати з надісланих копій

## Workflow follow-up

- Після виконання всіх задач — `openspec archive derive-vacancy-applied-date`.
