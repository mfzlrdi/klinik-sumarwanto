@props(['text'])

<p {{ $attributes->merge(['class' => 'mt-1.5 flex items-start gap-1.5 text-xs leading-relaxed text-slate-600']) }}>
    <i data-lucide="info" class="mt-0.5 size-3.5 shrink-0 text-slate-500" aria-hidden="true"></i>
    <span>{{ $text }}</span>
</p>
