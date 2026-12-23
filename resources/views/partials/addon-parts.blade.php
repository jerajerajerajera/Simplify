{{-- A line of the admin menu that add-ons fill (Addon::adminPages): their settings forms for this part, one below the
     other. Enter in a field must not submit Simplify's own form around them. --}}
<div class="s-addons">
    @foreach ($parts as $part)
        <div class="s-addon-form" wire:key="addon-part-{{ $part['id'] }}-{{ $part['part'] }}" data-addon="{{ $part['id'] }}" x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()">
            @livewire($part['form'], ['part' => $part['part']], key('addon-part-'.$part['id'].'-'.$part['part']))
        </div>
    @endforeach
</div>
