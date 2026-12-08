# Tasks

## 1. Статус: етап і правила дат

- [x] 1.1 Створити enum `Status\Enums\StatusStage` (8 значень, `HasLabel` з українськими підписами, `isFinal()`). Перевірка: unit-тест `StatusStageTest` на `isFinal()` для всіх значень.
- [x] 1.2 Міграція `add_stage_columns_to_statuses_table`: `stage` (string 20, default `saved`), `requires_event_date` (bool, default false), `follow_up_days` (unsignedSmallInteger, nullable), `sort` (integer, default 0) і вставка 11 стартових статусів через `insertOrIgnore`. Перевірка: тест міграції, що наявний статус отримав `saved`, усі 11 статусів існують з правильними атрибутами, а статус з наявною назвою не змінено.
- [x] 1.3 Оновити модель `Status` (fillable, casts, PHPDoc), додати `isFinal()` і `suggestNextActionAt()`. Перевірка: unit-тест на розрахунок від дати події, від `now`, порожній інтервал і фінальний етап.
- [x] 1.4 Оновити `StatusFactory`: default `stage = saved`, стани `stage()`, `requiresEventDate()`, `followUpDays()`. Перевірка: тести з 1.3 використовують ці стани.
- [x] 1.5 Додати `Status\Tasks\FindFirstStatusOfStageTask` (сортування `sort`, `id`). Перевірка: unit-тест на вибір статусу з найменшим `sort` і на null без статусів етапу.

## 2. Статус: Filament

- [x] 2.1 `StatusForm`: поля етапу, «Потребує дати події», інтервалу (1–365, суфікс «дн») і порядку; для фінального етапу toggle й інтервал приховані та відхиляються валідацією. Перевірка: функціональні тести `ManageStatusesTest` на створення з етапом, відсутній етап, некоректний інтервал, фінальний етап з інтервалом або дата події.
- [x] 2.2 `StatusesTable`: колонки етапу, дати події, інтервалу; сортування за `sort`, потім за назвою. Перевірка: функціональний тест на видимість колонок і порядок.
- [x] 2.3 Виправити наявні тести контейнера Status, які ламаються через стартові статуси в тестовій базі. Перевірка: `vendor/bin/phpunit app/Containers/AppSection/Status` зелений.

## 3. Вакансія: дані й логіка зміни статусу

- [x] 3.1 Міграція `add_status_dates_to_vacancies_table`: `event_at`, `status_changed_at` (nullable dateTime), заповнення `status_changed_at = created_at`. Оновити модель `Vacancy` (fillable `event_at`, casts, PHPDoc) і `VacancyFactory`. Перевірка: оновлений `Vacancy` `MigrationTest`.
- [x] 3.2 `Vacancy\Tasks\PrepareVacancyStatusAttributesTask` за правилами з design.md §5. Перевірка: unit-тест на фінальний етап, очищення `event_at`, `ValidationException` без потрібної дати, явний і пропонований `next_action_at`, `status_changed_at` лише при зміні статусу.
- [x] 3.3 `CreateVacancyAction` використовує `PrepareVacancyStatusAttributesTask`. Перевірка: оновлений `CreateVacancyActionTest` (`status_changed_at` = момент створення, дата події й «Нагадати» за статусом).
- [x] 3.4 `UpdateVacancyAction` ігнорує `status_id` і `status_changed_at`. Перевірка: unit-тест, що статус не змінюється через оновлення.
- [x] 3.5 `Vacancy\Actions\ChangeVacancyStatusAction`: транзакція, підготовка атрибутів, `UpdateVacancyTask`, нотатка за design.md §7. Перевірка: unit-тест `ChangeVacancyStatusActionTest` на зміну статусу, нотатку з датою й коментарем, нотатку без них, той самий статус без зміни `status_changed_at`, фінальний статус очищає дати.

## 4. Автоперехід у «Відгукнувся»

- [x] 4.1 Подія `Resume\Events\VacancyResumeMarkedSent`; `MarkVacancyResumeSentAction` обгорнути в `DB::transaction` і надсилати подію. Перевірка: unit-тест з `Event::fake()`, що подію надіслано з `vacancyId` і `sentAt`.
- [x] 4.2 `Vacancy\Actions\MoveVacancyToAppliedAction` і `Vacancy\Listeners\MoveVacancyToAppliedListener`. Перевірка: unit-тест Action на перехід зі `saved` з «Нагадати» = `sent_at` + інтервал і нотаткою, без змін для іншого етапу, без змін без статусу `applied`.
- [x] 4.3 Інтеграційний тест: позначення копії надісланою через `MarkVacancyResumeSentAction` переводить «Збережену» вакансію у «Відгукнувся»; скасування надсилання статус не повертає. Перевірка: тест зелений, слухач знайдено автоматично.

## 5. Вакансія: Filament

- [x] 5.1 `Schemas\VacancyStatusDateFields`: «Дата події» (visible/required за статусом, перерахунок «Нагадати» при зміні) і «Нагадати» (прихована для фінального статусу). Перевірка: тести 5.2–5.4.
- [x] 5.2 `VacancyForm`: `status_id` live, лише при створенні, підставляє «Нагадати», сортується за `sort`; секція «Дати» на `VacancyStatusDateFields`. Перевірка: `ListVacanciesTest` на створення зі співбесідою, створення без потрібної дати, «Збережену» вакансію без дат.
- [x] 5.3 Бокова панель «Редагувати»: немає поля статусу, перенесення дати події перераховує «Нагадати», ручне «Нагадати» зберігається. Перевірка: оновлений `ViewVacancyTest` (старий сценарій зміни статусу в панелі замінити сценарієм зміни локації).
- [x] 5.4 `UI/Filament/Resources/Vacancies/Actions/ChangeStatusAction` у шапці `ViewVacancy` перед «Редагувати». Перевірка: `ViewVacancyTest` на підставлений поточний статус, зміну статусу, обов'язкову дату події, пропоноване й власне «Нагадати», приховані поля для фінального статусу, створену нотатку.
- [x] 5.5 `VacancyInfolist`: «Статус змінено», «Подія», «Нагадати» у форматі `d.m.Y H:i`. Перевірка: `ViewVacancyTest` на показ дат на «Огляді».

## 6. Перевірка

- [x] 6.1 Застосувати міграції в dev-контейнері (`docker compose exec app php artisan migrate`) і переконатися через `database-query`, що є 11 стартових статусів, а «Test» має етап `saved`.
- [x] 6.2 Повний прогін `vendor/bin/phpunit` з тестовою базою зелений.
- [x] 6.3 `vendor/bin/phpstan analyse` і `composer fixer` без помилок.

## Workflow follow-up

- Після виконання всіх задач запустити `openspec archive vacancy-status-stages`.
- Наступна зміна (етапи 3–4): нагадування, `follow_ups_count`, «Нагадав про себе», «Мовчуни», колонки й віджет.
