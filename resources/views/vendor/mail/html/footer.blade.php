@props([])
<tr>
<td>
<table class="footer" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="content-cell" align="center">
{{ Illuminate\Mail\Markdown::parse($slot) }}
<p>
Utawala, Nairobi, Kenya<br>
<a href="tel:{{ str_replace(' ', '', config('site.contact.phones')[0] ?? '') }}">{{ config('site.contact.phones')[0] ?? '' }}</a>
&nbsp;·&nbsp;
<a href="mailto:{{ config('site.contact.inbox') }}">{{ config('site.contact.inbox') }}</a>
</p>
</td>
</tr>
</table>
</td>
</tr>
