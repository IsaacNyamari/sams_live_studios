<h2 id="how-to-book">How to book</h2>
<p>Booking studio time at {{ config('site.name') }} is straightforward:</p>
<ol>
    <li>Contact us by phone, email or our <a href="{{ config('site.booking_url') }}" target="_blank" rel="noopener">online booking form</a> to check availability.</li>
    <li>Tell us your production type, duration, technical requirements and preferred date and time.</li>
    <li>Receive a confirmation email with your booking details and invoice.</li>
    <li>Pay the 50% deposit to secure your booking.</li>
    <li>Complete full payment before or on the day of your session.</li>
</ol>
<p>For urgent bookings (less than 48 hours’ notice), full payment is required at the time of booking.</p>

<h2 id="deposits">Deposits</h2>
<ul>
    <li><strong>Standard bookings:</strong> a 50% non-refundable deposit secures your session.</li>
    <li><strong>Corporate and institutional clients:</strong> the deposit may be waived with approved credit terms and a signed agreement.</li>
    <li><strong>Multiple sessions:</strong> for 3 or more sessions a 30% deposit is required, with the balance due on the first session date.</li>
    <li><strong>Payment methods:</strong> deposits can be paid by M-Pesa, bank transfer or credit/debit card. M-Pesa payments should include your booking reference number.</li>
</ul>

<h2 id="cancellations">Cancellations</h2>
<table>
    <thead>
        <tr><th>Notice period</th><th>Refund</th></tr>
    </thead>
    <tbody>
        <tr><td>More than 7 days</td><td>Full refund of deposit</td></tr>
        <tr><td>48 hours to 7 days</td><td>50% refund of deposit</td></tr>
        <tr><td>Less than 48 hours</td><td>No refund of deposit</td></tr>
        <tr><td>No-show / day of session</td><td>No refund; full session fee applies</td></tr>
    </tbody>
</table>
<p>Refunds are processed within 5–7 business days to the original payment method.</p>

<h2 id="rescheduling">Rescheduling</h2>
<ul>
    <li><strong>Free rescheduling:</strong> with 48 hours’ notice or more, you may reschedule once at no additional cost.</li>
    <li><strong>Late rescheduling:</strong> less than 48 hours’ notice incurs a fee of 25% of the session cost.</li>
    <li><strong>Multiple reschedules:</strong> a second reschedule carries a 25% fee regardless of notice.</li>
    <li><strong>Availability:</strong> rescheduled sessions depend on studio availability.</li>
</ul>

<h2 id="session-duration-and-overtime">Session duration and overtime</h2>
<ul>
    <li><strong>Minimum booking:</strong> 2 hours for standard sessions and 4 hours for live production bookings.</li>
    <li><strong>Setup and breakdown:</strong> included in your booked time, so please arrive promptly.</li>
    <li><strong>Overtime:</strong> charged at 1.5× the standard hourly rate, billed in 30-minute increments.</li>
    <li><strong>Late start:</strong> sessions that start late because of client delay still end at the scheduled time unless additional time is purchased.</li>
</ul>

<h2 id="technical-requirements">Technical requirements</h2>
<p>To make sure your session runs smoothly, please send us the following at least 72 hours before your booking:</p>
<ul>
    <li>Technical specifications and equipment needs.</li>
    <li>Number of participants or talent.</li>
    <li>Any special requirements (instruments, props, set design).</li>
    <li>Audio or video playback files, if applicable.</li>
    <li>Streaming destinations (YouTube, Facebook, etc.).</li>
</ul>
<p>We will confirm the availability of requested equipment and provide technical advice as needed.</p>

<h2 id="studio-amenities">Studio amenities</h2>
<ul>
    <li>High-speed Wi-Fi</li>
    <li>Climate-controlled studios</li>
    <li>Comfortable client lounge</li>
    <li>Parking</li>
    <li>Coffee and refreshments</li>
    <li>On-site technical support</li>
</ul>

<h2 id="what-to-bring">What to bring</h2>
<ul>
    <li>Your content files (audio, video, presentations).</li>
    <li>Any instruments or personal equipment (must be approved in advance).</li>
    <li>External hard drives for file transfers.</li>
    <li>A list of attendees, for access and capacity purposes.</li>
    <li>Your booking confirmation email.</li>
</ul>

<h2 id="late-arrival-and-no-shows">Late arrival and no-shows</h2>
<p><strong>Late arrival:</strong> sessions begin at the scheduled time regardless of late arrival, and no time extension is guaranteed.</p>
<p><strong>No-show:</strong> if you do not arrive within 30 minutes of your scheduled start time without contacting us, the session is treated as cancelled and the full session fee is charged.</p>

<h2 id="booking-enquiries">Booking enquiries</h2>
<p>For all booking enquiries, call <a href="tel:{{ preg_replace('/\s+/', '', config('site.contact.phones')[0]) }}">{{ config('site.contact.phones')[0] }}</a> or email <a href="mailto:{{ config('site.contact.emails.booking') }}">{{ config('site.contact.emails.booking') }}</a>.</p>
<p>Office hours are Monday to Friday, 9:00 AM – 6:00 PM. Weekend bookings are available on request.</p>
<p>By confirming your booking, you confirm that you have read, understood and agree to this Booking Policy, our <a href="{{ route('legal.terms') }}" wire:navigate>Terms of Service</a> and our <a href="{{ route('legal.privacy') }}" wire:navigate>Privacy Policy</a>. All bookings are subject to studio availability and final confirmation by {{ config('site.name') }}.</p>
