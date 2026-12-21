@extends('layouts.primary')
@section('content')
<div class="container py-4">
    <div class="row">
        <div class="col-md-3">
            <ul class="list-unstyled w-100">
                <li class="w-100 my-3" style="border:none;">
                    <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                        <span style="font-size: 1em;" class="text-muted">START HERE</span>
                    </div>
                </li>
                <a class="myczqo-tab {{ request()->routeIs('pilots.new-to-the-nat') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.new-to-the-nat')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-play-circle fa-fw"></i>
                            <span style="font-size: 1.1em;">New to the NAT?</span>
                        </div>
                    </li>
                </a>
                <li class="w-100 my-3" style="border:none;">
                    <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                        <span style="font-size: 1em;" class="text-muted">SHORT GUIDES</span>
                    </div>
                </li>
                <a class="myczqo-tab {{ request()->routeIs('pilots.guides') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.guides')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-list fa-fw"></i>
                            <span style="font-size: 1.1em;">All guides</span>
                        </div>
                    </li>
                </a>
                <a class="myczqo-tab {{ request()->routeIs('pilots.guide-crossing') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.guide-crossing')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-route fa-fw"></i>
                            <span style="font-size: 1.1em;">Your ocean crossing</span>
                        </div>
                    </li>
                </a>
                <a class="myczqo-tab {{ request()->routeIs('pilots.guide-selcal') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.guide-selcal')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-headset fa-fw"></i>
                            <span style="font-size: 1.1em;">SELCAL tones</span>
                        </div>
                    </li>
                </a>
                <a class="myczqo-tab {{ request()->routeIs('pilots.guide-cpdlc') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.guide-cpdlc')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-satellite-dish fa-fw"></i>
                            <span style="font-size: 1.1em;">CPDLC logon</span>
                        </div>
                    </li>
                </a>
                <a class="myczqo-tab {{ request()->routeIs('pilots.guide-position-reports') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.guide-position-reports')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-map-marker-alt fa-fw"></i>
                            <span style="font-size: 1.1em;">Position reports</span>
                        </div>
                    </li>
                </a>
                <a class="myczqo-tab {{ request()->routeIs('pilots.guide-slop') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.guide-slop')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-arrows-alt-h fa-fw"></i>
                            <span style="font-size: 1.1em;">SLOP offsets</span>
                        </div>
                    </li>
                </a>
                <a class="myczqo-tab {{ request()->routeIs('pilots.guide-deviations') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.guide-deviations')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-cloud-showers-heavy fa-fw"></i>
                            <span style="font-size: 1.1em;">Deviations</span>
                        </div>
                    </li>
                </a>
                <li class="w-100 my-3" style="border:none;">
                    <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                        <span style="font-size: 1em;" class="text-muted">GENERATORS</span>
                    </div>
                </li>
                <a class="myczqo-tab {{ request()->routeIs('pilots.oceanic-clearance') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.oceanic-clearance')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-receipt fa-fw"></i>
                            <span style="font-size: 1.1em;">Oceanic Clearance</span>
                        </div>
                    </li>
                </a>
                <a class="myczqo-tab {{ request()->routeIs('pilots.position-report') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.position-report')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-map-marker-alt fa-fw"></i>
                            <span style="font-size: 1.1em;">Position Reports</span>
                        </div>
                    </li>
                </a>
                <li class="w-100 my-3" style="border:none;">
                    <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                        <span style="font-size: 1em;" class="text-muted">RESOURCES</span>
                    </div>
                </li>
                <a class="myczqo-tab no-click" data-myczqo-tab="none" href="https://knowledgebase.ganderoceanic.ca">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-book fa-fw"></i>
                            <span style="font-size: 1.1em;">CZQO Knowledge Base</span>
                        </div>
                    </li>
                </a>
                <li class="w-100 my-3" style="border:none;">
                    <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                        <span style="font-size: 1em;" class="text-muted">NAT TRACKS</span>
                    </div>
                </li>
                <a class="myczqo-tab {{ request()->routeIs('pilots.tracks') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.tracks')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-map fa-fw"></i>
                            <span style="font-size: 1.1em;">Current Tracks</span>
                        </div>
                    </li>
                </a>
                <a class="myczqo-tab {{ request()->routeIs('pilots.concorde-tracks') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('pilots.concorde-tracks')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-fighter-jet fa-fw"></i>
                            <span style="font-size: 1.1em;">Concorde Tracks</span>
                        </div>
                    </li>
                </a>
                <li class="w-100 my-3" style="border:none;">
                    <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                        <span style="font-size: 1em;" class="text-muted">OTHER</span>
                    </div>
                </li>
                <a class="myczqo-tab {{ request()->routeIs('map') ? 'active' : ''}} no-click" data-myczqo-tab="none" href="{{route('map')}}">
                    <li class="w-100">
                        <div class="d-flex h-100 flex-row justify-content-left align-items-center">
                            <i style="font-size: 1.6em; margin-right: 10px;" class="fas fa-map fa-fw"></i>
                            <span style="font-size: 1.1em;">Oceanic Map</span>
                        </div>
                    </li>
                </a>
            </ul>
        </div>
        <div class="col-md-9">
            @yield('pilot-content')
        </div>
    </div>
@endsection
