<x-mail::message>
@if ($invite->rsvp_status->value === 'confirmed')
# We'll see you there! 🎉

Dear {{ $invite->name }},

We're so excited — your RSVP is confirmed! Here's a summary of your party:

@foreach ($invite->guests as $guest)
- **{{ $guest->name }}**
@endforeach

**{{ config('wedding.partner_one') }} & {{ config('wedding.partner_two') }}**<br>
{{ config('wedding.date_pretty') }} · {{ config('wedding.time') }}<br>
{{ config('wedding.venue.name') }}, {{ config('wedding.venue.city') }}

<x-mail::panel>
**Don't forget to book a hotel.** This is an overnight trip, so you'll need a place to stay in {{ config('wedding.venue.city') }}. Rooms fill up fast, so we recommend booking early. [See travel & stay tips]({{ route('info') }}#travel)
</x-mail::panel>

@else
# Thank you for letting us know

Dear {{ $invite->name }},

We're sorry you won't be able to make it, but we appreciate you letting us know. You'll be missed!

@endif
Need to make a change before **{{ config('wedding.rsvp_deadline') }}**? Use the button below to update your response.

<x-mail::button :url="$editUrl">
    Update My RSVP
</x-mail::button>

With love,<br>
{{ config('wedding.partner_one') }} & {{ config('wedding.partner_two') }}
</x-mail::message>
