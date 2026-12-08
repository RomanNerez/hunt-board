<x-filament-widgets::widget class="hb-activity">
    <x-filament::section heading="Активність відгуків" :description="$calendar->summary()">
        <x-slot name="afterHeader">
            <span class="hb-activity-legend" aria-hidden="true">
                Менше
                @foreach (range(0, 4) as $level)
                    <span class="hb-activity-cell" data-level="{{ $level }}"></span>
                @endforeach
                Більше
            </span>
        </x-slot>

        <div class="hb-activity-scroll">
            <div class="hb-activity-grid" aria-hidden="true">
                @foreach ($calendar->monthLabels() as $week => $label)
                    <span class="hb-activity-month" style="grid-column: {{ $week + 2 }};">{{ $label }}</span>
                @endforeach

                @foreach ([0 => 'Пн', 2 => 'Ср', 4 => 'Пт'] as $weekday => $label)
                    <span class="hb-activity-weekday" style="grid-row: {{ $weekday + 2 }};">{{ $label }}</span>
                @endforeach

                @foreach ($calendar->points() as $point)
                    <span
                        class="hb-activity-cell"
                        data-level="{{ $point['l'] }}"
                        title="{{ $point['t'] }}"
                        style="grid-column: {{ $point['x'] + 2 }}; grid-row: {{ $point['y'] + 2 }};"
                    ></span>
                @endforeach
            </div>
        </div>

        <div class="fi-sr-only">
            <p>{{ $calendar->summary() }}</p>

            @if ($activeDays = $calendar->activeDays())
                <ul>
                    @foreach ($activeDays as $activeDay)
                        <li>{{ $activeDay }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
