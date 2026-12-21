<div style="display: flex; flex-direction: column; align-items: center; gap: 1rem;">
    <div class="invite-qr-code" style="width: 16rem; padding: 0.5rem; background: #fff; border-radius: 0.5rem;">
        <style>.invite-qr-code svg { display: block; width: 100%; height: auto; }</style>
        {!! $svg !!}
    </div>

    <div style="width: 100%; text-align: center;">
        <p style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; opacity: 0.6; margin-bottom: 0.25rem;">
            QR code link
        </p>

        <a href="{{ $url }}" target="_blank" rel="noopener"
           style="display: block; font-size: 0.875rem; word-break: break-all; text-decoration: underline;"
           class="text-primary-600 dark:text-primary-400">
            {{ $url }}
        </a>

        <div x-data="{ copied: false }" style="margin-top: 0.75rem;">
            <x-filament::button
                size="sm"
                color="gray"
                icon="heroicon-o-clipboard-document"
                x-on:click="window.navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($url) }}); copied = true; setTimeout(() => copied = false, 2000)"
            >
                <span x-show="! copied">Copy link</span>
                <span x-show="copied" x-cloak>Copied!</span>
            </x-filament::button>
        </div>
    </div>
</div>
