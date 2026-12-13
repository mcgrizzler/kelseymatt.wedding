<div style="display: flex; flex-direction: column; align-items: center; gap: 1rem;">
    <div class="invite-qr-code" style="width: 16rem; padding: 0.5rem; background: #fff; border-radius: 0.5rem;">
        <style>.invite-qr-code svg { display: block; width: 100%; height: auto; }</style>
        {!! $svg !!}
    </div>

    <p style="font-size: 0.875rem; text-align: center; word-break: break-all; opacity: 0.7;">
        {{ $url }}
    </p>
</div>
