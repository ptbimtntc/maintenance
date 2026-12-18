@props(['id' => null, 'action' => null, 'activeCount' => 0, 'resetUrl' => null, 'label' => 'Filters'])

@php
$hasActive = $activeCount > 0;
$id ??= 'filter-'.substr(md5($label.request()->path()), 0, 8);
@endphp

{{-- Draggable floating filter button. Click opens the filter panel beside it; drag moves it and it snaps to the
     nearest left/right edge (position kept in localStorage for every page); double-click puts it back.
     The button is coloured and shows a count while any filter is active.
     Teleported to <body> so no transformed/blurred ancestor breaks position: fixed.
     With action: the component renders the form (inputs elsewhere can join it with form="{{ $id }}").
     Without action (bare mode): the slot is the page's own GET form, laid out as one column. --}}
<template x-teleport="body">
    <div x-data="floatingFilter" class="floating-filter" :class="{ 'is-open': open, 'is-dragging': dragging }"
         @keydown.escape.window="close()" @click.outside="close()" @resize.window="clamp()">
        <button type="button" x-ref="button"
                class="floating-filter__button {{ $hasActive ? 'is-active' : '' }}" :style="buttonStyle"
                @pointerdown="down($event)" @pointermove="move($event)" @pointerup="up($event)" @pointercancel="up($event)"
                @dblclick="reset()" @keydown.enter.prevent="toggle()" @keydown.space.prevent="toggle()"
                :aria-expanded="open.toString()" aria-controls="{{ $id }}-panel"
                title="{{ $hasActive ? $label.': '.$activeCount.' active' : $label }} (drag to move, double-click to reset to top right)">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z" />
            </svg>
            <span class="sr-only">{{ $label }}</span>
            @if ($hasActive)
                <span class="floating-filter__count">{{ $activeCount }}</span>
            @endif
        </button>

        <div id="{{ $id }}-panel" class="floating-filter__panel" x-show="open" x-cloak :style="panelStyle"
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             role="dialog" aria-label="{{ $label }}">
            @if ($action)
            <form id="{{ $id }}" method="GET" action="{{ $action }}" class="floating-filter__form">
                <div class="floating-filter__head">
                    <span>{{ $label }}</span>
                    @if ($hasActive)
                        <span class="floating-filter__head-count">{{ $activeCount }} active</span>
                    @endif
                    <button type="button" class="floating-filter__close" @click="close()" aria-label="Close filters">&times;</button>
                </div>

                <div class="floating-filter__fields">
                    {{ $slot }}
                </div>

                <div class="floating-filter__actions">
                    <x-button size="sm" type="submit">Apply</x-button>
                    @if ($resetUrl)
                        <x-button variant="secondary" size="sm" href="{{ $resetUrl }}">Reset</x-button>
                    @endif
                </div>
            </form>
            @else
                {{-- Bare mode: the page passes its own GET form (with its own Filter/Reset buttons). --}}
                <div class="floating-filter__form floating-filter__form--bare">
                    <div class="floating-filter__head">
                        <span>{{ $label }}</span>
                        @if ($hasActive)
                            <span class="floating-filter__head-count">{{ $activeCount }} active</span>
                        @endif
                        <button type="button" class="floating-filter__close" @click="close()" aria-label="Close filters">&times;</button>
                    </div>
                    {{ $slot }}
                </div>
            @endif
        </div>
    </div>
</template>
