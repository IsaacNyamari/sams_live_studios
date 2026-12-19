<?php

use App\Enums\BroadcastStatus;
use App\Models\LiveBroadcast;
use App\Models\LiveComment;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    config(['livestream.hook_token' => 'test-token', 'livestream.media_url' => 'https://media.test']);
    (new RolesAndPermissionsSeeder)->run();
});

test('the public status endpoint reports off air when nothing is streaming', function () {
    $this->getJson(route('livestream.status'))
        ->assertOk()
        ->assertJson(['state' => 'off', 'broadcast' => null]);
});

test('a broadcast gets a playback id and a stream key in the form playbackId-secret', function () {
    $broadcast = LiveBroadcast::factory()->create();

    expect($broadcast->playback_id)->toHaveLength(12)
        ->and($broadcast->stream_key)->toStartWith($broadcast->playback_id.'-');
});

test('a valid stream key marks the broadcast live and exposes the HLS playlist, not the key', function () {
    $broadcast = LiveBroadcast::factory()->create(['title' => 'Sunday service']);

    $this->post(route('livestream.hooks', ['event' => 'publish', 'token' => 'test-token']), ['name' => $broadcast->stream_key])->assertOk();

    $broadcast->refresh();
    expect($broadcast->status)->toBe(BroadcastStatus::Live)
        ->and($broadcast->started_at)->not->toBeNull();

    $response = $this->getJson(route('livestream.status'))->assertOk()->assertJson(['state' => 'live']);
    $playback = $response->json('broadcast.playback_url');

    expect($playback)->toEndWith('https://media.test/hls/'.$broadcast->playback_id.'-master.m3u8')
        ->and($playback)->not->toContain($broadcast->stream_key);
});

test('a wrong secret or unknown playback id is rejected', function () {
    $broadcast = LiveBroadcast::factory()->create();

    $this->post(route('livestream.hooks', ['event' => 'publish', 'token' => 'test-token']), ['name' => $broadcast->playback_id.'-wrongsecret'])->assertForbidden();
    $this->post(route('livestream.hooks', ['event' => 'publish', 'token' => 'test-token']), ['name' => 'zzzzzzzzzzzz-abcdefghijklmnopqrstuvwxyz0123'])->assertForbidden();
    $this->post(route('livestream.hooks', ['event' => 'publish', 'token' => 'test-token']), ['name' => 'not-a-key'])->assertForbidden();

    expect($broadcast->fresh()->status)->toBe(BroadcastStatus::Idle);
});

test('hooks are refused without the shared token', function () {
    $broadcast = LiveBroadcast::factory()->create();

    $this->post(route('livestream.hooks', ['event' => 'publish']), ['name' => $broadcast->stream_key])
        ->assertForbidden();
    $this->post(route('livestream.hooks', ['event' => 'publish', 'token' => 'guessed']), ['name' => $broadcast->stream_key])
        ->assertForbidden();

    expect($broadcast->fresh()->status)->toBe(BroadcastStatus::Idle);
});

test('hooks stay closed when no token is configured', function () {
    config(['livestream.hook_token' => null]);
    $broadcast = LiveBroadcast::factory()->create();

    $this->post(route('livestream.hooks', ['event' => 'publish', 'token' => '']), ['name' => $broadcast->stream_key])
        ->assertForbidden();
});

test('the glimpse is recorded by the relay and linked from the status on the media server', function () {
    $broadcast = LiveBroadcast::factory()->ended()->create(['youtube_url' => 'https://www.youtube.com/watch?v=abc']);

    $this->post(route('livestream.hooks', ['event' => 'glimpse', 'token' => 'test-token']), ['playback' => $broadcast->playback_id])->assertOk();

    expect($broadcast->fresh()->glimpse_path)->toBe($broadcast->playback_id.'.mp4');

    $this->getJson(route('livestream.status'))
        ->assertOk()
        ->assertJson(['state' => 'ended'])
        ->assertJsonPath('broadcast.youtube_url', 'https://www.youtube.com/watch?v=abc')
        ->assertJsonPath('broadcast.glimpse_url', 'https://media.test/glimpses/'.$broadcast->playback_id.'.mp4');
});

test('viewers can comment only while on air, and the honeypot blocks bots', function () {
    $broadcast = LiveBroadcast::factory()->create();

    $this->postJson(route('livestream.comments.store'), ['name' => 'Amina', 'body' => 'Hello'])
        ->assertStatus(422);

    $broadcast->forceFill(['status' => BroadcastStatus::Live, 'started_at' => now()])->save();

    $this->postJson(route('livestream.comments.store'), ['name' => 'Amina', 'body' => 'Great set!'])
        ->assertCreated()
        ->assertJsonPath('comment.body', 'Great set!');

    $this->postJson(route('livestream.comments.store'), ['name' => 'Bot', 'body' => 'Spam', 'website' => 'http://spam.test'])
        ->assertStatus(422);

    $this->postJson(route('livestream.comments.store'), ['name' => 'Tags', 'body' => '<b>bold</b> text'])
        ->assertCreated()
        ->assertJsonPath('comment.body', 'bold text');

    $first = LiveComment::query()->orderBy('id')->first();
    $this->getJson(route('livestream.comments', ['after' => $first->id]))
        ->assertOk()
        ->assertJsonCount(1, 'comments')
        ->assertJsonPath('comments.0.body', 'bold text');
});

test('only staff with livestream.manage can open the dashboard', function () {
    $editor = User::factory()->create()->assignRole('editor');
    $admin = User::factory()->create()->assignRole('admin');

    Livewire::actingAs($editor)->test('pages::admin.livestream.index')->assertForbidden();
    Livewire::actingAs($admin)->test('pages::admin.livestream.index')->assertOk();
});

test('staff create a broadcast on the dashboard and see its stream key once, plus the server URL', function () {
    $admin = User::factory()->create()->assignRole('admin');

    Livewire::actingAs($admin)->test('pages::admin.livestream.index')
        ->set('title', 'Community concert')
        ->set('youtube_url', 'https://www.youtube.com/watch?v=xyz')
        ->call('create')
        ->assertHasNoErrors();

    $broadcast = LiveBroadcast::query()->sole();
    expect($broadcast->title)->toBe('Community concert')
        ->and($broadcast->status)->toBe(BroadcastStatus::Idle)
        ->and($broadcast->created_by)->toBe($admin->id);

    Livewire::actingAs($admin)->test('pages::admin.livestream.index')
        ->assertSee('Community concert')
        ->assertSee(config('livestream.rtmp_url'));
});

test('a new broadcast cannot be created while another is waiting or on air', function () {
    $admin = User::factory()->create()->assignRole('admin');
    LiveBroadcast::factory()->create();

    Livewire::actingAs($admin)->test('pages::admin.livestream.index')
        ->set('title', 'Second')
        ->call('create');

    expect(LiveBroadcast::count())->toBe(1);
});

test('regenerating the key invalidates the old one', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $broadcast = LiveBroadcast::factory()->create();
    $oldKey = $broadcast->stream_key;

    Livewire::actingAs($admin)->test('pages::admin.livestream.index')->call('regenerateKey');

    expect($broadcast->fresh()->stream_key)->not->toBe($oldKey);
    $this->post(route('livestream.hooks', ['event' => 'publish', 'token' => 'test-token']), ['name' => $oldKey])->assertForbidden();
});

test('a key cannot be changed while the stream is on air', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $broadcast = LiveBroadcast::factory()->live()->create();
    $key = $broadcast->stream_key;

    Livewire::actingAs($admin)->test('pages::admin.livestream.index')->call('regenerateKey');

    expect($broadcast->fresh()->stream_key)->toBe($key);
});

test('ending the stream drops the publisher and marks the broadcast ended', function () {
    Http::fake(['media.test/control/drop/publisher*' => Http::response('<status>ok</status>', 200)]);
    $admin = User::factory()->create()->assignRole('admin');
    $broadcast = LiveBroadcast::factory()->live()->create();
    LiveComment::factory()->create(['live_broadcast_id' => $broadcast->id]);

    Livewire::actingAs($admin)->test('pages::admin.livestream.index')->call('endStream');

    Http::assertSent(fn ($request) => $request->hasHeader('X-Livestream-Token', 'test-token')
        && str_contains($request->url(), '/control/drop/publisher')
        && ! str_contains($request->url(), 'test-token'));
    expect($broadcast->fresh()->hasEnded())->toBeTrue()
        ->and($broadcast->comments()->count())->toBe(0);
});

test('a stream stays on air when the media server cannot drop it', function () {
    Http::fake(['media.test/control/drop/publisher*' => Http::response('forbidden', 403)]);
    $admin = User::factory()->create()->assignRole('admin');
    $broadcast = LiveBroadcast::factory()->live()->create();

    Livewire::actingAs($admin)->test('pages::admin.livestream.index')->call('endStream');

    expect($broadcast->fresh()->isLive())->toBeTrue();
});
