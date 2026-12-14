# Design

## Context

Мотивацію описано в proposal.md, розділ Why. Що є в коді зараз:

- Контейнер `Resume` має master-резюме й копії під вакансії (`ResumeKind`), мови `ResumeLocale` (`en`, `uk`, за замовчуванням `en`), JSON-подання (`BuildResumeJsonTask`) і створення з JSON (`CreateResumeFromJsonAction`, `CreateVacancyResumeFromJsonAction`).
- Промт адаптації JSON під вакансію будує `BuildVacancyResumeJsonPromptTask` із Blade-шаблону `appSection@resume::prompts.vacancy-resume-json`. Шаблон містить опис полів JSON, правила синтаксису, формат відповіді та блоки «ВАКАНСІЯ» й «МОЄ РЕЗЮМЕ (JSON)». Дані вакансії дає `Support\VacancyPromptText`.
- Копіювання в буфер обміну робить `CopyResumeTextAction::clipboardHandler()`: JS-рядок для `alpineClickHandler`, який виконується прямо в обробнику кліку.
- Шапка `ListResumes` має дії «Створити з JSON» і «Створити резюме». Шапка `ManageVacancyResumes` (контейнер `Vacancy`) має ті самі дві дії, приховані через `vacancyHasOwnSentResume()`.
- Окремих сторінок Filament (`UI/Filament/Pages`) у контейнерах поки немає, але `AdminPanelProvider::discoverContainerComponents()` уже реєструє такі сторінки.

## Goals / Non-Goals

**Goals:**
- зберігати довідник так, щоб текст, вставлений із зовнішнього редактора, лишався байт у байт таким самим;
- копіювати промт синхронно в обробнику кліку, щоб буфер обміну працював у Safari й Firefox;
- не дублювати опис JSON-формату між трьома промтами.

**Non-Goals:**
- перегляд довідника у відрендереному вигляді поза редактором;
- виклик ШІ або перевірка відповіді ШІ: це вже робить «Створити з JSON».

## Decisions

### 1. Окрема таблиця `career_references` у контейнері `Resume`
Модель `CareerReference` (`user_id` унікальний, `foreignId()->constrained()->cascadeOnDelete()`, `content` `longText`, timestamps) у `Resume/Models`, міграція в `Resume/Data/Migrations`, фабрика й `CareerReferenceRepository` за зразком сусідніх.
- Чому `Resume`: довідник існує лише як джерело для резюме, а промти будуються з `ResumeLocale` і JSON-формату цього контейнера.
- Альтернативи: колонка в `users` (змішує доменні дані з обліковим записом контейнера `User`); окремий контейнер `CareerReference` (зайва обв'язка для однієї таблиці); файл у storage (без валідації, транзакцій і тестів через фабрики).

### 2. Markdown як простий текст, редактор `MarkdownEditor`
Зберігається сирий Markdown без перетворення в HTML. На сторінці використовується `Filament\Forms\Components\MarkdownEditor` з `maxLength(200000)`.
- Чому: користувач уже має текст у Markdown, а ШІ найкраще розуміє саме Markdown. Без перетворення не втрачається структура.
- Альтернативи: `RichEditor` (зберігає HTML, псує вставлений Markdown, і для промту довелося б конвертувати назад); `Textarea` (працює, але без панелі інструментів і попереднього перегляду). `CodeEditor` не обрано, бо він не потрібен для прози.

### 3. Сторінка `EditCareerReference` як окрема сторінка Filament
`Resume/UI/Filament/Pages/EditCareerReference.php`, slug `career-reference`, мітка «Довідник досвіду», `$navigationIcon = Heroicon::OutlinedBookOpen`, `$navigationSort = 16` (після «Резюме» з 15). Форма зі схемою на `InteractsWithSchemas`. `mount()` заповнює її через `FindUserCareerReferenceTask`, а дія «Зберегти» викликає `UpdateCareerReferenceAction::run(int $userId, string $content)` і показує сповіщення «Збережено».
- Чому окрема сторінка, а не ресурс: на користувача є рівно один запис, і список чи створення не потрібні.
- Чому окремий пункт навігації: довідник великий і редагується окремо від конкретних резюме. Альтернативу «модалка в розділі Резюме» відкинуто, бо редагувати великий документ у модалці незручно.
- Ізоляція: сторінка завжди працює з `Auth::id()` і не приймає ідентифікатора із запиту, тому Policy не потрібна. Доступ гостя закриває стандартний `Authenticate` панелі.

### 4. Actions і Tasks
- `UpdateCareerReferenceAction::run(int $userId, string $content): CareerReference` в транзакції викликає `SaveCareerReferenceTask` (`updateOrCreate` за `user_id`). Порожній рядок зберігається як `''`.
- `FindUserCareerReferenceTask::run(int $userId): ?CareerReference` читає довідник.
- `BuildCareerReferencePromptTask::run(int $userId, ResumeLocale $locale, ?Vacancy $vacancy = null): string` збирає промт master-резюме, а з вакансією — промт резюме під вакансію.
- Валідація довжини: у формі (`maxLength`) і в Action (`Validator` або перевірка в Task із викиданням `ValidationException`), щоб CLI чи майбутній UI не обійшли межу.

### 5. Шаблони промтів і спільні фрагменти
Нові шаблони: `prompts/career-reference-master.blade.php` і `prompts/career-reference-vacancy.blade.php`. Опис полів (розділ «ФОРМАТ JSON»), розділ «СИНТАКСИС JSON» і розділ «ВІДПОВІДЬ» переносяться з `prompts/vacancy-resume-json.blade.php` у `prompts/partials/json-format.blade.php`, `prompts/partials/json-syntax.blade.php` і `prompts/partials/json-answer.blade.php` та підключаються через `@include` у всіх трьох шаблонах. Список значень енумів (метод `values()` у `BuildVacancyResumeJsonPromptTask`) виноситься в `Support\PromptEnumValues`.
- У промтах із довідника пункт про `locale` фіксує обране значення (`"locale": "en"`), а пункт про `icon` посилання каже ставити `null`, бо резюме-джерела немає.
- Тест порівнює вивід `BuildVacancyResumeJsonPromptTask` до й після рефакторингу. Еталонний рядок фіксується тестом до перенесення фрагментів.
- Альтернатива: скопіювати текст у нові шаблони. Відкинуто, бо формат JSON розійдеться між промтами після першої правки.

### 6. Копіювання з модалки без кругового запиту
Дія `CopyCareerReferencePromptAction::make(?Vacancy $vacancy = null)` у `Resume/UI/Filament/Resources/Resumes/Actions` має `modalSubmitAction(false)` і `modalContent(view('appSection@resume::career-reference-prompt-modal', ...))`. Під час рендеру модалки сервер будує промти для всіх `ResumeLocale::cases()` і передає їх у Blade як `Js::from([...])`. Модалка містить перемикач мови на Alpine (`x-model`, за замовчуванням `ResumeLocale::default()`) і кнопку «Скопіювати промт», чий `x-on:click` копіює `prompts[locale]` через ту саму JS-логіку, що й `clipboardHandler()` (виноситься в метод, який приймає JS-вираз замість готового рядка).
- Чому: `navigator.clipboard.writeText` після Livewire-запиту в Safari відхиляється, бо втрачено жест користувача. Наявні дії копіювання вже покладаються на синхронний клік.
- Альтернативи: Filament-форма з `Select` і `->action()`, що копіює через `$livewire->js()` (ламається в Safari); випадне меню з пунктом на кожну мову (користувач обрав модалку з вибором мови).
- Ціна: промт будується двічі (для двох мов) при кожному відкритті модалки. Довідник до 200 000 символів, тож це прийнятно.
- Неактивний стан: `->disabled(fn () => порожній довідник)` і `->tooltip('Спершу заповніть довідник досвіду')`. Порожнім вважається `trim($content) === ''`.

### 7. Розміщення дій у шапках
- `ListResumes::getHeaderActions()`: `CopyCareerReferencePromptAction::make()` першою, сірого кольору, з іконкою `Heroicon::OutlinedSparkles`.
- `ManageVacancyResumes::getHeaderActions()`: `CopyCareerReferencePromptAction::make($this->getRecord())->hidden(fn () => $this->vacancyHasOwnSentResume())` першою. Контейнер `Vacancy` уже залежить від дій і Tasks `Resume`, тож нова залежність того самого напрямку.

## Risks / Trade-offs

- [Великий довідник робить модалку важкою, бо в HTML вбудовано два промти] → межа 200 000 символів; за потреби пізніше можна вбудовувати довідник один раз, а промт складати в JS.
- [ШІ може вигадати досвід, якого немає в довіднику] → явні правила в промті; результат проходить валідацію «Створити з JSON» і ручну перевірку на сторінках резюме.
- [Рефакторинг шаблону JSON-промту може непомітно змінити його текст] → еталонний тест до й після винесення фрагментів.
- [Відповідь ШІ без імені чи прізвища, якщо їх немає в довіднику] → промт вимагає брати `first_name`/`last_name` з довідника. Помилку валідації «Створити з JSON» видно одразу.

## Migration Plan

Нова таблиця з `down()`, що її видаляє. Перенесення даних немає. Розгортання: `php artisan migrate`. Відкат: `migrate:rollback` видаляє таблицю разом із текстом довідника.
