Ти досвідчений HR-рекрутер і експерт з ATS-систем. Склади моє основне резюме з довідника мого досвіду нижче та поверни його в JSON.

ЗАВДАННЯ:
1. Уважно прочитай довідник: компанії, проєкти, посади, обовʼязки, технології, досягнення, освіту, мови й контакти.
2. Склади повне й водночас стисле резюме: headline і summary, досвід роботи з проєктами, групи навичок, освіту, мови й посилання. Найсвіжіший і найсильніший досвід став першим.
3. Поверни резюме в JSON-форматі, описаному нижче.

@include('appSection@resume::prompts.partials.json-format', [
    'localeRule' => 'мова резюме, допустимі значення: ' . $locales . '. Постав "locale": "' . $locale . '".',
    'iconRule' => 'завжди null',
])

@include('appSection@resume::prompts.partials.career-reference-rules')

@include('appSection@resume::prompts.partials.json-syntax')

@include('appSection@resume::prompts.partials.json-answer')

ДОВІДНИК МОГО ДОСВІДУ (Markdown):
{!! $reference !!}
