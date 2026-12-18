@props(['label' => 'Date', 'fromName' => 'date_from', 'untilName' => 'date_until', 'from' => null, 'until' => null])

{{-- "From / Until" date pair for a filter form; either side may be left empty. --}}
<fieldset class="grid grid-cols-2 gap-2">
    <legend class="mb-1 text-xs font-medium text-neutral-500">{{ $label }}</legend>
    @foreach ([[$fromName, $from, 'From'], [$untilName, $until, 'Until']] as [$name, $value, $placeholder])
        <label class="block">
            <span class="sr-only">{{ $label }} {{ strtolower($placeholder) }}</span>
            <input type="date" name="{{ $name }}" value="{{ $value }}" title="{{ $label }} {{ strtolower($placeholder) }}"
                   class="w-full rounded-md py-1.5 text-sm transition focus:border-brand-500 focus:ring-brand-500 {{ filled($value) ? 'border-brand-300 bg-brand-50 text-brand-800 font-medium ring-1 ring-brand-200' : 'border-neutral-300 hover:border-accent-400' }}" />
            <span class="mt-0.5 block text-[11px] text-neutral-400">{{ $placeholder }}</span>
        </label>
    @endforeach
</fieldset>
