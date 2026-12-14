<x-mail::message>
# New website enquiry

**Name:** {{ $contactMessage->name }}<br>
**Email:** {{ $contactMessage->email }}<br>
**Phone:** {{ $contactMessage->phone ?: '—' }}<br>
**Production level:** {{ $contactMessage->enquiryLabel() }}

**Project description**

{{ $contactMessage->message }}

<x-mail::button :url="'mailto:'.$contactMessage->email">
Reply to {{ $contactMessage->name }}
</x-mail::button>

Sent from the contact form on {{ config('app.url') }}
</x-mail::message>
