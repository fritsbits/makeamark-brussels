<p>Hi {{ $applicantName }},</p>

<p>We’ve received your {{ \App\Support\Audiences::find($audience)->noun }} application for Make a Mark Brussels {{ $editionYear }}.</p>

<p>The organising team will review it. We’ll be in touch about the next steps.</p>

<p>Applying does not guarantee a place.</p>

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

<p>Thank you,<br>The Make a Mark Brussels team</p>
