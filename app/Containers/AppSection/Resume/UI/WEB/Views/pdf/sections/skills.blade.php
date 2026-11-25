@if ([] !== $resume->skills)
    <section class="section">
        <h2 class="section__title">{{ $t('sections.skills') }}</h2>
        <table class="skills">
            @foreach ($resume->skills as $skill)
                <tr>
                    <th class="skills__category" scope="row">@if (null !== $skill->category){{ $skill->category }}:@endif</th>
                    <td class="skills__stack">{{ implode(', ', $skill->stack) }}</td>
                </tr>
            @endforeach
        </table>
    </section>
@endif
