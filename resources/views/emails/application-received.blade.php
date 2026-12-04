<p>Hi {{ $applicantName }},</p>

<p>{{ $confirmation->saved }}</p>

@foreach ($confirmation->next as $paragraph)
    <p>{{ $paragraph }}</p>
@endforeach

<p><strong>Save the date</strong><br>
    {{ $calendar->title }}<br>
    {{ $calendar->dateLabel }}<br>
    {{ $calendar->location }}<br>
    Save an all-day placeholder. Schedule to follow.
</p>
<p>
    @foreach ($calendar->links() as $label => $href)
        <a href="{{ $href }}">{{ $label }}</a>@unless ($loop->last) · @endunless
    @endforeach
</p>

<p>Questions? Email <a href="mailto:{{ $confirmation->email }}">{{ $confirmation->email }}</a> or call {{ $confirmation->phoneContact }} <a href="{{ $confirmation->phoneHref() }}">{{ $confirmation->phone }}</a></p>

<p>{{ $confirmation->signoff ?? 'The Make a Mark Brussels team' }}</p>
