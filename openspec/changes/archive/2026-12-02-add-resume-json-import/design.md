## Context

- `CreateResumeAction::run(int $userId, array $data)` створює резюме й заповнює кожну секцію, присутню в `$data` (`array_key_exists` + `Replace*Task`), в межах `DB::transaction`.
- Формат `$data` збігається зі станом форм-репітерів: `links[]`, `skills[]` з `category` і `stacks` (масив **id**), `experiences[]` з `projects[]` (`stacks` — id), `educations[]`, `languages[]`. Дати Replace-таски приймають рядком і приводять до початку місяця через `CarbonImmutable::parse`.
- `SyncStacksTask` приймає лише id технологій. Довідник `stacks` має унікальний індекс `lower(name)` і обмеження довжини `Stack::NAME_MAX_LENGTH = 100`; `Stack::nameIsTaken()` порівнює без урахування регістру.
- Правила валідації зараз є лише у Filament-формах (`ResumeForm`, `Resume*Repeater`): обовʼязковість, `maxLength`, `startsWith` для адрес посилань, `afterOrEqual` для дат, `uniqueAmongSiblings` для мов, щонайменше одна технологія в групі.
- `summary` і `description` зберігаються HTML-рядком з `RichEditor`; при показі їх рендерить `RichContentRenderer` (tiptap), який відкидає невідомі вузли.
- Копіювання в буфер уже зроблено через `CopyResumeTextAction::clipboardHandler(string)`. Промт HR/ATS будує `BuildVacancyResumePromptTask` з Blade-шаблону `prompts/vacancy-resume-match`.
- Копію під вакансію створює `CreateVacancyResumeAction` (реплікацією master), звʼязок пише `CreateVacancyResumeTask`.

## Goals / Non-Goals

**Goals:**
- Одне місце, що описує формат JSON: побудова й розбір живуть поруч і перевіряються тестом «туди й назад».
- Створення з JSON іде через наявний `CreateResumeAction`, без копії логіки заповнення секцій.
- Усі помилки JSON видно в одному полі модального вікна з шляхом до значення.

**Non-Goals:**
- Перенесення правил валідації форм у спільний клас: форми лишаються як є (див. ризики).
- JSON Schema-файл для зовнішніх інструментів.
- Оновлення наявного резюме з JSON (див. рішення 0).

## Decisions

### 0. Лише створення з JSON, без оновлення наявного резюме

JSON завжди створює нове резюме: master у розділі «Резюме» або копію `application` під вакансію. Промт просить ШІ повернути повний JSON готового резюме, тож нове резюме з нього є повною адаптованою версією.

Альтернатива: дія «Оновити з JSON» з частковою заміною секцій. Відхилено: ШІ може повернути лише змінений запис замість усієї секції, і решта даних мовчки зникне. Крім того, довелося б окремо обробляти блокування надісланої копії, оновлення форми на кожній вкладці й режим валідації без обовʼязкових полів. Копія під вакансію і так створюється наново, тож оновлення не дає суттєвої вигоди.

### 1. Формат JSON — плоске дзеркало станів форм, технології назвами

Ключі збігаються з полями форм і `$data` Actions, щоб розбір був майже тотожним перетворенням: замість `stacks` (id) — `stack` (назви), дати `РРРР-ММ`, без `sort_order`, id і `kind`. Порядок задає масив.

Альтернативи: стандарт JSON Resume (`basics`, `work`, `skills.keywords`) — відомий ШІ, але не має проєктів усередині досвіду, груп навичок із довідника й `is_visible`, тож потребував би розширень і складного мапінгу в обидва боки. Окремі DTO на кожен елемент — більше коду без вигоди, бо Actions усе одно приймають масиви.

### 2. Побудова: `BuildResumeJsonTask`

`Resume/Tasks/BuildResumeJsonTask::run(Resume $resume): array<string, mixed>` завантажує `links`, `skills.stacks`, `experiences.projects.stacks`, `educations`, `languages` і повертає масив у форматі з рішення 1, включно з прихованими елементами. Метод `encode(Resume): string` повертає `json_encode` з `JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR`. Технології беруться в порядку pivot `sort`.

Альтернатива: перевикористати `stateFrom()` репітерів. Вони живуть в UI-шарі й повертають id технологій та повні дати, тож Task залежав би від Filament-класів.

### 3. Розбір і валідація: `ParseResumeJsonTask` + `ResumeJsonRules`

`Resume/Tasks/ParseResumeJsonTask::run(string $json): array<string, mixed>`:
1. `json_decode(..., true, flags: JSON_THROW_ON_ERROR)`; помилка або корінь не асоціативний масив → `ValidationException::withMessages(['json' => 'Некоректний JSON'])`.
2. `Validator::make($decoded, ResumeJsonRules::rules())` з правилами, що повторюють форми: `first_name`/`last_name` `required|string|max:255`, `locale` `in:` значень `ResumeLocale`, `links.*.url` `starts_with:http://,https://,mailto:,tel:|max:2048`, `links.*.icon` `nullable|in:` ключів `ResumeLinkIcon::all()`, `skills.*.stack` `required|array|min:1`, `*.stack.*` `string|max:100`, дати `nullable|date_format:Y-m`, `experiences.*.start_date` `required`, `end_date` `after_or_equal` відповідного початку, `languages.*.language` `distinct:ignore_case`, `level` / `employment_type` `in:` значень enum, `is_visible` `boolean`. Помилки збираються у `ValidationException` з ключем `json`, кожне повідомлення має префікс шляху (`experiences.0.company: ...`).
3. Нормалізація: лишаються лише відомі ключі, `kind` відкидається, відсутні масиви стають порожніми, дати `РРРР-ММ` → `РРРР-ММ-01`, `stack` лишається масивом назв.

`ResumeJsonRules` — клас у `Resume/Support` зі статичним `rules(): array<string, list<mixed>>`.

Створювати чи шукати технології Task не повинен (один Task — одна операція), тому назви лишаються назвами до рівня Action.

Альтернатива: декодувати JSON і заповнити ним Filament-форму, щоб валідували самі репітери. Працює лише на сторінках редагування з окремою формою на кожну вкладку й не підходить для модального вікна створення.

### 4. Технології за назвою: `FindOrCreateStacksByNamesTask` у контейнері `Stack`

`Stack/Tasks/FindOrCreateStacksByNamesTask::run(list<string> $names): list<int>` обрізає пробіли, прибирає дублікати без урахування регістру (лишає першу появу), одним запитом шукає наявні за `lower(name)` і створює відсутні через `StackRepository`. Повертає id у порядку назв. Задача живе в `Stack`, бо довідник належить йому, як і `SyncStacksTask`.

Альтернатива: викликати `CreateStackTask` для кожної відсутньої назви. Він кидає валідаційну помилку для зайнятої назви й робить по запиту на назву — незручно для пакетного пошуку.

### 5. Actions застосування JSON

Обидва Action обгортають роботу в `DB::transaction`, тож створені технології відкочуються разом із резюме (вимога атомарності); вкладена транзакція `CreateResumeAction` стає savepoint-ом.

- `Resume/Actions/CreateResumeFromJsonAction::run(int $userId, string $json): Resume` — `ParseResumeJsonTask` → заміна `stack` на `stacks` (id) через `FindOrCreateStacksByNamesTask` → `CreateResumeAction::run($userId, [...$data, 'kind' => ResumeKind::Master])`.
- `Resume/Actions/CreateVacancyResumeFromJsonAction::run(int $userId, int $vacancyId, string $json): Resume` — те саме з `kind = application` + `CreateVacancyResumeTask`.

Заміну назв на id робить приватний метод, спільний через трейт `Resume/Actions/Concerns/ResolvesStackNames`.

Виклик Action з Action — це SubAction у Porto; так ми не дублюємо логіку заміни секцій.

Альтернатива: окремий шлях у `CreateResumeAction`, що приймає назви. Змішав би два формати вводу в одному Action, яким користуються форми.

### 6. Промт для JSON: окремий Task і шаблон

`Resume/Tasks/BuildVacancyResumeJsonPromptTask::run(Vacancy, Resume): string` рендерить `appSection@resume::prompts.vacancy-resume-json` з текстом вакансії й `BuildResumeJsonTask::encode()`. Шаблон описує формат (поля, допустимі значення, формат дат, HTML у `summary`/`description`, `stack` назвами), правила чесної адаптації з наявного промту і вимагає відповіді лише повним JSON-обʼєктом без Markdown-огорожі. Текст вакансії зараз збирає приватний `BuildVacancyResumePromptTask::vacancyText()`; переносимо його в `Resume/Support/VacancyPromptText::from(Vacancy): string` і використовуємо в обох Tasks. Залежність Task від Task через конструктор повторює наявний прецедент `BuildVacancyResumePromptTask` → `BuildResumeTextTask`.

Альтернатива: дописати JSON-блок у наявний промт. Користувач обрав окремий промт: аналіз і готовий JSON — різні відповіді, і змішаний вивід важче вставити.

### 7. Filament UI

Усі класи в `Resume/UI/Filament/Resources/Resumes/` за наявною схемою:
- `Schemas/ResumeJsonTextarea::make(): Textarea` — `Textarea::make('json')`, `required`, `rows(18)`, моноширинний шрифт, `rule` із замиканням, що викликає `ParseResumeJsonTask` і переносить кожне повідомлення `ValidationException` у `$fail`. Так помилки показуються саме на полі модального вікна (statePath `mountedActions.*.data.json`), а не губляться.
- `Actions/CopyResumeJsonAction` — `iconButton`, `Heroicon::OutlinedCodeBracket`, `alpineClickHandler` через `CopyResumeTextAction::clipboardHandler(BuildResumeJsonTask::encode(...))`. Додається в `ResumesTable::recordActions()` і `Vacancy/.../VacancyResumesTable`.
- `Actions/CreateResumeFromJsonModalAction` — `Action::make('createFromJson')`, у шапці `ListResumes` поруч із «Створити резюме»; після успіху редірект на `ResumeResource::getUrl('edit')`.
- У `Vacancy/.../Pages/ManageVacancyResumes` — дія `createVacancyResumeFromJson` у шапці поруч із «Створити резюме»; у `Vacancy/.../Actions/CopyResumeJsonPromptAction` — копіювання промту для JSON, у `VacancyResumesTable::recordActions()` після `CopyResumePromptAction`.

Доступ: модальне створення доступне будь-якому користувачу панелі (як `CreateResumeModalAction`); резюме завжди отримує власником поточного користувача.

## Risks / Trade-offs

- [Правила JSON і форм можуть розійтися] → `ResumeJsonRules` в одному класі з тестом на кожне правило зі спеки; в tasks.md пункт звірити правила з репітерами. Повне обʼєднання з формами — окрема зміна.
- [ШІ повертає JSON у Markdown-огорожі ```json ... ```] → `ParseResumeJsonTask` обрізає пробіли й одну зовнішню огорожу ```` ``` ````/```` ```json ```` перед декодуванням; промт окремо просить її не додавати.
- [HTML у `summary`/`description` від ШІ може містити небажані теги] → зберігаємо як є, як і з `RichEditor`; при показі й у PDF HTML проходить через tiptap-рендерер, який відкидає невідомі вузли та атрибути.
- [ШІ повертає неповний JSON, наприклад лише змінений досвід] → промт вимагає повного обʼєкта; без `first_name`/`last_name` JSON відхиляється, а відсутні секції просто будуть порожніми в новому резюме, яке користувач бачить одразу після створення.
- [Великий JSON у `Textarea`] → без ліміту розміру, крім загальних лімітів запиту; резюме — це десятки кілобайт.
- [Створення технологій з опечатками ШІ засмічує довідник] → прийнятно: довідник уже має сторінку «Технології» для перейменування й видалення.
