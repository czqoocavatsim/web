@extends('pilots.layout')
@section('title', 'New to the NAT? - ')
@section('description', 'A basic guide to flying the North Atlantic on VATSIM for the first time: who controls it, random routes, requesting your oceanic clearance, first contact and SELCAL.')
@section('pilot-content')
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">Flying the NAT for the first time?</h1>
    <p class="text-muted">A basic guide to oceanic for pilots. About 12 minutes, with captions.</p>
    <div class="z-depth-1 rounded" style="aspect-ratio: 16 / 9; overflow: hidden;">
        <iframe id="natVideo" class="w-100 h-100" style="border: 0; display: block;" src="https://www.youtube-nocookie.com/embed/SOfWmrboy_Y?rel=0&enablejsapi=1" title="Flying the NAT for the first time" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen frameborder="0"></iframe>
    </div>
    <h5 class="fw-600 mt-4 mb-2">Jump to</h5>
    <div>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="15">0:15 What is the NAT?</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="31">0:31 NAT tracks</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="59">0:59 Random routes</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="119">1:59 Who controls it</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="141">2:21 NAT_FSS</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="177">2:57 Requesting your clearance (RCL)</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="296">4:56 RCL by CPDLC</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="365">6:05 After you request</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="422">7:02 RCL by voice (under 30 minutes)</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="488">8:08 Tango routes</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="522">8:42 First contact</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="563">9:23 SELCAL</button>
                <button type="button" class="btn btn-sm btn-outline-primary m-1 nat-chapter" data-t="656">10:56 Checklist</button>
    </div>

    <h4 class="blue-text mt-5">Quick checklist</h4>
    <ul>
        <li>Know your NAT track, or plan your random route, and your oceanic entry point.</li>
        <li>Enter your SELCAL code in your pilot client <strong>before you connect</strong>, and add <code>SEL/XXXX</code> to your flight plan remarks. If you forgot, disconnect and reconnect with it entered.</li>
        <li>Request your oceanic clearance (RCL) <strong>at least 30 minutes</strong> before the oceanic entry point, on natTrak, or by CPDLC or telex if the controller's ATIS says they accept it. You do not need to log on to send it.</li>
        <li>Inside 30 minutes, request it by voice. Never enter oceanic airspace without a clearance.</li>
        <li>On natTrak, keep the page open until the entry point in case of a reclearance. If none arrives, fly what you requested.</li>
        <li>On Tango routes, check the level restrictions. The RCL is still needed at least 30 minutes before entry.</li>
        <li>On first contact, give your <strong>callsign only</strong>. The controller will ask for flight level, Mach and SELCAL, then run a SELCAL check.</li>
        <li>Call Shanwick Radio if you are east of 30W and Gander Radio if you are west of it, including when NAT_FSS covers both.</li>
        <li>Squawk 2000 ten minutes after passing the entry point.</li>
    </ul>
    <p>
        <a class="btn btn-primary" href="{{ route('pilots.oceanic-clearance') }}">Oceanic Clearance generator</a>
        <a class="btn btn-outline-primary" href="{{ route('pilots.tracks') }}">Current tracks</a>
        <a class="btn btn-outline-primary" href="https://knowledgebase.ganderoceanic.ca/pilots">Knowledge Base</a>
    </p>
</div>
<script>
document.querySelectorAll('.nat-chapter').forEach(function (b) {
    b.addEventListener('click', function () {
        var v = document.getElementById('natVideo');
        var send = function (func, args) {
            v.contentWindow.postMessage(JSON.stringify({event: 'command', func: func, args: args || []}), '*');
        };
        send('seekTo', [parseInt(b.dataset.t, 10), true]);
        send('playVideo');
        v.scrollIntoView({behavior: 'smooth', block: 'center'});
    });
});
</script>
@endsection
