{{-- The plain-text part of an email in Simplify's look: the panel's name on top and the footer of Settings › Emails. --}}
@php($look = \Simplify\Core\Mail\MailLook::current())
<x-mail::layout>
    <x-slot:header>
        {{ $look['name'] }}
    </x-slot:header>

    {{ $slot }}

    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {{ $subcopy }}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    <x-slot:footer>
        {{ $look['footer'] }}
    </x-slot:footer>
</x-mail::layout>
