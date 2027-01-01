<p>Hi all,</p>

<p>These are the applications for Make a Mark Brussels {{ $update->editionYear }}, from {{ $update->period() }}.</p>

@foreach ($update->figures as $figure)
    <p><strong>{{ $figure['label'] }}</strong><br>
        {{ $figure['new'] }} new (previous week {{ $figure['previous'] }}), {{ $figure['total'] }} in total</p>
@endforeach

<p><a href="{{ url('/admin') }}">See the applications in the admin</a></p>

<p>The same email address counts once per group.</p>
