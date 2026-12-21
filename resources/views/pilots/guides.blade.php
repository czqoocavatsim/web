@extends('pilots.layout')
@section('title', 'Pilot guides - ')
@section('description', 'Short guides for pilots flying the North Atlantic on VATSIM: SELCAL, oceanic clearances, position reports and flying the NAT for the first time.')
@section('pilot-content')
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">Short guides for pilots</h1>
    <p class="text-muted">Quick answers to the questions pilots ask us most, each with a short video you can watch with captions.</p>
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <span class="badge badge-primary mb-2">New</span>
                    <h5 class="font-weight-bold">Why can I hear other aircraft's SELCAL tones?</h5>
                    <p class="mb-3">About 1&frac12; minutes. Why every pilot on the frequency hears every SELCAL call, how it works in the real world, and how your pilot client acts as the decoder.</p>
                    <a class="btn btn-primary" href="{{ route('pilots.guide-selcal') }}">Watch the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">Flying the NAT for the first time</h5>
                    <p class="mb-3">About 12 minutes. What the NAT is, who controls it, random routes, requesting your clearance, first contact and SELCAL.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.new-to-the-nat') }}">Watch the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">CPDLC logon</h5>
                    <p class="mb-3">Voice first, then the right logon code for Gander, Shanwick or NAT_FSS.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.guide-cpdlc') }}">Read the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">Position reports</h5>
                    <p class="mb-3">What goes in a NAT position report, with an example, and when ADS-B or ADS-C means you can skip it.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.guide-position-reports') }}">Read the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">SLOP offsets</h5>
                    <p class="mb-3">Why you may fly up to 2 NM right of your route, and the rules for doing it.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.guide-slop') }}">Read the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">Weather deviations and contingencies</h5>
                    <p class="mb-3">What to do when you need to deviate, cannot continue as cleared, or lose contact.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.guide-deviations') }}">Read the guide</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">Requesting your oceanic clearance</h5>
                    <p class="mb-3">Fill in the details and we write the request for you, ready to send on natTrak, by CPDLC or by voice.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.oceanic-clearance') }}">Oceanic Clearance generator</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100 z-depth-1">
                <div class="card-body">
                    <h5 class="font-weight-bold">Position reports</h5>
                    <p class="mb-3">Work out and format your oceanic position reports.</p>
                    <a class="btn btn-outline-primary" href="{{ route('pilots.position-report') }}">Position Report generator</a>
                </div>
            </div>
        </div>
    </div>
    <p class="text-muted">More guides will be added here. Missing something? Tell us on our <a href="https://discord.gg/MvPVAHP">Discord</a>.</p>
</div>
@endsection
