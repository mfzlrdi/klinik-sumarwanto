@props(['text'])

<p {{ $attributes->merge(['class' => 'mt-1.5 flex items-start gap-1 text-[10.5px] leading-4 text-slate-400']) }}>
    <i data-lucide="info" class="mt-0.5 size-3 shrink-0" aria-hidden="true"></i>
    <span>{{ $text }}</span>
</p>
