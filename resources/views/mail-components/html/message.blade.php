{{-- An email as Laravel's mail message, in Simplify's look: the name and picture come from the layout (MailLook),
     not from the app name in .env. A header or footer slot of the sender is left out: the look is the panel's. --}}
<x-mail::layout>
{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset
</x-mail::layout>
