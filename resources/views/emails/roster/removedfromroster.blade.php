@extends('layouts.email')

@section('to-line', 'Hi '. $user->fullName('F') . ',')

@section('message-content')
<p>You have been removed from the Gander Oceanic controller roster. You are no longer authorised to control any position within Gander Shanwick or New York Oceanic airspace.</p>
<p>
    If you believe this is an error, or you wish to control these positions in the future, please contact <a href="mailto:gary.thomas@vatsim.net">gary.thomas@vatsim.net</a>.
</p>
@endsection

@section('from-line')
Sent by Gander Oceanic OCA
@endsection

@section('footer-to-line', $user->fullName('FLC').' ('.$user->email.')')

@section('footer-reason-line')
your status with Gander Oceanic has changed.
@endsection
