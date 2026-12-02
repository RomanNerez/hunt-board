# Tasks

## 1. Залежності

- [x] 1.1 Перенести `"spatie/laravel-pdf": "^2.14"` у `require` файла `app/Containers/AppSection/Resume/composer.json`; перевірити, що JSON валідний (`composer validate --no-check-publish` без помилок)

## 2. Тест технологій без Profile

- [x] 2.1 Додати в `ResumeExperienceProjectFactory` стан `withStacks(int $count = 3)`, який створює `$count` технологій і прив'язує їх із `sort` за порядком; PHPDoc лише з тегами
- [x] 2.2 Перевести `ManageStacksTest::testRenamedStackIsShownInProject` і `testDeletingUsedStackKeepsProjectAndOrderOfRest` з `ProfileProject` на `ResumeExperienceProject::factory()->withStacks(...)`; перевірити: `DB_DATABASE=hunt-board_testing vendor/bin/phpunit --filter ManageStacksTest` зелений

## 3. Видалення контейнера Profile

- [x] 3.1 Видалити каталог `app/Containers/AppSection/Profile` повністю; перевірити: `grep -rn 'AppSection\\Profile' app config bootstrap database` нічого не знаходить
- [x] 3.2 Оновити `composer.lock` командою `docker compose exec app composer update spatie/laravel-translatable spatie/laravel-pdf`; перевірити: у `composer.lock` немає `spatie/laravel-translatable`, а `spatie/laravel-pdf` лишився тієї ж версії
- [x] 3.3 Очистити кеші (`docker compose exec app php artisan optimize:clear`) і перевірити `php artisan route:list --except-vendor`: немає маршрутів `admin/profile*` і маршрутів PDF контейнера Profile, маршрути PDF резюме на місці

## 4. Міграція БД

- [x] 4.1 Створити `app/Ship/Migrations/2026_12_02_100000_drop_profile_tables.php`: `up()` видаляє з `stackables` рядки з типами `profile_skill_group`, `profile_project` і через `Schema::dropIfExists` видаляє `profile_projects`, `profile_work_experiences`, `profile_skill_groups`, `profile_languages`, `profile_educations`, `profile_links`, `user_profiles`; `down()` порожній; без коментарів, PHPDoc лише з тегами
- [x] 4.2 Виконати `docker compose exec app php artisan migrate` на dev-БД; перевірити через `database-query`, що таблиць профілю немає, а в `stackables` немає рядків з `stackable_type` `profile_%`

## 5. Специфікації

- [x] 5.1 Оновити `## Purpose` у `openspec/specs/technologies/spec.md`: прибрати згадку про групи навичок профілю й «досвід роботи», описати прив'язку до навичок і проєктів резюме; перевірити `openspec validate --specs --strict`

## 6. Інтеграційна перевірка

- [x] 6.1 Прогнати всі тести `DB_DATABASE=hunt-board_testing vendor/bin/phpunit`; усі зелені, зокрема `ResumePdfRoutesTest` і `GenerateResumePdfActionTest` контейнера `Resume`
- [x] 6.2 Прогнати `vendor/bin/phpstan analyse` без нових помилок
- [ ] 6.3 Відкрити `/admin` і переконатися, що пункту «Профіль» у навігації немає, `/admin/profile/general` повертає 404, а перегляд і завантаження PDF резюме працюють

## Workflow follow-up

- Після архівації (`openspec archive remove-profile-section`) видалити каталоги `openspec/specs/profile-education`, `profile-languages`, `profile-links`, `profile-projects`, `profile-resume`, `profile-skills`, `profile-translations`, `profile-work-experience`, `user-profile`, які залишаться без вимог, і перевірити `openspec validate --specs --strict`.
