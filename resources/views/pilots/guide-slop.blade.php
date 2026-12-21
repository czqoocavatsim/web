@extends('pilots.layout')
@section('title', 'SLOP: flying an offset on the NAT - ')
@section('description', 'Strategic Lateral Offset Procedures: when and how to fly an offset to the right of your route on the North Atlantic.')
@section('pilot-content')
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">SLOP: flying an offset on the NAT</h1>
    <p class="text-muted">Why crews fly a small offset, and how to do it.</p>

    <div class="alert bg-czqo-blue-light"><strong>The short answer:</strong> you may fly up to 2 NM to the <strong>right</strong> of your route. Never to the left. You do not need a clearance and you do not need to tell ATC.</div>

    @include('pilots.partials.guide-video', ['file' => 'slop-explained', 'title' => 'What is SLOP, and do I need it?'])

    <h4 class="blue-text mt-4">Why do it?</h4>
    <p>Modern navigation is so precise that two aircraft on the same route can end up in exactly the same place. Over the ocean a controller cannot step in quickly, so a small random offset adds a safety margin. This is called SLOP, the Strategic Lateral Offset Procedures, and it is standard across the NAT region.</p>

    <h4 class="blue-text mt-4">The rules</h4>
    <ul>
        <li>Offsets are to the <strong>right</strong> of the route only, up to a maximum of 2 NM.</li>
        <li>If your aircraft cannot program an offset, fly the centreline.</li>
        <li>If it can, choose at random between an offset and the centreline. Offsets in tenths of a nautical mile are preferred. If you cannot do tenths, fly the centreline, 1 NM right or 2 NM right.</li>
        <li>Fly the offset from your cruising level until top of descent, and be back on the centreline before the oceanic exit point unless ATC says otherwise.</li>
        <li>Voice position reports use the waypoints in your clearance, not the position of your offset.</li>
        <li>Wake turbulence: you can offset to get out of it, never more than 2 NM right. 123.450 can be used to coordinate with nearby aircraft. The captain has the final say.</li>
        <li>Do not use SLOP below FL285 in the Reykjavik and Bod&oslash; OCAs.</li>
    </ul>

    <p class="mt-4">
        <a class="btn btn-primary" href="{{ route('pilots.new-to-the-nat') }}">Flying the NAT for the first time</a>
        <a class="btn btn-outline-primary" href="{{ route('pilots.guides') }}">All guides</a>
    </p>
    <p class="small text-muted">Based on NAT Doc 007. Full version in the <a href="https://knowledgebase.ganderoceanic.ca/pilots/basics/slop/">Knowledge Base</a>.</p>
</div>
@endsection
