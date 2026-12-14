<?php

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    RateLimiter::clear('contact-form:127.0.0.1');
});

function fillContactForm(): Testable
{
    return Livewire::test('pages::site.contact')
        ->set('name', 'Jane Wanjiku')
        ->set('email', 'jane@example.com')
        ->set('phone', '+254 700 000 000')
        ->set('enquiry', 'streaming')
        ->set('message', 'We need a three-camera livestream for our conference in March.');
}

test('a valid enquiry is stored and emailed to the studio', function () {
    fillContactForm()
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSet('name', '');

    $message = ContactMessage::sole();

    expect($message->email)->toBe('jane@example.com')
        ->and($message->enquiry_type)->toBe('streaming')
        ->and($message->enquiryLabel())->toBe('Streaming Services');

    Mail::assertSent(ContactMessageReceived::class, fn (ContactMessageReceived $mail) => $mail->hasTo(config('site.contact.inbox'))
        && $mail->hasReplyTo('jane@example.com'));
});

test('required fields are validated', function () {
    Livewire::test('pages::site.contact')
        ->call('send')
        ->assertHasErrors(['name' => 'required', 'email' => 'required', 'enquiry' => 'required', 'message' => 'required']);

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
});

test('invalid values are rejected', function () {
    fillContactForm()
        ->set('email', 'not-an-email')
        ->set('phone', 'call me maybe')
        ->set('enquiry', 'free-concert')
        ->set('message', 'short')
        ->call('send')
        ->assertHasErrors(['email', 'phone', 'enquiry', 'message']);
});

test('the production level can be preselected from the url', function () {
    Livewire::withQueryParams(['enquiry' => 'package-professional'])
        ->test('pages::site.contact')
        ->assertSet('enquiry', 'package-professional');

    Livewire::withQueryParams(['enquiry' => 'bogus'])
        ->test('pages::site.contact')
        ->assertSet('enquiry', '');
});

test('honeypot submissions are not stored', function () {
    fillContactForm()
        ->set('website', 'https://spam.example')
        ->call('send')
        ->assertSet('sent', true);

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
});

test('submissions are rate limited per visitor', function () {
    foreach (range(1, 3) as $attempt) {
        fillContactForm()->call('send')->assertHasNoErrors();
    }

    fillContactForm()->call('send')->assertHasErrors('form');

    expect(ContactMessage::count())->toBe(3);
});
