@extends('pilots.layout')
@section('pilot-content')
<div class="container py-4">
    <div class="alert bg-czqo-blue-light">
        <h4 class="font-weight-bold mb-2">First time crossing the Atlantic?</h4>
        <p class="mb-3">Watch our 12 minute guide to oceanic for pilots: what the NAT is, who controls it, random routes, requesting your clearance, first contact and SELCAL.</p>
        <a class="btn btn-primary" href="{{ route('pilots.new-to-the-nat') }}">Watch the guide</a>
    </div>
    <div class="alert bg-czqo-blue-light">
        <h4 class="font-weight-bold mb-2">Short guides</h4>
        <p class="mb-3">Quick answers with a short video: why you can hear other aircraft's SELCAL tones, and more.</p>
        <a class="btn btn-primary" href="{{ route('pilots.guides') }}">See the guides</a>
    </div>
    <p class="text-muted">Or select a tool from the left.</p>
</div>
@endsection
