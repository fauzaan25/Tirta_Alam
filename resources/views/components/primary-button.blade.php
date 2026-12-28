<button {{ $attributes->merge([
    'type' => 'submit',
    'class' => 'inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-primary hover:bg-primary-dark border border-transparent rounded-xl font-semibold text-xs text-white tracking-wide shadow-sm hover:shadow-md active:scale-[0.99] focus:outline-none focus:ring-2 focus:ring-primary/25 focus:ring-offset-2 transition duration-150 disabled:opacity-70 disabled:cursor-wait',
]) }}>
    {{ $slot }}
</button>
