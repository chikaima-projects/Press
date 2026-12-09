{{-- New form submission email. Every answer is escaped: visitors wrote it. --}}
@php
    /** @var \App\Models\FormSubmission $submission */
@endphp
<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;">
        <p style="margin:0 0 4px;font-size:13px;color:#475569;">{{ $site }}</p>
        <h1 style="margin:0 0 16px;font-size:20px;">New {{ $submission->form_name }} submission</h1>

        <table role="presentation" style="width:100%;border-collapse:collapse;font-size:14px;">
            @foreach ($submission->fields as $field)
                <tr>
                    <th style="text-align:left;vertical-align:top;padding:8px 12px 8px 0;border-top:1px solid #e2e8f0;color:#475569;font-weight:600;width:35%;">{{ $field['label'] }}</th>
                    <td style="padding:8px 0;border-top:1px solid #e2e8f0;white-space:pre-wrap;">{{ $submission->answer($field['key']) !== '' ? $submission->answer($field['key']) : '—' }}</td>
                </tr>
            @endforeach
        </table>

        <p style="margin:16px 0 0;font-size:13px;color:#475569;">
            Sent {{ $submission->created_at?->toDayDateTimeString() }}@if ($submission->page_url) from {{ $submission->page_url }}@endif.
        </p>

        <p style="margin:20px 0 0;">
            <a href="{{ $url }}" style="display:inline-block;background:#7c3aed;color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:8px;font-weight:600;font-size:14px;">View in the admin</a>
        </p>
    </div>
</body>
</html>
