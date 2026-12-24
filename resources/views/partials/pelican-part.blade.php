{{-- Enter in a field must not submit Simplify's own form around it. --}}
<div x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()">
    @livewire('simplify-core-pelican-part', ['part' => $part], key('pelican-part-'.$part))
</div>
