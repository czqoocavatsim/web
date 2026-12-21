<div class="z-depth-1 rounded my-4" style="aspect-ratio: 16 / 9; overflow: hidden; background: #000;">
    <video class="w-100 h-100" style="display: block;" controls preload="metadata" title="{{ $title }}">
        <source src="{{ asset('assets/resources/media/pilots/' . $file . '.mp4') }}" type="video/mp4">
        <track kind="captions" srclang="en" label="English" src="{{ asset('assets/resources/media/pilots/' . $file . '.vtt') }}" default>
        Your browser cannot play this video. The guide is written out below.
    </video>
</div>
