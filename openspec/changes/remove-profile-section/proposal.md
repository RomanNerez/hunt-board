# Proposal

## Why

Розділ «Профіль» дублює розділ «Резюме». Загальні відомості, посилання, освіту, мови, навички, досвід роботи з проєктами та PDF-резюме тепер ведуть окремо для кожного резюме в контейнері `Resume`, і там же їх прив'язують до вакансій. Профіль вже не використовується, але лишається в навігації, тримає 7 таблиць і окрему залежність, а його тести продовжують підтримувати мертвий код.

## What Changes

- **BREAKING** Повністю видалити контейнер `app/Containers/AppSection/Profile`: кластер «Профіль» і всі його сторінки (`EditProfileGeneral`, `EditProfileLinks`, `EditProfileEducation`, `EditProfileLanguages`, `EditProfileSkills`, `ViewResume`), ресурс «Досвід роботи» зі сторінкою проєктів, Actions, Tasks, моделі, репозиторії, фабрики, політики, енуми, значення `Values/Resume`, переклади, тести й міграції.
- **BREAKING** Видалити веб-маршрути PDF профілю (`PreviewResume`, `DownloadResume` контейнера `Profile`) та Blade-шаблони `resume/*` цього контейнера. Маршрути PDF резюме з контейнера `Resume` лишаються.
- **BREAKING** Додати міграцію, що видаляє таблиці `user_profiles`, `profile_links`, `profile_educations`, `profile_languages`, `profile_skill_groups`, `profile_work_experiences`, `profile_projects`, а також рядки `stackables` з типами `profile_skill_group` і `profile_project`. Дані профілю буде втрачено.
- Перенести залежність `spatie/laravel-pdf` з `composer.json` контейнера `Profile` у `composer.json` контейнера `Resume`, бо PDF резюме нею користується, а оголошено її лише в Profile.
- Прибрати залежність `spatie/laravel-translatable`: її використовує лише Profile (разом із `Translatable::fallback` у `ProfileServiceProvider`).
- Перевести тест `ManageStacksTest` контейнера `Stack` з `ProfileProject` на `ResumeExperienceProject`.
- Прибрати з довідника технологій вимогу про незмінність технологій під час перемикання мови даних профілю, бо перемикача мови даних більше немає.

Не входить у зміну:
- перенесення даних профілю в резюме (резюме вже заповнюються окремо, автоматичної міграції даних не буде);
- зміни поведінки контейнера `Resume`, його PDF-перегляду, вкладок форми та прив'язки до вакансій;
- зміни контейнера `Stack`, крім тесту, та контейнера `User`;
- редагування історичних змін в `openspec/changes/archive/`.

## Capabilities

### New Capabilities

Немає.

### Modified Capabilities

- `user-profile`: усі вимоги видаляються, розділу «Профіль» більше немає.
- `profile-links`: усі вимоги видаляються.
- `profile-education`: усі вимоги видаляються.
- `profile-languages`: усі вимоги видаляються.
- `profile-skills`: усі вимоги видаляються.
- `profile-translations`: усі вимоги видаляються.
- `profile-work-experience`: усі вимоги видаляються.
- `profile-projects`: усі вимоги видаляються.
- `profile-resume`: усі вимоги видаляються; PDF-резюме описує `resume-preview`.
- `technologies`: видаляється вимога «Технологія без перекладу».

## Impact

- Контейнери: `app/Containers/AppSection/Profile` (видаляється повністю), `app/Containers/AppSection/Resume` (лише `composer.json`), `app/Containers/AppSection/Stack` (лише тест `ManageStacksTest`).
- База даних: нова міграція в `app/Ship/Migrations`, що видаляє 7 таблиць профілю й пов'язані рядки `stackables`. Відкат цієї міграції таблиць не відновлює.
- Залежності: `composer.lock` оновлюється, `spatie/laravel-translatable` зникає, `spatie/laravel-pdf` лишається.
- UI: пункт «Профіль» зникає з навігації, адреси `/admin/profile/*` і маршрути PDF профілю повертають 404.
- Специфікації: після архівації каталоги `openspec/specs/profile-*` і `openspec/specs/user-profile` залишаться без вимог і мають бути видалені.
