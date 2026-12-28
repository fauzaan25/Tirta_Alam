@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-xs font-semibold tracking-wide text-primary-dark mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
