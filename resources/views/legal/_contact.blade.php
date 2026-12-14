<p>
    <strong>{{ config('site.name') }}</strong><br>
    {{ config('site.contact.address') }}<br>
    Email: <a href="mailto:{{ config('site.contact.emails.general') }}">{{ config('site.contact.emails.general') }}</a><br>
    Phone: <a href="tel:{{ preg_replace('/\s+/', '', config('site.contact.phones')[0]) }}">{{ config('site.contact.phones')[0] }}</a>
</p>
