# Design

## Context

Мотивацію описано в proposal.md (розділ Why). Стан коду, що визначає підхід:

- Контейнер `app/Containers/AppSection/Profile` самодостатній: жоден клас інших контейнерів його не імпортує. Єдине зовнішнє посилання — тест `Stack/Tests/Functional/Filament/Resources/Stacks/Pages/ManageStacksTest.php`, який будує `ProfileProject::factory()->withStacks(...)`.
- Контейнер `Resume` має власні моделі, PDF-рендер (`RenderResumePdfTask`, `GenerateResumePdfAction`, маршрути PDF), переклади `Languages/*/pdf.php` і нічого не бере з Profile.
- `spatie/laravel-pdf` оголошено лише в `Profile/composer.json`, хоча нею користується й `Resume`. Кореневий `composer.json` цих пакетів не містить: вони потрапляють у збірку через `wikimedia/composer-merge-plugin`.
- `spatie/laravel-translatable` використовують лише моделі Profile. `ProfileServiceProvider` налаштовує `Translatable::fallback` і реєструє morph map `profile_skill_group`, `profile_project`.
- Технології прив'язуються поліморфно через таблицю `stackables` (контейнер `Stack`). Рядки профілю мають `stackable_type` `profile_skill_group` і `profile_project`.
- Міграції профілю лежать у `Profile/Data/Migrations`. Таблиці мають FK на `users` з `cascadeOnDelete`; `profile_projects` посилається на `profile_work_experiences`.

## Goals / Non-Goals

**Goals:**
- Видалити код, UI, маршрути, тести й таблиці профілю так, щоб на вже розгорнутій БД не лишилося осиротілих таблиць і рядків `stackables`.
- Зберегти робочим PDF резюме після видалення `Profile/composer.json`.

**Non-Goals:**
- Перенесення даних профілю в резюме.
- Рефакторинг контейнерів `Resume` і `Stack`.

## Decisions

### 1. Видалити контейнер цілком, а не вимикати його

Каталог `app/Containers/AppSection/Profile` видаляється повністю. Автовиявлення Apiato і `AdminPanelProvider::discoverContainerComponents()` перестануть бачити його провайдер, маршрути, міграції й Filament-компоненти без змін у Ship.

Альтернатива: прибрати лише Filament-сторінки й лишити моделі. Відхилено: дані ніде більше не читаються, а мертві моделі, тести й залежність доведеться підтримувати.

### 2. Окрема міграція в `app/Ship/Migrations` для видалення таблиць

Після видалення каталогу міграції профілю зникнуть, але на розгорнутих БД таблиці залишаться. Нова міграція `app/Ship/Migrations/2026_12_02_100000_drop_profile_tables.php`:
- видаляє з `stackables` рядки з `stackable_type` у `['profile_skill_group', 'profile_project']`;
- виконує `Schema::dropIfExists` у порядку залежностей: `profile_projects`, `profile_work_experiences`, `profile_skill_groups`, `profile_languages`, `profile_educations`, `profile_links`, `user_profiles`.

`dropIfExists` робить міграцію безпечною і для свіжої БД (наприклад, тестової), де ці таблиці вже ніхто не створює. `down()` нічого не відновлює: схема й дані профілю більше не потрібні, а відтворення 7 таблиць в одній міграції лише дублювало б видалений код.

Чому Ship: міграція не належить жодному живому контейнеру. `Resume` і `Stack` не володіють таблицями профілю, а Ship вже містить міграції загального рівня.

Альтернативи:
- Залишити таблиці в БД. Відхилено: осиротілі таблиці й рядки `stackables`, для яких немає morph map, ламали б будь-який код, що вантажить `stackable` поліморфно.
- Залишити старі міграції профілю, перенісши їх у Ship. Відхилено: таблиці створювалися б на свіжих БД лише для того, щоб одразу їх видалити.

Записи про старі міграції в таблиці `migrations` лишаються. Laravel їх ігнорує, бо файлів немає. `migrate:rollback` не зачепить їх, доки не дійде до відповідного батчу.

### 3. `spatie/laravel-pdf` переходить у `Resume/composer.json`

Пакет переноситься в `require` контейнера `Resume` з тим самим обмеженням `^2.14`, бо `Resume` ним користується. Після цього `composer update spatie/laravel-translatable spatie/laravel-pdf` оновлює `composer.lock`: translatable зникає, pdf лишається тієї ж версії.

Альтернатива: додати пакет у кореневий `composer.json`. Відхилено: AGENTS.md вимагає оголошувати залежності контейнера в його власному `composer.json`.

### 4. `spatie/laravel-translatable` видаляється

Інших користувачів пакета немає, тому залежність прибирається разом із контейнером. `Translatable::fallback` зникає разом із `ProfileServiceProvider`. Якщо пакет колись знову знадобиться, його додадуть окремою зміною.

### 5. Тест `ManageStacksTest` переходить на `ResumeExperienceProject`

Сценарії «перейменована технологія показується в проєкті» і «видалення технології зберігає проєкт і порядок решти» лишаються, але власником стеку стає `ResumeExperienceProject`. У `ResumeExperienceProjectFactory` додається стан `withStacks(int $count = 3)`, як у видаленій `ProfileProjectFactory`: створює `$count` технологій і прив'язує їх з `sort` за порядком.

Альтернатива: прив'язувати технології вручну в тесті. Відхилено: стан фабрики коротший і вже усталений у проєкті.

## Risks / Trade-offs

- [Безповоротна втрата даних профілю в робочій БД] → Proposal прямо позначає зміну як BREAKING. Перед `migrate` на робочому середовищі варто зробити дамп БД або хоча б таблиць `profile_*` і `user_profiles`.
- [Після видалення `Profile/composer.json` збірка втратить `spatie/laravel-pdf`, якщо забути перенести її] → Перенесення стоїть окремою задачею перед оновленням `composer.lock`. Тести PDF у `Resume` (`ResumePdfRoutesTest`, `GenerateResumePdfActionTest`) перевіряють, що пакет на місці.
- [Залишкові посилання на класи `Profile` у коді чи кешах] → Пошук `AppSection\\Profile` по `app/`, `config/`, `bootstrap/`, повний прогін PHPUnit, PHPStan і `php artisan optimize:clear` після видалення.
- [`down()` міграції нічого не відновлює] → Свідомий компроміс, див. рішення 2.

## Migration Plan

1. Розгорнути код і виконати `composer install` (з оновленим `composer.lock`).
2. Зробити дамп таблиць профілю, якщо дані потрібні для історії.
3. Виконати `php artisan migrate`, щоб видалити таблиці й рядки `stackables`.
4. Виконати `php artisan optimize:clear` і `php artisan filament:optimize-clear`, якщо кеші компонентів увімкнено.

Відкат: повернути попередній реліз коду й відновити таблиці з дампу. Сама міграція їх не відтворює.
