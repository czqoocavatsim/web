@extends('layouts.primary')
@section('title', 'Support vNAAATS - ')
@section('description', 'vNAAATS is free. The servers cost about £20 a month, paid by Gary Thomas. If you would like to help with the cost, here is how.')
@section('content')
@php
    // Where donations are collected (the Ko-fi page). Leave empty until the page exists: the button is then hidden.
    $donateUrl = 'https://ko-fi.com/ganderoceanic';
    // About what £20 is in each currency. Exchange rates move, so these are rounded and shown as approximate.
    $monthly = [
        ['symbol' => '£', 'amount' => '20', 'name' => 'Pound sterling'],
        ['symbol' => '€', 'amount' => '24', 'name' => 'Euro'],
        ['symbol' => 'US$', 'amount' => '27', 'name' => 'US dollar'],
        ['symbol' => 'CA$', 'amount' => '37', 'name' => 'Canadian dollar'],
    ];
@endphp
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">Support vNAAATS</h1>
    <p class="text-muted">vNAAATS is free, and it always will be.</p>
    <hr>
    <p>vNAAATS is the Flight Data Display and EuroScope plugin used by oceanic controllers, including those at Gander Oceanic. Its servers (the shared flight data, CPDLC and Auto RCL) are looked after and paid for by Gary Thomas. They cost about <strong>£20 a month</strong>. In other currencies that is roughly:</p>
    <div class="row text-center mb-2">
        @foreach ($monthly as $m)
            <div class="col-6 col-md-3 mb-3">
                <div class="border rounded p-3 h-100">
                    <div class="display-5 font-weight-bold blue-text">{{ $m['symbol'] }}{{ $m['amount'] }}</div>
                    <div>{{ $m['name'] }}</div>
                    <div class="text-muted small">a month, about</div>
                </div>
            </div>
        @endforeach
    </div>
    <p class="text-muted small">Rounded, using recent exchange rates. The cost is paid in pounds, so the figures in other currencies change a little from month to month.</p>

    <h3 class="mt-4">Would you like to help?</h3>
    <p>If vNAAATS is useful to you, a donation towards the running costs is very welcome. It is completely voluntary. Nobody needs to give anything, and every feature stays open to every controller whether or not they donate.</p>
    <ul>
        <li>Give as much or as little as you like, once or every month.</li>
        <li>A donation does not buy anything and does not change what you can use.</li>
        <li>You can pay in your own currency, and your bank or card will do the conversion.</li>
    </ul>

    @if ($donateUrl)
        <p class="my-4"><a href="{{ $donateUrl }}" target="_blank" rel="noopener" class="btn btn-primary">Donate</a></p>
    @else
        <p class="my-4 p-3 border rounded">Donations are not open yet. Please check back soon.</p>
    @endif

    <h3>Other ways to help</h3>
    <p>Telling other controllers about vNAAATS, reporting problems and suggesting improvements help just as much. You can do that on <a href="https://github.com/garythms/vatsim-naaats-v2/issues">GitHub</a> or by emailing <a href="mailto:info@vnaaats.com">info@vnaaats.com</a>. More about the tool is at <a href="https://vnaaats.com">vnaaats.com</a>.</p>

    <p class="p-3 border rounded small"><strong>Donations go to Gary Thomas personally, to help pay for the vNAAATS servers.</strong> They do not go to VATSIM, to Gander Oceanic or to any VATSIM division, and neither VATSIM nor Gander Oceanic runs, owns or endorses vNAAATS. It is an independent community project for flight simulation only.</p>
</div>
@endsection
