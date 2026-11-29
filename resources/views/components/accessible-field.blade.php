@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'value' => null,
    'required' => false,
    'help' => null,
    'error' => null,
    'autocomplete' => null,
    'placeholder' => null,
])

@php
    /*
     | Accessible form field: visible <label>, optional hint, server-side error
     | text (Spanish validation messages from the app's lang files) and the full
     | ARIA wiring — aria-describedby for hint/error, aria-invalid and
     | aria-required on the control, aria-hidden only on the decorative asterisk.
     | `old()` keeps the value after a failed submit so users never lose input.
     */
    $fieldId = $id ?? 'field-'.str_replace(['[', ']', '.'], '-', $name);
    $helpId = $fieldId.'-help';
    $errorId = $fieldId.'-error';

    /** @var \Illuminate\Support\ViewErrorBag|null $errorsBag */
    $errorsBag = $errors ?? null;

    $errorMessage = $error ?? ($errorsBag?->first($name) ?? null);
    $hasError = is_string($errorMessage) && $errorMessage !== '';

    $describedBy = array_values(array_filter([
        filled($help) ? $helpId : null,
        $hasError ? $errorId : null,
    ]));

    $controlClasses = implode(' ', [
        'w-full rounded-lg border bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm transition-colors',
        'placeholder:text-ink-600',
        'focus-visible:outline-3 focus-visible:outline-offset-2',
        $hasError
            ? 'border-red-600 focus-visible:outline-red-700'
            : 'border-ink-300 focus-visible:outline-brand-700',
    ]);
@endphp

<div class="flex flex-col gap-3">
    <label for="{{ $fieldId }}" class="text-fluid-sm font-semibold text-ink-800">
        {{ $label }}
        @if ($required)
            <span class="text-red-700" aria-hidden="true">*</span>
        @endif
    </label>

    @if (filled($help))
        <p id="{{ $helpId }}" class="text-fluid-sm text-ink-600">{{ $help }}</p>
    @endif

    <input
        id="{{ $fieldId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @if (filled($placeholder)) placeholder="{{ $placeholder }}" @endif
        @if (filled($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
        @if ($required) required aria-required="true" @endif
        @if ($describedBy !== []) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->class($controlClasses) }}
    >

    @if ($hasError)
        <p id="{{ $errorId }}" class="text-fluid-sm font-semibold text-red-800">{{ $errorMessage }}</p>
    @endif
</div>
