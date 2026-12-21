@props(['block', 'locale' => 'ar', 'showActions' => false])

@php
    $color = $block->category?->color ?? '#5B8CFF';
    $isNow = $block->isNow();
    $isPast = $block->ends_at->isPast();
    $payload = json_encode([
        'id' => $block->id,
        'title' => $block->title,
        'notes' => $block->notes,
        'date' => $block->date->format('Y-m-d'),
        'start_time' => \App\Support\WallClock::shortTime($block->start_time),
        'end_time' => \App\Support\WallClock::shortTime($block->end_time),
        'category_id' => $block->category_id,
        'reminder_lead_minutes' => $block->reminder_lead_minutes,
        'recurrence' => $block->recurrence,
        'recurrence_days' => $block->recurrence_days,
        'series_id' => $block->series_id,
    ], JSON_UNESCAPED_UNICODE);
@endphp

<article class="tl-card {{ $isNow ? 'is-now' : '' }} {{ $isPast && ! $isNow ? 'is-past' : '' }}"
         style="--block-color: {{ $color }}"
         data-block-id="{{ $block->id }}">
    <div class="tl-head">
        <div>
            <div class="tl-title">{{ $block->title }}</div>
            <div class="tl-meta">
                @if ($block->category)
                    <span class="chip category" style="--chip-color: {{ $block->category->color }}">
                        <span class="dot"></span>{{ $block->category->name }}
                    </span>
                @endif
                <span class="chip ghost">
                    <x-icon name="clock" style="width:13px;height:13px" />
                    {{ $block->durationMinutes() }} {{ __('min') }}
                </span>
                @if ($block->recurrence !== 'none')
                    <span class="chip ghost">
                        <x-icon name="repeat" style="width:13px;height:13px" />
                        {{ $block->recurrence === 'daily' ? __('Daily') : __('Weekly') }}
                    </span>
                @endif
                @if ($block->reminder_lead_minutes >= 0)
                    <span class="chip ghost">
                        <x-icon name="bell" style="width:13px;height:13px" />
                        @if ($block->reminder_lead_minutes === 0)
                            {{ __('On time') }}
                        @else
                            {{ $block->reminder_lead_minutes }} {{ __('min before') }}
                        @endif
                    </span>
                @endif
                @if ($isNow)
                    <span class="chip now"><span class="pulse" style="width:6px;height:6px;flex-basis:6px"></span>{{ __('Now') }}</span>
                @endif
            </div>
            @if ($block->notes)
                <div class="tl-notes">{{ $block->notes }}</div>
            @endif
        </div>

        @if ($showActions)
            <div class="tl-actions">
                <button type="button" class="icon-btn" title="{{ __('Edit') }}"
                        data-edit-block="{{ $block->id }}"
                        data-block="{{ $payload }}">
                    <x-icon name="edit" />
                </button>
                <form method="POST" action="{{ route('blocks.destroy', $block) }}"
                      onsubmit="return confirm('{{ __('Delete this block?') }}')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="icon-btn" title="{{ __('Delete') }}"><x-icon name="trash" /></button>
                </form>
            </div>
        @endif
    </div>
</article>
