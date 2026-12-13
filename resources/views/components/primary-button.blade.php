<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-[color:var(--saas-primary)] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[color:var(--saas-primary-600)] focus:outline-none focus:ring-2 focus:ring-[color:var(--soft-primary)] focus:ring-offset-2']) }}>
    {{ $slot }}
</button>
