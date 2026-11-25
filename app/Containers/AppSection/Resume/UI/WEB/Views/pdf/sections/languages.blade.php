@if ([] !== $resume->languages)
    <section class="section">
        <h2 class="section__title">{{ $t('sections.languages') }}</h2>
        <table class="pairs">
            @foreach ($resume->languages as $language)
                <tr>
                    <th class="pairs__label" scope="row">{{ $language->language }}:</th>
                    <td class="pairs__value">{{ $language->level }}</td>
                </tr>
            @endforeach
        </table>
    </section>
@endif
