<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<tr>
<td>
<table class="footer" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="content-cell" align="center">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="footer-band" align="center">
<p class="names">{{ config('wedding.partner_one') }} &amp; {{ config('wedding.partner_two') }}</p>
<p class="date">{{ config('wedding.date_pretty') }}</p>
<p class="venue">{{ config('wedding.venue.name') }} · {{ config('wedding.venue.city') }}</p>
<p class="venue"><a href="{{ config('app.url') }}">{{ preg_replace('#^https?://#', '', config('app.url')) }}</a></p>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</x-slot:footer>
</x-mail::layout>
