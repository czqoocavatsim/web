@extends('pilots.layout')
@section('title', 'Pilot guides - ')
@section('description', 'Short guides for pilots flying the North Atlantic on VATSIM: flying the NAT for the first time, SELCAL, CPDLC logon, position reports, SLOP and deviations.')
@section('pilot-content')
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">Pilot guides</h1>
    <p class="text-muted">Plain-language guides for flying the North Atlantic on VATSIM. New to it? Start with the first guide, then come back for the short ones as you need them.</p>

    <h4 class="blue-text mt-4">Start here</h4>
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">Flying the NAT for the first time</h5>
                    <p class="mb-3">About 12 minutes. What the NAT is, who controls it, requesting your clearance, first contact and SELCAL. Everything you need before you reach the ocean.</p>
                    <a class="btn btn-primary" href="{{ route('pilots.new-to-the-nat') }}">Watch the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <span class="badge badge-primary mb-2">New</span>
                    <h5 class="font-weight-bold">Your ocean crossing, step by step</h5>
                    <p class="mb-3">About 3&frac12; minutes. The whole crossing in six simple steps: plan, get your clearance, call the controller, enter, cross and leave.</p>
                    <a class="btn btn-primary" href="{{ route('pilots.guide-crossing') }}">Watch the guide</a>
                </div>
            </div>
        </div>
    </div>

    <h4 class="blue-text mt-4">Short guides</h4>
    <p class="text-muted">Each one answers one question, in a couple of minutes.</p>
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <span class="badge badge-primary mb-2">Video</span>
                    <h5 class="font-weight-bold">Why can I hear other aircraft's SELCAL tones?</h5>
                    <p class="mb-3">About 1&frac12; minutes. Why every pilot on the frequency hears every call, and how your pilot client acts as the decoder.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.guide-selcal') }}">Watch the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">How do I log on to CPDLC?</h5>
                    <p class="mb-3">About 2 minutes. Voice first, then the right logon code for Gander, Shanwick or NAT_FSS.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.guide-cpdlc') }}">Watch the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">What do I say in a position report?</h5>
                    <p class="mb-3">About 2 minutes. What goes in a NAT position report, with an example, and when ADS-B or ADS-C means you can skip it.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.guide-position-reports') }}">Watch the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">What is SLOP, and do I need it?</h5>
                    <p class="mb-3">About 1&frac12; minutes. Why you may fly up to 2 NM right of your route, and the rules for doing it.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.guide-slop') }}">Watch the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">What if I need to deviate, or something goes wrong?</h5>
                    <p class="mb-3">About 3 minutes. Weather deviations, what to do when you cannot continue as cleared, and what to do if you lose contact.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.guide-deviations') }}">Watch the guide</a>
                </div>
            </div>
        </div>
    </div>

    <h4 class="blue-text mt-4">Tools</h4>
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">Oceanic Clearance generator</h5>
                    <p class="mb-3">Fill in the details and we write your clearance request for you, ready to send on natTrak, by CPDLC or by voice.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.oceanic-clearance') }}">Open the generator</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">Position Report generator</h5>
                    <p class="mb-3">Work out and format your oceanic position reports.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.position-report') }}">Open the generator</a>
                </div>
            </div>
        </div>
    </div>
    <p class="text-muted">More guides will be added here. Missing something? Tell us on our <a href="https://discord.gg/MvPVAHP">Discord</a>.</p>
</div>
@endsection
