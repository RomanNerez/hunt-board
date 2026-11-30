@if ([] !== $resume->skills)
    <section class="section">
        <h2 class="section__title">{{ $t('sections.skills') }}</h2>
        <table class="pairs">
            @foreach ($resume->skills as $skill)
                <tr>
                    <th class="pairs__label" scope="row">@if (null !== $skill->category){{ $skill->category }}:@endif</th>
                    <td class="pairs__value">{{ implode(', ', $skill->stack) }}</td>
                </tr>
            @endforeach
        </table>
    </section>
@endif
