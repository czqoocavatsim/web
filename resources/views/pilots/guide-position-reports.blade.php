@extends('pilots.layout')
@section('title', 'Position reports on the NAT - ')
@section('description', 'What to say in a NAT position report, and when you can skip it.')
@section('pilot-content')
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">Position reports on the NAT</h1>
    <p class="text-muted">What a position report is, what goes in it, and when you do not need one.</p>

    <div class="alert bg-czqo-blue-light"><strong>The short answer:</strong> if your aircraft has working ADS-B or ADS-C, the controller can see where you are and you do not give voice position reports. If you do not, report at every published reporting point (or at every significant point, or every ten degrees of longitude, whichever is more often on a route without reporting points).</div>

    @include('pilots.partials.guide-video', ['file' => 'position-reports-explained', 'title' => 'What do I say in a position report?'])

    <h4 class="blue-text mt-4">What goes in a position report</h4>
    <ol>
        <li>Your current position and the time you crossed it</li>
        <li>Your flight level</li>
        <li>The next point and your estimate for it</li>
        <li>The point after that, with no estimate</li>
    </ol>
    <p>Times are four digits in UTC, each digit said on its own. Over the ocean the position is a latitude and longitude, for example &ldquo;five seven north, zero two zero west&rdquo; (57N020W), except at named reporting points.</p>

    <h4 class="blue-text mt-4">Example</h4>
    <div class="card z-depth-1"><div class="card-body">
        <p class="mb-1"><strong>SWR100:</strong> Shanwick Radio, Swissair 100 with position report.</p>
        <p class="mb-1"><strong>EGGX_CTR:</strong> Swissair 100, Shanwick Radio, pass your message.</p>
        <p class="mb-1"><strong>SWR100:</strong> Shanwick Radio, Swissair 100 reports passing RESNO at time 1235, Flight Level 330, estimating 56 North 020 West at 1310, 56 North 030 West next.</p>
        <p class="mb-1"><strong>EGGX_CTR:</strong> Swissair 100, Shanwick copies Swissair 100 passed RESNO time 1235, Flight Level 330, estimating 56 North 020 West at time 1310, 56 North 030 West next.</p>
        <p class="mb-0"><strong>SWR100:</strong> Shanwick Radio, Swissair 100, correct.</p>
    </div></div>

    <h4 class="blue-text mt-4">Good habits</h4>
    <ul>
        <li>Start with the message type so the controller knows what is coming, for example &ldquo;with position report&rdquo; or &ldquo;with revised estimate&rdquo;.</li>
        <li>Keep to the order of information for that message type.</li>
        <li>If your estimate for the next point changes by three minutes or more, send a revised estimate as soon as you can.</li>
        <li>Report when you reach a new flight level.</li>
        <li>Correct the controller if they read your report back wrongly.</li>
        <li>After the oceanic exit point you only need to say &ldquo;Domestic next&rdquo;.</li>
    </ul>

    <p class="mt-4">
        <a class="btn btn-primary" href="{{ route('pilots.position-report') }}">Position Report generator</a>
        <a class="btn btn-outline-primary" href="{{ route('pilots.guides') }}">All guides</a>
    </p>
    <p class="small text-muted">Based on NAT Doc 007. Full version in the <a href="https://knowledgebase.ganderoceanic.ca/pilots/atc/pos-reps/">Knowledge Base</a>.</p>
</div>
@endsection
