<div>
    <form wire:submit="submit">

        {{-- Attending toggle --}}
        <div class="flex gap-4 mb-8">
            <label class="flex-1">
                <input type="radio" name="attending" value="yes" class="sr-only peer"
                       wire:model.live="attending">
                <div class="cursor-pointer rounded-xl border-2 p-4 text-center transition
                            border-sand-200 peer-checked:border-lagoon-500 peer-checked:bg-lagoon-50">
                    <span class="font-medium text-lagoon-800">Accept</span>
                </div>
            </label>
            <label class="flex-1">
                <input type="radio" name="attending" value="no" class="sr-only peer"
                       wire:model.live="attending">
                <div class="cursor-pointer rounded-xl border-2 p-4 text-center transition
                            border-sand-200 peer-checked:border-coral-400 peer-checked:bg-coral-50">
                    <span class="font-medium text-lagoon-800">Reject</span>
                </div>
            </label>
        </div>

        @error('attending')
            <p class="text-sm text-coral-600 mb-4">{{ $message }}</p>
        @enderror

        {{-- Contact email (shown once they've answered) --}}
        @if($attending !== '')
            <div class="mb-6">
                <label for="rsvp-email" class="block text-sm font-medium text-lagoon-700 mb-1">
                    Your Email <span class="text-coral-500">*</span>
                </label>
                <input type="email"
                       id="rsvp-email"
                       wire:model="email"
                       autocomplete="email"
                       class="w-full rounded-xl border border-sand-200 bg-white px-4 py-2.5 text-lagoon-900 focus:border-lagoon-400 focus:outline-none focus:ring-2 focus:ring-lagoon-200"
                       placeholder="you@example.com">
                <div class="text-xs text-lagoon-500 mt-2 space-y-1">
                    <p>We need your email because we'll be asking you to choose your meal closer to the date, and so we can send you updates about the wedding.</p>
                    <p>We built this website ourselves. Your information will never be shared with anyone, and it will be deleted after the wedding.</p>
                </div>
                @error('email')
                    <p class="text-sm text-coral-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- Guest fields (shown when attending) --}}
        @if($attending === 'yes')
            @foreach($guests as $index => $guest)
                <div class="mb-6 rounded-2xl bg-sand-50 ring-1 ring-sand-200 p-5" wire:key="guest-{{ $index }}">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-semibold text-lagoon-800">
                            {{ $index === 0 ? 'Your Info' : 'Guest ' . $index }}
                        </h3>
                        @if($index > 0)
                            <button type="button" wire:click="removeGuest({{ $index }})"
                                    class="text-sm text-coral-500 hover:text-coral-700 transition">
                                Remove
                            </button>
                        @endif
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-lagoon-700 mb-1">
                                Full Name <span class="text-coral-500">*</span>
                            </label>
                            <input type="text"
                                   wire:model="guests.{{ $index }}.name"
                                   class="w-full rounded-xl border border-sand-200 bg-white px-4 py-2.5 text-lagoon-900 focus:border-lagoon-400 focus:outline-none focus:ring-2 focus:ring-lagoon-200"
                                   placeholder="Full name">
                            @error("guests.{$index}.name")
                                <p class="text-sm text-coral-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            @endforeach

            {{-- Add guest button --}}
            @if($invite->max_guests > 1 && count($guests) < $invite->max_guests)
                <button type="button"
                        wire:click="addGuest"
                        class="mb-6 flex items-center gap-2 text-sm font-medium text-lagoon-600 hover:text-lagoon-800 transition">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-lagoon-100 text-lagoon-700 text-lg leading-none">+</span>
                    Add another guest
                    <span class="text-lagoon-400">({{ count($guests) }}/{{ $invite->max_guests }})</span>
                </button>
            @endif
        @endif

        {{-- Overnight / hotel reminder (shown when attending) --}}
        @if($attending === 'yes')
            <div class="mb-6 rounded-2xl bg-lagoon-50 ring-1 ring-lagoon-100 px-5 py-4 text-sm text-lagoon-700">
                <p class="font-semibold text-lagoon-800">Plan to stay overnight</p>
                <p class="mt-1">
                    The celebration runs into the evening, so you'll need to book a hotel in {{ config('wedding.venue.city') }}.
                    Rooms on the island fill up fast, so we recommend booking early.
                    <a href="{{ route('info') }}#travel" target="_blank" class="font-medium text-lagoon-800 underline underline-offset-2 hover:text-coral-500 transition">Travel &amp; stay tips</a>
                </p>
            </div>
        @endif

        {{-- Submit --}}
        <button type="submit"
                class="w-full rounded-full bg-coral-500 px-8 py-3 text-white font-medium shadow-sm hover:bg-coral-600 transition data-loading:opacity-60 data-loading:cursor-wait">
            Confirm RSVP
        </button>

    </form>
</div>
