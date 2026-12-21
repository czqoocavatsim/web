@extends('pilots.layout')
@section('title', 'Your ocean crossing, step by step - ')
@section('description', 'A simple step-by-step guide to flying across the North Atlantic on VATSIM: plan, get your oceanic clearance, call the controller, enter, cross and leave.')
@section('pilot-content')
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">Your ocean crossing, step by step</h1>
    <p class="text-muted">The whole trip in six simple steps. About 3&frac12; minutes, with captions.</p>

    @include('pilots.partials.guide-video', ['file' => 'your-ocean-crossing', 'title' => 'Your ocean crossing, step by step'])

    <h4 class="blue-text mt-4">1. Plan your flight</h4>
    <ul>
        <li>Choose a NAT track if one fits your direction. If not, plan a random route. Planning tools such as SimBrief can make one for you.</li>
        <li>Speed over the ocean is a Mach number, not an indicated airspeed.</li>
        <li>Set your simulator time correctly. Your estimate for the oceanic entry point depends on it.</li>
        <li>Enter your SELCAL code in your pilot client <strong>before you connect</strong>, and add <code>SEL/XXXX</code> to your flight plan remarks.</li>
    </ul>

    <h4 class="blue-text mt-4">2. Get your oceanic clearance</h4>
    <ul>
        <li>It is a second clearance, separate from the one you got at your departure airport.</li>
        <li>Send your request <strong>at least 30 minutes</strong> before your oceanic entry point. Earlier is fine.</li>
        <li>Use natTrak, or CPDLC or telex if the controller accepts it. Otherwise ask by voice.</li>
        <li>Your request needs your entry point and estimate, your track or route, your Mach, your level and the highest level you can accept.</li>
        <li>Inside 30 minutes, ask by voice. Never enter oceanic airspace without a clearance.</li>
        <li>If you used natTrak, keep the page open until the entry point. A controller may change your clearance (a reclearance), and the changed item is marked with a slash. If nothing changes, fly what you requested.</li>
    </ul>
    <p>The <a href="{{ route('pilots.oceanic-clearance') }}">Oceanic Clearance generator</a> writes the request for you.</p>

    <h4 class="blue-text mt-4">3. Call the oceanic controller</h4>
    <ul>
        <li>First contact is by voice, even if you plan to use CPDLC. You can log on afterwards (see the <a href="{{ route('pilots.guide-cpdlc') }}">CPDLC logon guide</a>).</li>
        <li>Give your <strong>callsign only</strong>. The controller will ask for your flight level, Mach and SELCAL, then run a SELCAL check.</li>
        <li>East of 30W call Shanwick Radio. West of 30W call Gander Radio.</li>
        <li>HF radio is noisy, so speak slowly and say your callsign twice.</li>
    </ul>
    <div class="card z-depth-1 mb-3"><div class="card-body">
        <p class="mb-1"><strong>BAW123:</strong> Gander Radio, BAW123.</p>
        <p class="mb-1"><strong>Gander:</strong> BAW123, Gander Radio. Say flight level, Mach and SELCAL.</p>
        <p class="mb-1"><strong>BAW123:</strong> BAW123, flight level 350, Mach point eight zero, SELCAL BCDE.</p>
        <p class="mb-0"><strong>Gander:</strong> Stand by for SELCAL check.</p>
    </div></div>

    <h4 class="blue-text mt-4">4. Enter oceanic airspace</h4>
    <ul>
        <li>Fly your route exactly as cleared. Oceanic controllers cannot vector you.</li>
        <li>Hold your cleared level and Mach.</li>
        <li>Squawk 2000 within 10 minutes after the oceanic entry point.</li>
        <li>If your estimate for the entry point changes by 3 minutes or more, tell ATC the new estimate.</li>
    </ul>

    <h4 class="blue-text mt-4">5. Cross the ocean</h4>
    <ul>
        <li>Keep your SELCAL watch. When the controller calls you, your pilot client sounds an alert and shows <em>SELCAL alert received</em>. See <a href="{{ route('pilots.guide-selcal') }}">why you can hear other aircraft's tones</a>.</li>
        <li>If your aircraft has no ADS-B or ADS-C, make position reports at each reporting point. See the <a href="{{ route('pilots.guide-position-reports') }}">position reports guide</a>.</li>
        <li>You may fly an offset of up to 2 NM to the right of your route, never to the left. See the <a href="{{ route('pilots.guide-slop') }}">SLOP guide</a>.</li>
        <li>Weather ahead? Ask early. You need a clearance to leave your route, even for weather. See <a href="{{ route('pilots.guide-deviations') }}">deviations and contingencies</a>.</li>
    </ul>

    <h4 class="blue-text mt-4">6. Leave oceanic airspace</h4>
    <ul>
        <li>The controller tells you which station to contact next, or to monitor Unicom.</li>
        <li>Answer the message before you change frequency.</li>
        <li>Then you are back in domestic airspace. Well done.</li>
    </ul>

    <p class="mt-4">
        <a class="btn btn-primary" href="{{ route('pilots.new-to-the-nat') }}">Flying the NAT for the first time</a>
        <a class="btn btn-outline-primary" href="{{ route('pilots.guides') }}">All guides</a>
    </p>
    <p class="small text-muted">Based on NAT Doc 007 and the <a href="https://knowledgebase.ganderoceanic.ca/pilots">Knowledge Base</a>.</p>
</div>
@endsection
