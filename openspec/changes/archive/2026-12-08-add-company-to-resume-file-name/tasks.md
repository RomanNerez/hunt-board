## 1. Імʼя файлу з назвою компанії

- [x] 1.1 Додати `vacancyResume.vacancy.company` до `FindUserResumeTask::RELATIONS`; перевірити, що наявні тести `ResumePdfRoutesTest` проходять у strict-режимі
- [x] 1.2 У `BuildResumeDocumentTask` винести очищення рядка в приватний `slug(string): string` і додати суфікс компанії копії до `fileName()` з обробкою `null` для відсутніх звʼязків; PHPDoc лише з тегами
- [x] 1.3 Додати в `BuildResumeDocumentTaskTest` тести: копія для «MacPaw» → `Roman_Nerez_CV_EN_MacPaw.pdf`, «Grammarly, Inc.» → `_Grammarly_Inc.pdf`, «Монобанк» українською → `Roman_Nerez_CV_UA_Monobank.pdf`, назва «—» → без суфікса, master-резюме без змін; запустити `DB_DATABASE=hunt-board_testing vendor/bin/phpunit --filter BuildResumeDocumentTaskTest` і переконатися, що всі тести зелені
- [x] 1.4 Додати в `ResumePdfRoutesTest` тести завантаження й перегляду копії для вакансії компанії «MacPaw» з очікуваним `downloadName` `Roman_Nerez_CV_EN_MacPaw.pdf`; запустити `DB_DATABASE=hunt-board_testing vendor/bin/phpunit --filter ResumePdfRoutesTest` і переконатися, що тести зелені
- [x] 1.5 Додати `vacancyResume.vacancy.company` до `VacancyResumesTable::RELATIONS`: дії «Скопіювати як текст» і «Промпт» будують `ResumeDocument` із записів таблиці; перевірити, що `ManageVacancyResumesTest` проходить

## 2. Перевірка

- [x] 2.1 Запустити `vendor/bin/phpstan analyse` і `composer fixer` для змінених файлів; переконатися, що помилок немає
