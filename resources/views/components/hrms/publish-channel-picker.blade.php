@props([
    'channels' => [],
    'wirePrefix' => 'data.',
])

@php
    $channelMeta = [
        'jobPortal' => ['icon' => 'ri-global-line', 'accent' => 'text-[#4b62be]'],
        'navttc' => ['icon' => 'ri-mail-send-line', 'accent' => 'text-[#6366f1]'],
        'media' => ['icon' => 'ri-newspaper-line', 'accent' => 'text-[#0ca3e7]'],
    ];
@endphp

<div {{ $attributes->class(['col-span-12']) }}>
    <label id="hrms-publish-channels-label" class="ti-form-label mb-2 block">Publish channels</label>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5" role="group" aria-labelledby="hrms-publish-channels-label">
        @foreach($channels as $ch)
            @php
                $key = $ch['key'];
                $meta = $channelMeta[$key] ?? ['icon' => 'ri-checkbox-circle-line', 'accent' => 'text-[#4b62be]'];
                $field = $ch['field'];
                $wireModel = $wirePrefix.$field;
            @endphp
            <label for="pub-{{ $key }}" class="hrms-channel-tile mb-0">
                <input
                    type="checkbox"
                    id="pub-{{ $key }}"
                    wire:model.live="{{ $wireModel }}"
                    class="sr-only"
                />
                <span class="hrms-channel-tile-icon {{ $meta['accent'] }}">
                    <i class="{{ $meta['icon'] }}"></i>
                </span>
                <span class="hrms-channel-tile-body">
                    <span class="hrms-channel-tile-title">{{ $ch['label'] }}</span>
                </span>
                <span class="hrms-channel-tile-indicator" aria-hidden="true">
                    <i class="ri-check-line"></i>
                </span>
            </label>
        @endforeach
    </div>

    @error('data.publishChannelJobPortal')
        <span class="text-danger text-sm mt-2 block font-medium">{{ $message }}</span>
    @enderror
</div>
