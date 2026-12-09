@php
    /** @var \App\Models\FormSubmission $submission */
@endphp
<div class="cp-submission">
    <dl class="cp-submission-answers">
        @foreach ($submission->fields as $field)
            <div>
                <dt>{{ $field['label'] }}</dt>
                <dd>{{ $submission->answer($field['key']) !== '' ? $submission->answer($field['key']) : '—' }}</dd>
            </div>
        @endforeach
    </dl>

    <ul class="cp-submission-meta">
        @if ($submission->page_url)
            <li>Sent from {{ $submission->page_url }}</li>
        @endif
        @if ($submission->consented_at)
            <li>Consent given {{ $submission->consented_at->toDayDateTimeString() }}: “{{ $submission->consent_text }}”</li>
        @endif
        <li>
            Email:
            @switch($submission->notification_status)
                @case('sent') sent @break
                @case('failed') failed ({{ $submission->notification_error }}) @break
                @case('pending') queued @break
                @default not set up for this form
            @endswitch
        </li>
        <li>Form version {{ $submission->form_version }}</li>
    </ul>
</div>
