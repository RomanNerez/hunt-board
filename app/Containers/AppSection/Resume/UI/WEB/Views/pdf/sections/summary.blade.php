@if ($resume->summaryHtml)
    <section class="section">
        <h2 class="section__title">{{ $t('sections.summary') }}</h2>
        <div class="summary">{!! $resume->summaryHtml !!}</div>
    </section>
@endif
