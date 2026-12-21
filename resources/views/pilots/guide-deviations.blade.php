@extends('pilots.layout')
@section('title', 'Weather deviations and contingencies - ')
@section('description', 'What to do over the North Atlantic when you need to deviate for weather, cannot continue as cleared, or lose communications.')
@section('pilot-content')
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">Weather deviations and contingencies</h1>
    <p class="text-muted">What to do when you cannot follow your clearance. On VATSIM, always tell the controller as soon as you can, and follow any instruction they give.</p>

    <div class="alert bg-czqo-blue-light"><strong>The short answer:</strong> you need a clearance to leave your route, even for weather. Ask early. If you are waiting for a reply, the steps below keep you safe. If the controller gives you an instruction, follow it.</div>

    @include('pilots.partials.guide-video', ['file' => 'deviations-explained', 'title' => 'Deviations and contingencies'])

    <h4 class="blue-text mt-4">Weather deviations</h4>
    <ol>
        <li><strong>Ask early</strong> by CPDLC or voice, and say how far you want to go, for example &ldquo;request deviation up to 20 miles left of track because of weather&rdquo;. If it is urgent, say &ldquo;WEATHER DEVIATION REQUIRED&rdquo;. Use &ldquo;PAN PAN&rdquo; (preferably three times) if the situation calls for it.</li>
        <li>The controller will clear you to deviate, or tell you they cannot, tell you about conflicting traffic and ask what you intend to do.</li>
        <li>Tell ATC when you are back on track, or when the deviation is no longer needed.</li>
    </ol>

    <h4 class="blue-text mt-4">If you cannot get a clearance in time</h4>
    <p>You are the pilot in command and safety comes first. Keep trying to reach ATC, and meanwhile:</p>
    <ul>
        <li>If possible, turn away from the organised track system.</li>
        <li>Broadcast your callsign, flight level, position (with the track letter) and intentions on the frequency in use and on <strong>121.500</strong>. Use <strong>123.450</strong> as a backup.</li>
        <li>Watch for traffic, use ACAS if you have it, and turn on all exterior lights.</li>
        <li>Deviating <strong>less than 5 NM</strong>: stay at your assigned level.</li>
        <li>Deviating <strong>5 NM or more</strong>: change level by 300 ft when you are about 5 NM from track, using the table below. Be back at your assigned level when you are within about 5 NM of track on the way back.</li>
    </ul>
    <table class="table table-sm">
        <thead><tr><th>Cleared track direction</th><th>Deviating</th><th>Level change</th></tr></thead>
        <tbody>
            <tr><td rowspan="2">Eastbound (000&deg; to 179&deg; magnetic)</td><td>Left</td><td>Descend 300 ft</td></tr>
            <tr><td>Right</td><td>Climb 300 ft</td></tr>
            <tr><td rowspan="2">Westbound (180&deg; to 359&deg; magnetic)</td><td>Left</td><td>Climb 300 ft</td></tr>
            <tr><td>Right</td><td>Descend 300 ft</td></tr>
        </tbody>
    </table>

    <h4 class="blue-text mt-4">If you cannot continue as cleared</h4>
    <p>For example an engine problem or pressurisation failure. Get a revised clearance first if you can. If you cannot:</p>
    <ol>
        <li>Turn at least 30 degrees left or right, then fly a track parallel to your route, offset 5 NM.</li>
        <li>Choose a level and offset where other traffic is less likely to be. Hold your level until you are established on the offset if you can, otherwise keep your rate of descent as low as possible.</li>
        <li>Once on the offset, either descend below FL290 and apply a 500 ft offset from the normal levels, or stay where you are and apply a 500 ft offset (1,000 ft above FL410).</li>
        <li>Turn on all exterior lights, keep ACAS on and squawk 7700 if you can.</li>
        <li>Tell ATC as soon as you can, with &ldquo;MAYDAY&rdquo; or &ldquo;PAN PAN&rdquo; (preferably three times) on the radio.</li>
        <li>Broadcast your callsign, the problem, your intentions, position (with the track letter) and flight level on 121.500 (123.450 as a backup) and on the frequency in use.</li>
    </ol>

    <h4 class="blue-text mt-4">If you cannot reach ATC</h4>
    <ul>
        <li>Try CPDLC, SATVOICE if you have it, or VHF to another station or aircraft who can relay.</li>
        <li>HF can be disturbed by solar activity. Try another HF frequency, or another station.</li>
        <li>Use 123.450 to relay position reports through other aircraft, and broadcast your position regularly there until contact is back. You can use 121.500 for first contact, then move to 123.450.</li>
        <li>If you lose all two-way communication, squawk 7600.</li>
        <li><strong>On VATSIM:</strong> if you lose voice or text for technical reasons, say so in text chat and give your intentions. Real-world rules vary by state, so follow the controller's instructions where you can.</li>
    </ul>

    <p class="mt-4">
        <a class="btn btn-primary" href="{{ route('pilots.guide-cpdlc') }}">CPDLC logon guide</a>
        <a class="btn btn-outline-primary" href="{{ route('pilots.guides') }}">All guides</a>
    </p>
    <p class="small text-muted">Plain-language summary of NAT Doc 007 (V.2026-1), 5.6 and chapter 10. Full version in the <a href="https://knowledgebase.ganderoceanic.ca/pilots/atc/contingencies/">Knowledge Base</a>.</p>
</div>
@endsection
