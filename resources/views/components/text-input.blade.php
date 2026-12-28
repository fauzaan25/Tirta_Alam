@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge([
    'class' => 'block w-full px-3.5 py-2.5 bg-white border border-muted/40 rounded-xl text-sm text-primary-dark placeholder-muted shadow-sm transition duration-150 hover:border-muted focus:outline-none focus:ring-2 focus:ring-primary/25 focus:border-primary disabled:bg-canvas disabled:text-muted',
]) }}>
