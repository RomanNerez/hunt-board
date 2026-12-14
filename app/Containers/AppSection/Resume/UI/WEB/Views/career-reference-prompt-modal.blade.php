<div
    x-data="{ locale: {{ \Illuminate\Support\Js::from($defaultLocale) }}, prompts: {{ \Illuminate\Support\Js::from($prompts) }} }"
    style="display: flex; flex-direction: column; gap: 1rem;"
>
    <label style="display: flex; flex-direction: column; gap: 0.5rem;">
        <span class="fi-fo-field-label-content">Мова резюме</span>

        <x-filament::input.wrapper>
            <x-filament::input.select x-model="locale" required>
                @foreach ($locales as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </label>

    <div>
        <x-filament::button
            type="button"
            icon="heroicon-o-clipboard-document"
            x-on:click="{{ $copyHandler }}"
        >
            Скопіювати промт
        </x-filament::button>
    </div>
</div>
