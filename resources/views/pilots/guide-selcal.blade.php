@extends('pilots.layout')
@section('title', 'SELCAL: why can I hear other aircraft\'s tones? - ')
@section('description', 'Why every pilot on an HF frequency hears every SELCAL call, how it works in a real aircraft, and why on VATSIM you are the decoder.')
@section('pilot-content')
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">SELCAL: why can I hear other aircraft's tones?</h1>
    <p class="text-muted">A short guide, about 1&frac12; minutes, with captions.</p>

    <div class="alert bg-czqo-blue-light">
        <strong>The short answer:</strong> every aircraft listening on the frequency hears every SELCAL call. That is exactly how it works in the real world. In a real aircraft a decoder ignores the calls that are not for it. On VATSIM there is no decoder, so <strong>you are the decoder</strong>: know your own code, listen for it, and ignore the rest.
    </div>

    <div class="z-depth-1 rounded" style="aspect-ratio: 16 / 9; overflow: hidden; background: #000;">
        <video class="w-100 h-100" style="display: block;" controls preload="metadata" title="SELCAL: why can I hear other aircraft's tones?">
            <source src="{{ asset('assets/resources/media/pilots/selcal-tones-explained.mp4') }}" type="video/mp4">
            <track kind="captions" srclang="en" label="English" src="{{ asset('assets/resources/media/pilots/selcal-tones-explained.vtt') }}" default>
            Your browser cannot play this video. The guide is written out below.
        </video>
    </div>

    <h4 class="blue-text mt-5">What is SELCAL?</h4>
    <p>SELCAL is short for <strong>selective calling</strong>. HF radio is full of static, so crews do not sit listening to it for hours on an ocean crossing. Instead the controller sends the aircraft's four letter code as <strong>two pairs of tones</strong>. A <strong>decoder</strong> in the aircraft listens, and rings a chime or flashes a light in the cockpit only when it hears its own code.</p>

    <h4 class="blue-text mt-4">Why can I hear everyone else's calls?</h4>
    <p>The tones are transmitted on the frequency, so everybody tuned to it hears every call. Real aircraft receive other aircraft's tones too. The difference is that the decoder in each aircraft ignores any code that is not its own, so the crew is only alerted for their own aircraft. Hearing other aircraft's tones is normal. It does not mean something is wrong with your connection or your SELCAL.</p>

    <h4 class="blue-text mt-4">On VATSIM, you are the decoder</h4>
    <p>The simulator has no decoder box. Your pilot client does not know which tones are yours, so <strong>you</strong> do that job:</p>
    <ol>
        <li>Know your SELCAL code. Keep it where you can see it.</li>
        <li>When you hear tones, check them against your own code, one pair at a time.</li>
        <li>If the code is not yours, ignore it. It was meant for another aircraft.</li>
        <li>If it is yours, tell the controller that you heard it, as they ask.</li>
        <li>If you are not sure it was yours, say so. The controller can call again.</li>
    </ol>

    <h4 class="blue-text mt-4">Before you fly</h4>
    <ul>
        <li>Enter your SELCAL code in your pilot client <strong>before you connect</strong>.</li>
        <li>Add <code>SEL/XXXX</code> to your flight plan remarks, with your own four letters.</li>
        <li>On first contact give your <strong>callsign only</strong>. The controller will ask for your SELCAL and run a check.</li>
        <li>A real SELCAL code uses the letters A to S, without I, N or O, and no letter is repeated. Use letters like that so the controller's tones match your code.</li>
    </ul>

    <p class="mt-4">
        <a class="btn btn-primary" href="{{ route('pilots.new-to-the-nat') }}">Flying the NAT for the first time</a>
        <a class="btn btn-outline-primary" href="{{ route('pilots.guides') }}">All guides</a>
        <a class="btn btn-outline-primary" href="https://knowledgebase.ganderoceanic.ca/pilots">Knowledge Base</a>
    </p>
</div>
@endsection
