<x-mail::message>
# {{ __('mail.idea_arrived.title') }}

{{ __('mail.idea_arrived.text', ['name' => $name]) }}

<x-mail::button :url="$url">
{{ __('mail.idea_arrived.see_craft') }}
</x-mail::button>

{{ __('mail.idea_arrived.why') }}
</x-mail::message>
