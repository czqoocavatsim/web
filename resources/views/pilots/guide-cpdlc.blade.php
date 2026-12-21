@extends('pilots.layout')
@section('title', 'CPDLC logon on the NAT - ')
@section('description', 'How to log on to CPDLC for oceanic airspace on VATSIM: voice first, then the right logon code.')
@section('pilot-content')
<div class="container py-4">
    <h1 class="font-weight-bold blue-text">CPDLC logon on the NAT</h1>
    <p class="text-muted">Voice first, then the right logon code, then use it as normal.</p>

    <div class="alert bg-czqo-blue-light"><strong>The short answer:</strong> CPDLC does not replace first voice contact. Call the oceanic controller by voice first, do a SELCAL check, and log on to CPDLC after that. Controllers expect voice contact before they accept a logon.</div>

    @include('pilots.partials.guide-video', ['file' => 'cpdlc-logon-explained', 'title' => 'How do I log on to CPDLC?'])

    <h4 class="blue-text mt-4">What you need</h4>
    <ul>
        <li>A <a href="https://hoppie.nl/acars/system/register.html" target="_blank" rel="noopener">Hoppie ACARS account</a>. Your logon code is emailed to you.</li>
        <li>An aircraft or pilot client that supports CPDLC over Hoppie ACARS, with your logon code in its ACARS settings.</li>
        <li>A SELCAL code and your usual voice setup.</li>
    </ul>

    <h4 class="blue-text mt-4">Which logon code to use</h4>
    <table class="table table-sm">
        <thead><tr><th>Controller</th><th>Logon code</th></tr></thead>
        <tbody>
            <tr><td>NAT_FSS (NAT Bandbox)</td><td><code>NATX</code></td></tr>
            <tr><td>CZQO_CTR (Gander)</td><td><code>CZQX</code></td></tr>
            <tr><td>EGGX_CTR (Shanwick)</td><td><code>EGGX</code></td></tr>
        </tbody>
    </table>

    <h4 class="blue-text mt-4">Step by step</h4>
    <ol>
        <li><strong>Check in by voice</strong> before you enter their airspace. Ask for a SELCAL check and say you are CPDLC capable.</li>
        <li><strong>Log on</strong> to the code above. The real-world guidance is 10 to 25 minutes before oceanic entry.</li>
        <li><strong>Use CPDLC as normal.</strong> Answer uplinks with WILCO, UNABLE or ROGER as the message requires.</li>
        <li><strong>Keep your HF or SELCAL watch.</strong> If something does not make sense, or messages stop arriving, call on the radio.</li>
        <li><strong>Leaving oceanic airspace:</strong> answer the controller's message before you change frequency.</li>
    </ol>

    <h4 class="blue-text mt-4">Requesting your clearance by CPDLC</h4>
    <p>Only do this if the controller's details field says <em>Oceanic Clearance via CPDLC available</em> or <em>via nattrak.vatsim.net</em>. If it says neither, ask for your clearance by voice.</p>

    <h4 class="blue-text mt-4">If CPDLC stops working</h4>
    <p>Go back to voice and tell the radio station.</p>

    <p class="mt-4">
        <a class="btn btn-primary" href="{{ route('pilots.oceanic-clearance') }}">Oceanic Clearance generator</a>
        <a class="btn btn-outline-primary" href="{{ route('pilots.guide-selcal') }}">SELCAL guide</a>
        <a class="btn btn-outline-primary" href="{{ route('pilots.guides') }}">All guides</a>
    </p>
    <p class="small text-muted">Full version in the <a href="https://knowledgebase.ganderoceanic.ca/pilots/cpdlc/">Knowledge Base</a>.</p>
</div>
@endsection
