@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-slate-300 rounded-lg shadow-sm focus:border-[color:var(--saas-primary)] focus:ring-2 focus:ring-[color:var(--soft-primary)] focus:outline-none']) }}>
