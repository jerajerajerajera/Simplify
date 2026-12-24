{{-- Part of Pelican's settings inside a page of Simplify, or under one of Pelican's lists (PelicanPart). It saves itself:
     Save in the title bar and in "Changes made" press it (unsaved.js). --}}
<div class="s-pelican-part" data-simplify-unsaved="data" data-simplify-save="save">
    {{ $this->form }}
    <x-filament-actions::modals />
</div>
