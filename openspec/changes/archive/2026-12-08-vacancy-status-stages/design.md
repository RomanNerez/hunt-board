# Design

## Context

- Статус (`app/Containers/AppSection/Status`) зараз має лише `name` (унікальний) і `color` (`StatusColor`). Форма й таблиця статусів — simple-ресурс `ManageStatuses` з модалками, записи йдуть через `Create/Update/DeleteStatusAction`.
- Вакансія (`app/Containers/AppSection/Vacancy`) має `status_id` і `next_action_at`, яке користувач задає вручну в секції «Дати» форми `VacancyForm`. Форма спільна для модалки створення на `ListVacancies` і бокової панелі «Редагувати» на `ViewVacancy`. Записи йдуть через `CreateVacancyAction` / `UpdateVacancyAction`.
- Історію вакансії ведуть нотатки `VacancyNote` (`title`, `body` як rich text, обов'язковий, `occurred_at`) через `CreateVacancyNoteTask`.
- Позначка надсилання копії резюме живе в іншому контейнері: `Resume\Actions\MarkVacancyResumeSentAction` пише `vacancy_resume.sent_at`. Подій між контейнерами в проєкті ще немає, але Apiato автоматично знаходить слухачів у `app/Containers/*/*/Listeners`.
- У базі зараз один статус «Test», який використовує одна вакансія.

## Goals / Non-Goals

**Goals:**
- Дати статусам етап і правила дат (`stage`, `requires_event_date`, `follow_up_days`, `sort`), зрозумілі коду наступної зміни (нагадування).
- Одне місце, де рахуються дати вакансії під час зміни статусу. Його використовують створення, модалка «Змінити статус» і автоперехід у «Відгукнувся».
- Явна дія «Змінити статус» з автоматичною нотаткою.
- Стартовий набір статусів, щоб автоматика працювала одразу після `migrate`.

**Non-Goals:**
- Надсилання нагадувань, планувальник, `follow_ups_count`, кнопка «Нагадав про себе», перехід у «Мовчуни». Це наступна зміна.
- Колонки й фільтри дат у таблиці вакансій, віджет на дашборді.
- Таблиця подій вакансії.

## Decisions

### 1. Етап — enum у контейнері Status, назви статусів лишаються вільними
`App\Containers\AppSection\Status\Enums\StatusStage` (string-backed, `HasLabel`) зі значеннями `saved`, `applied`, `interviewing`, `offer`, `hired`, `rejected`, `withdrawn`, `ghosted` і методом `isFinal(): bool`. Колонка `statuses.stage` — `string(20)`.
- **Чому:** код спирається на етап, а користувач і далі сам називає й фарбує статуси та може мати кілька статусів одного етапу (кілька співбесід).
- **Альтернативи:** (а) жорсткий enum замість таблиці статусів: втрачається гнучкість назв і кольорів, а наявний CRUD довелося б викинути; (б) колонка `system_key` лише для кількох «службових» статусів: автоматиці потрібна семантика всіх статусів (фінальний чи ні), тож вийшло б два механізми замість одного.

### 2. Правила дат зберігаються в статусі, а розрахунок живе в моделі `Status`
Нові колонки: `requires_event_date` (bool, default false), `follow_up_days` (unsignedSmallInteger, nullable), `sort` (integer, default 0). Модель `Status` отримує методи `isFinal(): bool` і `suggestNextActionAt(?CarbonImmutable $eventAt, CarbonImmutable $now): ?CarbonImmutable`, який повертає null для фінального етапу або порожнього інтервалу, інакше `($eventAt ?? $now)->addDays(follow_up_days)`.
- **Чому:** один чистий метод використовують і Filament-форми (підстановка в поле «Нагадати»), і Tasks (збереження), тож UI й бекенд рахують однаково.
- **Альтернатива:** окремий сервісний клас. Для однієї формули це зайве.

### 3. Стартові статуси додає міграція
Міграція контейнера Status (`2026_12_08_200000_add_stage_columns_to_statuses_table.php`) додає колонки (`stage` з default `saved`, тож наявні статуси отримують етап «Збережена»), а потім вставляє 11 статусів через `DB::table('statuses')->insertOrIgnore(...)`. Унікальний індекс на `name` гарантує, що наявний статус з такою назвою не зміниться. `down()` видаляє лише колонки, але не рядки.
- **Чому:** автоматика залежить від наявності статусів етапів `saved` і `applied`, а `migrate` — єдиний крок, який точно виконується в усіх середовищах. Інфраструктури сидерів для контейнерів у проєкті немає (`InitialDeploymentDataSeeder` порожній).
- **Альтернативи:** сидер або artisan-команда. Їх легко забути запустити, і тоді автоматика тихо не спрацює.
- **Наслідок для тестів:** `RefreshDatabase` виконує міграції, тому в тестовій базі одразу є 11 статусів. Тести, які рахують статуси або шукають за назвою, треба перевірити (задача в tasks.md).

### 4. Вакансія: `event_at` і `status_changed_at`
Міграція контейнера Vacancy додає `event_at` (dateTime, nullable) і `status_changed_at` (dateTime, nullable) та заповнює `status_changed_at = created_at` для наявних рядків. `next_action_at` лишається як є, змінюється лише підпис у UI («Нагадати»). `status_changed_at` не входить у `$fillable` форм: його ставить лише Task.

### 5. Підготовка атрибутів статусу — один Task
`Vacancy\Tasks\PrepareVacancyStatusAttributesTask::run(Status $status, ?Vacancy $current, array $input, CarbonImmutable $now): array` повертає `status_id`, `event_at`, `next_action_at` і, якщо статус змінився або вакансії ще немає, `status_changed_at`. Правила:
- фінальний етап: `event_at = null`, `next_action_at = null`;
- статус не потребує дати події: `event_at = null`;
- статус потребує дати, а її немає: `ValidationException` для `event_at` (захист на бекенді, бо форма вже валідує);
- `next_action_at` із вхідних даних, якщо ключ передано (навіть null, тобто користувач свідомо очистив поле), інакше `$status->suggestNextActionAt(...)`.

Його використовують `CreateVacancyAction`, `ChangeVacancyStatusAction` і `MoveVacancyToAppliedAction`.
- **Альтернатива:** логіка в кожній Action окремо. Це три копії правил, які легко розійдуться.

### 6. Нова Action `ChangeVacancyStatusAction`, статус зникає з `UpdateVacancyAction`
`ChangeVacancyStatusAction::run(int $vacancyId, array $data): Vacancy` у транзакції знаходить вакансію й статус, викликає `PrepareVacancyStatusAttributesTask`, `UpdateVacancyTask` і `CreateVacancyNoteTask`. `UpdateVacancyAction` викидає `status_id` і `status_changed_at` з даних (`Arr::except`), тож статус змінюється лише через `ChangeVacancyStatusAction`.
- **Чому:** зміна статусу — окремий сценарій із побічними ефектами (нотатка, а в наступній зміні скидання лічильника follow-up). Тому вона заслуговує на окрему Action, а не на гілку в загальному оновленні.

### 7. Текст автоматичної нотатки
Заголовок: `Статус: <name>`. Body (rich text, обов'язковий): `<p>Подія: дд.мм.рррр гг:хх</p>`, якщо є `event_at`, і `<p>коментар</p>`, якщо є коментар (екранується через `e()`, бо `body` проходить `sanitizeRichText`). Якщо немає ні того, ні іншого, body — `<p>Статус змінено на «<name>».</p>`. `occurred_at` — момент збереження.

### 8. Автоперехід у «Відгукнувся» через подію між контейнерами
- `Resume\Events\VacancyResumeMarkedSent` (`int $vacancyId`, `CarbonImmutable $sentAt`) надсилається з `MarkVacancyResumeSentAction` після оновлення. Action обгортається в `DB::transaction`, щоб позначка й перехід статусу були атомарними.
- `Vacancy\Listeners\MoveVacancyToAppliedListener` (синхронний, без `ShouldQueue`) викликає `Vacancy\Actions\MoveVacancyToAppliedAction::run(int $vacancyId, CarbonImmutable $sentAt)`.
- Action: якщо етап поточного статусу не `saved`, нічого не робить. Інакше знаходить статус через `Status\Tasks\FindFirstStatusOfStageTask` (`stage = applied`, `orderBy sort, id`). Якщо його немає, нічого не робить. Якщо є, готує атрибути з `$now = $sentAt` і порожнім input, оновлює вакансію й створює нотатку.
- **Чому подія:** контейнер Resume не має знати про правила статусів вакансії. Слухача Apiato знаходить автоматично.
- **Альтернатива:** прямий виклик Vacancy-Action з Resume-Action. Це простіше, але зв'язує контейнери в зворотному напрямку (Resume → правила Vacancy).

### 9. Filament UI
- **Status:** `StatusForm` отримує `Select stage` (`options(StatusStage::class)`, required, live), `Toggle requires_event_date`, `TextInput follow_up_days` (integer, 1–365, суфікс «дн») і `TextInput sort` (integer, default 0). Для фінального етапу toggle і інтервал приховані, а правила `prohibited` / `accepted false` відхиляють передані значення. `StatusesTable`: колонки етапу (badge), дати події (іконка), інтервалу; `defaultSort('sort')`, вторинне сортування за назвою.
- **Спільні поля дат:** `Vacancy\UI\Filament\Resources\Vacancies\Schemas\VacancyStatusDateFields` повертає `DateTimePicker event_at` (visible/required через `Status::requires_event_date` обраного статусу, `live`, `afterStateUpdated` перераховує `next_action_at`) і `DateTimePicker next_action_at` («Нагадати», прихований для фінального статусу). Статус береться з `Get('status_id')` у формі створення й модалці або з запису в боковій панелі.
- **`VacancyForm`:** `status_id` стає `live()` і показується лише під час створення (`hiddenOn('edit')`: модалка `CreateAction` має операцію `create`, бокова панель `EditAction` — `edit`). Його `afterStateUpdated` підставляє `next_action_at`. Секція «Дати» використовує `VacancyStatusDateFields`. Вибір статусу сортується `orderBy('sort')->orderBy('name')`.
- **Модалка:** `UI/Filament/Resources/Vacancies/Actions/ChangeStatusAction.php` (поруч із `CopyResumePromptAction`): `Action::make('changeStatus')` з полями `status_id`, `VacancyStatusDateFields`, `Textarea comment`. `fillForm` бере поточні значення, `action()` викликає `ChangeVacancyStatusAction`, потім `$record->refresh()`. Додається в `ViewVacancy::getHeaderActions()` перед «Редагувати».
- **`VacancyInfolist`:** у секції «Дати» з'являються «Статус змінено», «Подія», «Нагадати» (формат `d.m.Y H:i`).

## Risks / Trade-offs

- **[Стартові статуси в тестовій базі]** → після міграції в тестах є 11 статусів. Тести, що перевіряють точну кількість статусів чи порожній стан, треба виправити. У нових тестах використовувати власні статуси з factory-станами або брати стартові за назвою.
- **[Статуси без етапу `applied`]** → якщо користувач видалить усі статуси етапу «Відгукнувся», автоперехід мовчки не спрацює. Це прийнятно й задокументовано сценарієм. Попередження в UI можна додати пізніше.
- **[Статус у даних оновлення]** → якщо якийсь код і далі передає `status_id` в `UpdateVacancyAction`, значення буде проігноровано без помилки. Тест фіксує цю поведінку.
- **[Часовий пояс]** → `suggestNextActionAt` працює з тим самим часовим поясом, що й `DateTimePicker` (app timezone). Окремої логіки часових поясів не додається.
- **[Автоматична нотатка й транзакція Resume]** → помилка в слухачі відкотить і позначку надсилання. Це свідомий вибір на користь узгодженості даних.
