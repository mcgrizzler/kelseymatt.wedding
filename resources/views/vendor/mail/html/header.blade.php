@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
{{ config('wedding.partner_one') }} <span class="ampersand">&amp;</span> {{ config('wedding.partner_two') }}
</a>
<p class="tagline">{{ config('wedding.date_pretty') }}</p>
</td>
</tr>
