@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center justify-center px-3 py-1.5 rounded-full text-sm font-semibold text-emerald-700 bg-emerald-50 ring-1 ring-emerald-200 whitespace-nowrap shrink-0 transition duration-150 ease-in-out'
            : 'inline-flex items-center justify-center px-3 py-1.5 rounded-full text-sm font-medium text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60 whitespace-nowrap shrink-0 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
