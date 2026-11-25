## Context

- Контейнер `Resume` уже має тип резюме `ResumeKind` (`master` / `application`), але `application` ніде не використовується. Усі резюме мають власника (`user_id`), а `ResumeResource::getEloquentQuery()` фільтрує їх за `Auth::id()`.
- Редагування резюме розбите на сторінки-вкладки (`EditResume`, `EditResumeLinks`, `EditResumeSkills`, `EditResumeExperiences`, `EditResumeEducations`, `EditResumeLanguages`, `PreviewResume`) зі спільним трейтом `EditsResumeSection`, який зберігає через `UpdateResumeAction`.
- Дочірні записи (`ResumeLink`, `ResumeSkill`, `ResumeExperience` → `ResumeExperienceProject`, `ResumeEducation`, `ResumeLanguage`) мають `sort_order` та `is_visible`. Навички й проєкти мають технології через `Stackable::stacks()` (morph-to-many з pivot `sort`).
- `BuildResumeDocumentTask` уже збирає видимі дані у value-обʼєкт `ResumeDocument` для PDF, з перекладами з `appSection@resume::pdf.*`.
- Вакансії не мають власника (`VacancyPolicy` дозволяє все). Сторінка вакансії має субнавігацію `ViewVacancy` і `ManageVacancyNotes` (`ManageRelatedRecords`). Вакансію видаляє лише `DeleteVacancyAction` зі сторінки «Огляд».
- Опис вакансії зберігається як очищений HTML.

## Goals / Non-Goals

**Goals:**
- Перевикористати наявні сторінки й форми редагування резюме для копії без дублювання.
- Мати одне джерело правди для складу резюме (PDF і текст беруть дані з `ResumeDocument`).
- Блокування надісланої копії працює на рівні Policy та Actions, а не лише в UI.

**Non-Goals:**
- Окремий Filament-ресурс для копій.
- Узагальнений конвертер HTML→Markdown для всього проєкту.

## Decisions

### 1. Звʼязок `vacancy_resume` живе в контейнері `Resume`

Таблиця `vacancy_resume` (`id`, `vacancy_id` FK cascade, `resume_id` FK cascade **unique**, `sent_at` date nullable, timestamps). Модель `App\Containers\AppSection\Resume\Models\VacancyResume` (не pivot-клас, а звичайна модель на `ParentModel`, бо має власні дані й дії). Міграцію кладемо в `Resume/Data/Migrations` з часовою міткою після `create_vacancies_table`. Звʼязки:
- `Resume::vacancyResume(): HasOne<VacancyResume>`;
- `VacancyResume::vacancy(): BelongsTo`, `VacancyResume::resume(): BelongsTo`;
- `Vacancy::resumes(): BelongsToMany<Resume>` через `vacancy_resume` з `withPivot('sent_at')` для сторінки вакансії.

Назву таблиці лишаємо `vacancy_resume`, як попросив користувач, тому в `belongsToMany` вказуємо її явно (за конвенцією Laravel було б `resume_vacancy`).

`unique(resume_id)` гарантує, що копія належить одній вакансії. Каскад `resume_id` прибирає звʼязок під час видалення копії.

Альтернативи: модель у контейнері `Vacancy`. Тоді `Resume` (Policy, Actions блокування) залежав би від `Vacancy`, а `Vacancy` (UI) і так залежить від `Resume`, і виходила б циклічна залежність на рівні моделей. Колонка `vacancy_id` у `resumes` простіша, але користувач прямо попросив окрему таблицю, і в ній природно живе `sent_at`, який стосується надсилання, а не резюме.

### 2. Копіювання через `ReplicateResumeTask`

`CreateVacancyResumeAction::run(int $userId, int $vacancyId, int $sourceResumeId): Resume` у транзакції:
1. `FindUserResumeTask` (наявний) завантажує master-резюме користувача з усіма звʼязками. Якщо резюме не master, кидаємо нове виключення `ResumeCopyUnavailable` (404).
2. `ReplicateResumeTask::run(Resume $source): Resume` робить `replicate()` резюме з `kind = application`, а потім кожного дочірнього запису зі збереженням `sort_order`/`is_visible`. Для навичок і проєктів синхронізує технології з тими самими `sort` через `stacks()->sync()`.
3. `CreateVacancyResumeTask` створює рядок `vacancy_resume`.

Альтернатива: зібрати масив даних із master і передати в `CreateResumeAction`. Це перевикористовує Replace*-таски, але вимагає зворотного мапінгу моделей у формат станів форм (`stateFrom` у репітерах живе в UI-шарі). `replicate()` коротший, не залежить від формату форм і копіює нові колонки автоматично.

`FindUserResumeTask` кидає `ResumePdfUnavailable::becauseResumeIsMissing()`, і назва виключення привʼязана до PDF. Щоб не перейменовувати наявний код у цій зміні, копіювання перехоплює відсутність резюме власною перевіркою: шукає через `ResumeRepository` з умовами `id`, `user_id`, `kind = master` і кидає `ResumeCopyUnavailable`.

### 3. Блокування: Policy + Actions + режим лише для читання

- `Resume::isSent(): bool` повертає `true`, коли `vacancyResume?->sent_at !== null`.
- `ResumePolicy::update` і `delete` повертають `false` для надісланого резюме. `view` лишається для власника.
- `UpdateResumeAction` і `DeleteResumeAction` на початку перевіряють блокування й кидають `ResumeLocked` (HTTP 409/403). Це захищає від обходу UI і від Livewire-запитів.
- Сторінки вкладок: `EditRecord::authorizeAccess()` за замовчуванням вимагає `update`, тож надіслана копія дала б 403. У трейті `EditsResumeSection` перевизначаємо `authorizeAccess()` на перевірку `view`, а для заблокованого резюме вимикаємо форму (`$schema->disabled()`) і повертаємо порожні `getFormActions()`. `DeleteAction` у `EditResume` ховаємо через `->hidden(fn () => $record->isSent())`, а Policy його й так заборонить.

Альтернатива: окрема read-only сторінка перегляду. Дублює всі вкладки, тож відхилено.

### 4. Позначка надсилання

`MarkVacancyResumeSentAction::run(int $resumeId, CarbonImmutable $sentAt)` і `UnmarkVacancyResumeSentAction::run(int $resumeId)` оновлюють `vacancy_resume.sent_at` через `UpdateVacancyResumeTask`. Дії Filament: `Action::make('markSent')` з `DatePicker::make('sent_at')->required()->default(today())`, `Action::make('unmarkSent')->requiresConfirmation()`. Видимість залежить від `isSent()`.

### 5. Сторінка вакансії `ManageVacancyResumes`

`Vacancy/UI/Filament/Resources/Vacancies/Pages/ManageVacancyResumes.php` extends `ManageRelatedRecords`, `$relationship = 'resumes'`, маршрут `'resumes' => ManageVacancyResumes::route('/{record}/resumes')`, третій пункт у `getRecordSubNavigation`. Заголовок і хлібні крихти як у `ManageVacancyNotes`.

Таблиця `Vacancy/.../Tables/VacancyResumesTable.php`:
- колонки картки беремо з `ResumesTable` через виділений публічний метод `ResumesTable::cardColumns(): array` і доповнюємо `TextColumn::make('vacancyResume.sent_at')` з бейджем «Надіслано dd.mm.yyyy». Клас `hb-resume-cards` і `contentGrid` ті самі;
- `modifyQueryUsing` фільтрує `resumes.user_id = Auth::id()` і робить eager load `vacancyResume` та звʼязків, потрібних для тексту;
- дії: `PreviewResumeAction`, `CopyResumeTextAction`, `CopyResumePromptAction`, `markSent`/`unmarkSent`, `EditAction` (url на `ResumeResource::getUrl('edit')`, прихована для надісланих), `DeleteAction` через `DeleteResumeAction` (прихована для надісланих);
- `recordUrl` веде на редагування копії.

Дія створення (шапка й порожній стан): `Action::make('createVacancyResume')` з `Select::make('source_resume_id')->required()->options(...)` (master-резюме поточного користувача, мітка «Імʼя Прізвище · заголовок»), `->action()` викликає `CreateVacancyResumeAction`, після чого показує сповіщення. Лишаємось на сторінці.

Альтернатива: `AttachAction` для `BelongsToMany`. Він привʼязує наявний запис, а нам потрібно створити копію, тому використовуємо звичайну `Action`.

### 6. Список `/admin/resumes` лише master

Фільтр `kind = master` додаємо в `ListResumes`/`ResumesTable` через `modifyQueryUsing`, **не** в `ResumeResource::getEloquentQuery()`. Інакше сторінки редагування копії (той самий ресурс) не знайдуть запис і віддадуть 404.

### 7. Навігація з копії до вакансії

У трейті `EditsResumeSection` і в `PreviewResume`: якщо `$record->vacancyResume` є, `getBreadcrumbs()` будується як «Вакансії → <назва вакансії> → Резюме → <імʼя резюме> → <вкладка>», а в `getHeaderActions()` додається `Action::make('backToVacancy')->label('До вакансії')->url(VacancyResource::getUrl('resumes', ...))`. Спільну логіку виносимо в трейт `Resume/UI/Filament/Resources/Resumes/Pages/Concerns/LinksBackToVacancy.php`, щоб `PreviewResume` (це `ViewRecord`, без `EditsResumeSection`) теж її мав.

### 8. Текстове подання: `BuildResumeTextTask` поверх `ResumeDocument`

`Resume/Tasks/BuildResumeTextTask::run(Resume $resume): string` викликає `BuildResumeDocumentTask` і рендерить `ResumeDocument` у Markdown. Так видимість, порядок, періоди, рівні мов і переклади збігаються з PDF. Заголовки секцій беруться з `appSection@resume::pdf.sections.*`.

`ResumeDocumentLink` містить `url`, тож посилання доступні. `ResumeDocument` має HTML-поля (`summaryHtml`, `descriptionHtml`). Для них додаємо `Resume/Support/HtmlToPlainText.php` з DOM-обходом (`DOMDocument`): `<p>`/`<br>` → рядки, `<ul><li>` → `- `, `<ol><li>` → `1. `, `<a>` → `текст (url)`, решта тегів відкидається, сутності декодуються, зайві порожні рядки стискаються. Той самий хелпер перетворює опис вакансії.

Альтернатива: `strip_tags`. Він втрачає структуру списків, а для ATS-аналізу вона важлива. Альтернатива: пакет HTML→Markdown (`league/html-to-markdown`). Це нова залежність, яка потребує погодження, а потрібна підмножина тегів мала.

### 9. Промт: Blade-шаблон + `BuildVacancyResumePromptTask`

Текст промту лежить у `Resume/UI/WEB/Views/prompts/vacancy-resume-match.blade.php` дослівно, а плейсхолдери замінено на `{!! $vacancyText !!}` і `{!! $resumeText !!}` (без екранування, бо результат не HTML). `BuildVacancyResumePromptTask::run(Vacancy $vacancy, Resume $resume): string` збирає `$vacancyText` (рядки `Посада: …`, `Компанія: …`, далі опис через `HtmlToPlainText`, якщо є) і `$resumeText` через `BuildResumeTextTask`, а потім рендерить view.

Альтернатива: рядок-константа в PHP. Довгий багаторядковий текст у коді гірше читається й редагується, ніж окремий шаблон.

### 10. Копіювання в буфер: Alpine-обробник із готовим текстом

`CopyResumeTextAction` / `CopyResumePromptAction` (у `Resume/UI/Filament/Resources/Resumes/Actions/` і `Vacancy/.../Actions/` відповідно) налаштовують `Action::make(...)->alpineClickHandler(fn (Resume $record) => "window.navigator.clipboard.writeText(" . Js::from($text) . ").then(() => new FilamentNotification().title('Скопійовано').success().send())")`. Текст обчислюється під час рендеру рядка, тож клік не робить запит на сервер і залишається в межах жесту користувача, якого вимагає Clipboard API.

Альтернатива: серверна дія з `$this->js(...)` після запиту. Safari може відхилити запис у буфер поза синхронним жестом. Ще одна альтернатива: модальне вікно з текстом і кнопкою copy. Це зайвий клік, хоча воно й надійне.

### 11. Видалення вакансії видаляє копії

`DeleteVacancyAction` у транзакції спершу викликає `DeleteVacancyResumesTask` з контейнера `Resume` (видаляє резюме, повʼязані з вакансією, через репозиторій, а дочірні записи прибирає каскад FK), а потім `DeleteVacancyTask`. Блокування надісланих тут не застосовується, бо видалення вакансії свідомо прибирає все.

Альтернатива: FK-каскад від `vacancy_resume` до `resumes` неможливий, бо FK дивиться у протилежний бік. Model-observer на `Vacancy::deleting` ховає бізнес-логіку поза Actions.

## Risks / Trade-offs

- [Текст промту обчислюється для кожної картки під час рендеру] → копій на вакансію кілька, тому вплив малий. Звʼязки завантажуються жадібно в `modifyQueryUsing`, щоб уникнути N+1 (strict mode інакше кине виключення).
- [Clipboard API працює лише в безпечному контексті] → `localhost` і HTTPS підходять. Якщо `writeText` відхилено, показуємо сповіщення про помилку в `.catch()`.
- [`replicate()` не копіює нові звʼязки, додані в майбутньому] → тест на повноту копії перевіряє кожну секцію й впаде, якщо секцію забудуть додати в `ReplicateResumeTask`.
- [Перевизначення `authorizeAccess()` на `view` відкриває вкладки й для перегляду] → `view` уже обмежений власником, а збереження захищене Policy й `ResumeLocked` в Actions.
- [Фільтр `master` лише в таблиці] → глобальний пошук Filament (`recordTitleAttribute`) може знаходити копії. Це прийнятно: вони належать тому самому користувачу й відкриваються на коректній сторінці.

## Migration Plan

Одна нова міграція `create_vacancy_resume_table`. Наявні дані не змінюються, бо резюме типу `application` поки немає. Відкат: `migrate:rollback` видаляє таблицю.
