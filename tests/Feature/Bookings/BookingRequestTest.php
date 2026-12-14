<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingUpdated;
use App\Notifications\NewBookingRequest;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    fakeGoogle();
    RateLimiter::clear('booking-form:127.0.0.1');
});

function fillBookingForm(string $date = '', string $time = '10:00'): Testable
{
    [$day] = explode(' ', $date ?: studioDay(5));

    return Livewire::test('pages::bookings.create')
        ->set('name', 'Jane Wanjiku')
        ->set('email', 'jane@example.com')
        ->set('phone', '+254 700 000 000')
        ->set('service', 'podcast')
        ->set('date', $day)
        ->set('time', $time)
        ->set('hours', '3')
        ->set('notes', 'Two-person podcast, four episodes.');
}

test('the booking page renders for guests', function () {
    $this->get(route('bookings.create'))->assertOk()->assertSee('Request a session');
});

test('a guest can request a session', function () {
    $component = fillBookingForm(studioDay(5))->call('book')->assertHasNoErrors();

    $booking = Booking::sole();
    $component->assertSet('reference', $booking->reference)->assertSee($booking->reference);

    expect($booking->status)->toBe(BookingStatus::Pending)
        ->and($booking->user_id)->toBeNull()
        ->and($booking->localStart()->format('H:i'))->toBe('10:00')
        ->and($booking->durationHours())->toBe(3.0)
        ->and($booking->starts_at->getTimezone()->getName())->toBe('UTC')
        ->and($booking->reference)->toMatch('/^SLS-[A-Z2-9]{6}$/');

    Notification::assertSentOnDemand(NewBookingRequest::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === config('site.contact.inbox'));
    Notification::assertSentOnDemand(BookingUpdated::class, fn (BookingUpdated $n) => $n->event === 'requested');

    // Pending requests never reach Google Calendar.
    Http::assertNothingSent();
});

test('requests need enough notice and valid details', function () {
    fillBookingForm(studioDay(0, '00:00'))->set('time', now(config('bookings.timezone'))->addHour()->format('H:i'))
        ->call('book')->assertHasErrors('date');

    Livewire::test('pages::bookings.create')->call('book')
        ->assertHasErrors(['name' => 'required', 'email' => 'required', 'phone' => 'required', 'service' => 'required']);

    expect(Booking::count())->toBe(0);
});

test('a request cannot overlap a confirmed session', function () {
    Booking::factory()->confirmed()->at(studioDay(5, '09:00'), 2)->create();

    fillBookingForm(studioDay(5), '10:00')->call('book')->assertHasErrors('slot');
    fillBookingForm(studioDay(5), '11:00')->call('book')->assertHasNoErrors();

    expect(Booking::count())->toBe(2);
});

test('the honeypot silently drops bot submissions', function () {
    fillBookingForm()->set('website', 'spam.example')->call('book')->assertHasNoErrors();

    expect(Booking::count())->toBe(0);
});

test('signed in customers have their bookings linked and listed', function () {
    $customer = User::factory()->create(['name' => 'Jane Wanjiku', 'email' => 'jane@example.com']);
    $this->actingAs($customer);

    Livewire::test('pages::bookings.create')->assertSet('email', 'jane@example.com');
    fillBookingForm()->call('book')->assertHasNoErrors();

    expect(Booking::sole()->user_id)->toBe($customer->id);

    $this->get(route('bookings.mine'))->assertOk()->assertSee('Podcast Recording')->assertSee(Booking::sole()->reference);
    $this->get(route('dashboard'))->assertOk()->assertSee('Your upcoming sessions')->assertSee('Podcast Recording');
});

test('customers only see their own bookings', function () {
    $mine = Booking::factory()->for($customer = User::factory()->create())->create();
    $theirs = Booking::factory()->for(User::factory()->create())->create();

    $this->actingAs($customer)->get(route('bookings.mine'))
        ->assertSee($mine->reference)->assertDontSee($theirs->reference);

    Livewire::actingAs($customer)->test('pages::bookings.mine')->call('withdraw', $theirs->id)->assertNotFound();
    expect($theirs->fresh()->status)->toBe(BookingStatus::Pending);
});

test('bookings made with an email are claimed once that email is verified', function () {
    $booking = Booking::factory()->create(['email' => 'jane@example.com']);
    $customer = User::factory()->unverified()->create(['email' => 'jane@example.com']);

    $this->actingAs($customer)->get(route('bookings.mine'))->assertRedirect(route('verification.notice'));
    expect($booking->fresh()->user_id)->toBeNull();

    $customer->markEmailAsVerified();
    event(new Verified($customer));

    expect($booking->fresh()->user_id)->toBe($customer->id);
});

test('customers can withdraw a pending request but not a confirmed one', function () {
    $customer = User::factory()->create();
    $pending = Booking::factory()->for($customer)->create();
    $confirmed = Booking::factory()->for($customer)->confirmed()->create();

    Livewire::actingAs($customer)->test('pages::bookings.mine')
        ->call('withdraw', $pending->id)->assertHasNoErrors()
        ->call('withdraw', $confirmed->id)->assertForbidden();

    expect($pending->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($confirmed->fresh()->status)->toBe(BookingStatus::Confirmed);

    Notification::assertSentOnDemand(BookingUpdated::class, fn (BookingUpdated $n) => $n->event === 'withdrawn');
});

test('guests must sign in to see bookings', function () {
    $this->get(route('bookings.mine'))->assertRedirect(route('login'));
});
