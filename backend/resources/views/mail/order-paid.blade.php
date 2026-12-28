<x-mail::message>
# {{ __('mail.order_paid.title') }}

{{ __('mail.order_paid.text', ['number' => $order->number]) }}

<x-mail::table>
| {{ __('mail.craft') }} | {{ __('mail.quantity') }} | {{ __('mail.price') }} |
|:--|--:|--:|
@foreach ($order->items as $item)
| {{ $item->translated('name') }} | {{ $item->quantity }} | ¥{{ number_format($item->unit_price * $item->quantity) }} |
@endforeach
| {{ __('shop.shipping') }} | | ¥{{ number_format($order->shipping_fee) }} |
| **{{ __('mail.total') }}** | | **¥{{ number_format($order->total) }}** |
</x-mail::table>

{{ __('mail.tax', ['tax' => '¥'.number_format($order->tax)]) }}

<x-mail::button :url="$url">
{{ __('mail.see_order') }}
</x-mail::button>

{{ __('mail.demo') }}
</x-mail::message>
