# Design

## Context

Кожен розділ резюме це окрема сторінка `EditRecord` з трейтом `EditsResumeSection`. Трейт ставить вкладки зверху й зберігає через `UpdateResumeAction`. Action витягує ключі списків (`links`, `experiences`, `educations`, `languages`) і в одній транзакції викликає відповідні `Replace…Task`, які видаляють і перестворюють рядки з `sort_order` за позицією. Технології привʼязуються поліморфно через `stackables` (трейт `HasStacks`, `SyncStacksTask`, поле `StackSelect` у контейнері `Stack`). Каскад FK ці привʼязки не видаляє, тож перед видаленням власників викликається `detachStacksFrom()` (див. `ReplaceResumeExperiencesTask`, `DeleteResumeTask`). PDF будує `BuildResumeDocumentTask` у `Values/Pdf/*`, а шаблон `pdf/classic.blade.php` підключає секції. Мотивацію див. у proposal.md, розділ «Why».

## Goals / Non-Goals

**Goals:**
- Додати групи навичок тим самим патерном, що й інші розділи: одна сторінка, одне збереження, повна заміна списку.
- Повторно використати `HasStacks`, `SyncStacksTask` і `StackSelect` без змін контейнера `Stack`.

**Non-Goals:**
- Зберігати ідентичність рядків між збереженнями (diff або upsert).
- Спільний код із `ProfileSkillGroup` контейнера `Profile`.

## Decisions

### 1. Таблиця `resume_skills` і модель `ResumeSkill`
Нова міграція `Data/Migrations/2026_11_25_100000_create_resume_skills_table.php`: `id`, `resume_id` (`foreignId()->constrained()->cascadeOnDelete()`), `category` string nullable, `sort_order` unsigned int default 0, `is_visible` bool default true, timestamps, індекс `(resume_id, sort_order)`. Для `category` взято `string` (255), як в інших текстових полях резюме, а не `text` зі схеми користувача: так обмеження довжини збігається з валідацією форми. Технології зберігаються не в колонці, а в `stackables`.

Модель `Models/ResumeSkill` (`final`, `implements Stackable`, `use HasStacks`, casts `sort_order`/`is_visible`, `belongsTo` на `Resume`), фабрика `ResumeSkillFactory`, репозиторій `ResumeSkillRepository` за зразком `ResumeLanguage`. `Resume` отримує `skills(): HasMany` з `orderBy('sort_order')`.

Альтернатива: міграція з датою між наявними (`2026_11_24_145000`). Її відкинуто, бо це нова таблиця, і звичайного `migrate` достатньо без `migrate:fresh`.

Альтернатива: JSON-колонка `skills` у `resumes`. Її відкинуто, бо технології мають посилатися на довідник через `stackables`.

### 2. Заміна через задачу, синхронізація технологій в Action
- Нова `Tasks/ReplaceResumeSkillsTask::run(Resume $resume, list<array<string,mixed>> $skills): list<ResumeSkill>` спочатку викликає `ResumeSkill::detachStacksFrom($resume->skills()->getQuery())`, потім видаляє групи й створює нові з `sort_order` за позицією. Порожня або пробільна `category` стає `null`, `is_visible` за замовчуванням `true`.
- `UpdateResumeAction` і `CreateResumeAction` обробляють ключ `skills` так само, як інші списки (`array_key_exists` + `Arr::pull`), і в тій самій транзакції для кожної створеної групи викликають `SyncStacksTask` з її `stacks`. Задачі не викликають одна одну (правило Porto), а транзакція Action дає атомарність.
- `DeleteResumeTask` перед видаленням резюме додатково викликає `ResumeSkill::detachStacksFrom(ResumeSkill::query()->where('resume_id', $id))`.

Альтернатива: синхронізація технологій усередині `ReplaceResumeSkillsTask`. Її відкинуто, бо тоді задача викликала б іншу задачу, як уже вирішено для проєктів досвіду.

### 3. Сторінка `EditResumeSkills` і схема `ResumeSkillsRepeater`
- `UI/Filament/Resources/Resumes/Pages/EditResumeSkills` (`EditRecord`, `use EditsResumeSection`, `$navigationLabel = 'Навички'`, іконка `Heroicon::OutlinedWrenchScrewdriver`) за зразком `EditResumeLanguages`. `mutateFormDataBeforeFill` повертає лише `['skills' => ResumeSkillsRepeater::stateFrom($resume->load('skills.stacks')->skills)]`, тож форма не зачіпає інші розділи.
- `Schemas/ResumeSkillsRepeater`: `Repeater::make('skills')->label('Навички')->hiddenLabel()` з полями `TextInput category` (label «Категорія», max 255), `StackSelect::make('stacks', 'Технології')->required()`, `Toggle is_visible` («Показувати», default true). Налаштування: `defaultItems(0)`, `reorderableWithDragAndDrop()`, `collapsible()`, `itemLabel` за категорією або «Без категорії», `addActionLabel('Додати групу')`. `stateFrom()` віддає `category`, `stacks` (масив id у порядку pivot `sort`) і `is_visible`.
- `ResumeResource`: маршрут `'skills' => EditResumeSkills::route('/{record}/skills')` і місце в `getRecordSubNavigation()` між `EditResumeLinks` і `EditResumeExperiences`.

Альтернатива: вкладка після «Досвід». Її відкинуто, щоб порядок вкладок збігався з порядком секцій у PDF.

Альтернатива: окремий Filament relation manager або modal-ресурс. Його відкинуто, бо інші розділи вже редагуються одним repeater зі збереженням через Action, а користувач попросив саме вкладку.

### 4. PDF
- Новий `Values/Pdf/ResumeDocumentSkill` (`category: string|null`, `stack: list<string>`). `ResumeDocument` отримує `skills: list<ResumeDocumentSkill>` після `summary`.
- `BuildResumeDocumentTask::skills()` пропускає невидимі групи й ті, що лишилися без технологій, а категорію обробляє через `filled()`. Назви технологій беруться наявним `stackNames()`.
- `FindUserResumeTask::RELATIONS` отримує `skills.stacks`.
- Нова секція `pdf/sections/skills.blade.php` підключається в `classic.blade.php` між `summary` і `experience`. Секція це таблиця з двох колонок: у першій категорія з двокрапкою (ширина за найдовшою категорією, без переносу), у другій технології через «, ». Перенесені рядки технологій вирівнюються по другій колонці, а в групи без категорії перша клітинка порожня. Нові ключі `sections.skills`: `en` `'Skills'`, `uk` `'Навички'`. Стилі `.skills`, `.skills__category` і `.skills__stack` додаються в `sections/styles.blade.php`.

## Risks / Trade-offs

- [Сирітські рядки в `stackables`, бо поліморфна привʼязка не каскадиться] → явний `detachStacksFrom` у заміні й у видаленні резюме плюс тести на обидва сценарії.
- [Повна заміна змінює `id` груп при кожному збереженні] → зовнішніх посилань на групи немає, як і для інших розділів.
- [Технологію видалили з довідника, і група лишилася без технологій] → у PDF така група не показується, а у формі валідація вимагатиме вибрати технологію під час наступного збереження.

## Migration Plan

1. Додати міграцію й запустити `docker compose exec app php artisan migrate`.
2. Відкат: `php artisan migrate:rollback --step=1` і повернути коміт.
