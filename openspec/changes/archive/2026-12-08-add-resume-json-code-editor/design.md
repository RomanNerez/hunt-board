# Design

## Context

- Поле JSON зараз будує `Resume/UI/Filament/Resources/Resumes/Schemas/ResumeJsonTextarea::make()`: `Textarea::make('json')` з моноширинним шрифтом і правилом-замиканням, яке викликає `ParseResumeJsonTask::run()` і переносить повідомлення `ValidationException` у `$fail`. Поле використовують дві дії: `Resumes/Actions/CreateResumeFromJsonModalAction` (master) і `ManageVacancyResumes::createResumeFromJsonAction()` у контейнері `Vacancy` (копія `application`).
- `ParseResumeJsonTask` знімає Markdown-огорожу (`withoutFence()`), декодує `json_decode(..., JSON_THROW_ON_ERROR)` і при `JsonException` кидає `ValidationException` з єдиним `INVALID_JSON_MESSAGE = 'Некоректний JSON'`. `json_decode` не повідомляє позицію помилки.
- Filament 5.11 має `Filament\Forms\Components\CodeEditor` (CodeMirror 6 з `basicSetup`: номери рядків, підсвітка дужок, згортання) з `->language(Language::Json)` і `->wrap()`. Лінтера й placeholder у нього немає, а JS-бандл компонента зібраний у пакеті, тож розширення CodeMirror без власної збірки не додати. Зовнішня зміна стану (`$set`/`state()`) оновлює документ редактора через `$watch('state')`.
- Дії Filament мають хук `beforeFormValidated()`, який спрацьовує до валідації схеми модального вікна. Поля мають `hintAction()` для дій поруч із підписом.
- `BuildResumeJsonTask::encode()` уже кодує JSON з `JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES`.
- `seld/jsonlint` (його використовує Composer) кидає `ParsingException`, а `getDetails()` повертає `line` (номер рядка неочікуваного токена, рахується з 0) та `loc` (`first_line`/`first_column`/`last_line`/`last_column` останнього прочитаного токена; рядки рахуються з 1, колонки з 0).

## Goals / Non-Goals

**Goals:**
- Одне поле-редактор для обох дій «Створити з JSON», як і раніше через спільний клас схеми.
- Позицію синтаксичної помилки рахує сервер у тому самому Task, що й розбір. Тому однакове повідомлення бачать і модальні вікна, і `CreateResumeFromJsonAction` / `CreateVacancyResumeFromJsonAction`.
- Форматування не змінює даних: `json_decode` відформатованого тексту дає той самий масив, що й оригінал.

**Non-Goals:**
- Перевірка JSON на клієнті під час набору.
- Власний Alpine/CodeMirror-компонент.

## Decisions

### 1. `CodeEditor` замість `Textarea`: `ResumeJsonEditor`

`ResumeJsonTextarea` перейменовується на `Resumes/Schemas/ResumeJsonEditor` з `make(): CodeEditor`. Метод повертає `CodeEditor::make('json')->label('JSON резюме')->language(Language::Json)->wrap()->required()`, те саме правило-замикання, `hintAction()` «Форматувати» (рішення 4) і `extraAttributes(['class' => 'hb-json-editor'])`. Обидві дії переходять на новий клас. Висоту задає CSS: мінімальна висота близько 24rem, щоб порожнє поле не схлопувалось, і максимальна висота 60vh з прокруткою `.cm-scroller`. Стилі лежать в `Resume/UI/WEB/Assets/css/json-editor.css`, який реєструється в `ResumeServiceProvider` поруч із `resume-cards.css`.

Альтернативи: `Textarea` з нумерацією рядків через CSS-фон. Це крихко й не дає підсвітки. Сторонній плагін Filament з Monaco означав би нову JS-залежність, хоча вбудований редактор закриває потребу.

### 2. Позиція синтаксичної помилки: `seld/jsonlint` у `ParseResumeJsonTask`

Розбір і далі йде через `json_decode`. `JsonParser` викликається лише після `JsonException`, щоб знайти позицію, тож поведінка на валідному JSON не змінюється. З `ParsingException::getDetails()`:
- рядок: `line + 1`;
- позиція: якщо `loc.last_line` збігається з цим рядком, то `loc.last_column + 1`, тобто місце одразу після останнього правильного токена; інакше позиція невідома.

Перед перевіркою реалізація має підтвердити ці правила тестами на реальних прикладах: кома в кінці, пропущена кома між рядками, незакритий рядок, обрізаний кінець. Якщо значення `loc` виявляться ненадійними, позицію не показуємо, бо специфікація дозволяє форму «рядок N».

Номери рахуються в тексті, який бачить користувач. `withoutFence()` повертає не лише вміст огорожі, а й кількість рядків оригінального тексту перед цим вмістом (провідні порожні рядки та рядок ```` ```json ````). Цей зсув додається до номера рядка. Повідомлення: `Некоректний JSON: рядок N, позиція M` / `Некоректний JSON: рядок N`. Якщо jsonlint не знайшов помилки (розбіжність парсерів), лишається `Некоректний JSON`. Помилку «корінь не обʼєкт» залишаємо без позиції.

Пояснення jsonlint англійською («Expected one of…») у повідомлення не потрапляє: користувачу досить рядка в редакторі з номерами.

Залежність `seld/jsonlint` додається в `app/Containers/AppSection/Resume/composer.json`, бо її використовує лише цей контейнер. Кореневий `composer.json` підтягне її через merge-plugin.

Альтернативи: власний сканер JSON. Це близько 150 рядків коду з власними тестами, а відповідь на те саме питання вже є в перевіреній бібліотеці. Обчислювати позицію на клієнті не можна, бо `CodeEditor` не віддає лінтер.

### 3. Форматування: `FormatResumeJsonTask`

`Resume/Tasks/FormatResumeJsonTask::run(string $json): string` знімає огорожу так само, як `ParseResumeJsonTask`, декодує й кодує з `JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR`. При синтаксичній помилці він кидає ту саму `ValidationException`, що й `ParseResumeJsonTask`, з рядком і позицією. Логіку зняття огорожі та побудови помилки виносимо у спільний `Resume/Support/ResumeJsonSyntax` (статичні `withoutFence()` зі зсувом рядків і `syntaxError()`), щоб двом Tasks не довелося викликати один одного.

Декодування для форматування йде в обʼєкти (`json_decode($json)` без `true`), щоб порожній обʼєкт `{}` не перетворився на `[]`. Корінь-масив форматується як є, бо правила це відхилять окремо.

Цей Task, як і `ParseResumeJsonTask` у правилі поля, викликається з Filament-класу напряму. Він нічого не пише в БД і не має бізнес-правил, тому Action-обгортка була б порожнім проксі. Альтернатива: `FormatResumeJsonAction`. Відхилено, бо це зайвий шар без транзакцій і подій.

### 4. Кнопка «Форматувати» як `hintAction` поля

`ResumeJsonEditor` додає `hintAction(Action::make('formatJson')->label('Форматувати')->icon(Heroicon::OutlinedSparkles))`. Дія читає стан поля, викликає `FormatResumeJsonTask` і записує результат через `$component->state(...)`. При `ValidationException` стан не змінюється, а показується `Notification::make()->danger()` з текстом помилки. Порожнє поле дія ігнорує.

Альтернатива: кнопка в футері модального вікна поруч зі «Створити». Вона закрила б або перевалідувала модальне вікно і була б далеко від поля. Помилку на полі (`ValidationException` з ключем стану) Filament показав би лише до наступної валідації, тож сповіщення простіше.

### 5. Автоформатування перед перевіркою: `beforeFormValidated`

Обидві дії отримують `->beforeFormValidated(...)`, який форматує поле `json`, якщо JSON синтаксично валідний, і нічого не робить в іншому разі. Тоді синтаксичну помилку покаже звичайна валідація. Щоб не дублювати код, `ResumeJsonEditor` надає статичний `formatBeforeValidation(): Closure`, який обидві дії передають у `beforeFormValidated()`. Як саме в замиканні отримати компонент поля (`Schema $schema` / `$action->getSchema()` + `getComponent('json')`), уточнюємо в `search-docs` під час реалізації.

Альтернатива: `live(onBlur: true)` + `afterStateUpdated` форматували б на втраті фокусу. Але так текст змінюється, поки користувач ще редагує, і на кожен blur іде зайвий запит.

## Risks / Trade-offs

- [Позиція з jsonlint іноді вказує на кінець попереднього токена, а не на сам хибний символ] → Показуємо рядок завжди, а позицію лише за умови з рішення 2. Тести фіксують реальну поведінку на типових помилках ШІ.
- [jsonlint і `json_decode` можуть по-різному оцінити той самий текст, наприклад BOM] → Рішення про валідність ухвалює лише `json_decode`, а jsonlint тільки шукає позицію. Якщо позиції немає, повідомлення лишається «Некоректний JSON».
- [`CodeEditor` вантажить JS лише в браузері, тож Livewire-тести не перевіряють сам редактор] → Тести перевіряють тип компонента й стан поля. Вигляд редактора перевіряється вручну (задача ручної перевірки).
- [Автоформатування змінює текст у полі, який вставив користувач] → Змінюються лише пробіли, огорожа та екранування: дані ті самі, і це перевіряє тест.
- [Нова залежність] → `seld/jsonlint` маленька, без власних залежностей і стабільна (нею користується Composer).

## Migration Plan

Після `composer update seld/jsonlint` у контейнері `app` нічого мігрувати не треба. Відкат: повернути `ResumeJsonTextarea` і прибрати залежність.
