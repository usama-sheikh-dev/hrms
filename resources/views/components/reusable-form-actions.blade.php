@props([
    'align' => 'end',
])

<div {{ $attributes->class([
    'flex flex-wrap items-center w-full gap-2',
    'justify-end' => $align === 'end',
    'justify-start' => $align === 'start',
    'justify-center' => $align === 'center',
    'mt-4' => ! $attributes->has('class') || ! str_contains((string) $attributes->get('class'), 'mt-'),
]) }}>
    {{ $slot }}
</div>
