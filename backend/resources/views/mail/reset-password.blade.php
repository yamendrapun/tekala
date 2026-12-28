<x-mail::message>
# {{ __('mail.reset_password.title') }}

{{ __('mail.reset_password.text', ['minutes' => $minutes]) }}

<x-mail::button :url="$url">
{{ __('mail.reset_password.button') }}
</x-mail::button>

{{ __('mail.reset_password.not_you') }}
</x-mail::message>
