<?php

use App\Models\News;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->writer = User::factory()->create();

    $make = fn (string $title, $date) => News::create([
        'user_id' => $this->writer->id,
        'title' => $title,
        'content' => 'Text of '.$title,
        'published_at' => $date,
    ]);

    $this->old = $make('Old news', now()->subDay());
    $this->future = $make('Future news', now()->addMonth());
});

test('a visitor only sees published news', function () {
    $this->get('/news')->assertOk()->assertSee('Old news')->assertDontSee('Future news');
    $this->get('/news?search=Future')->assertOk()->assertDontSee('Text of Future news');
    $this->get('/')->assertOk()->assertDontSee('Future news');

    $this->get(route('news.show', $this->old))->assertOk();
    $this->get(route('news.show', $this->future))->assertNotFound();
    $this->getJson(route('news.show', $this->future))->assertNotFound();
});

test('another user does not see future news', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/news')->assertDontSee('Future news');
    $this->get(route('news.show', $this->future))->assertNotFound();
});

test('the writer and the admin see future news', function () {
    foreach ([$this->writer, User::factory()->create(['is_admin' => true])] as $user) {
        $this->actingAs($user);

        $this->get('/news')->assertSee('Future news');
        $this->get(route('news.show', $this->future))->assertOk();
    }
});

test('news with the current Belgian time is visible immediately', function () {
    $this->travelTo(Carbon::parse('2026-12-28 17:30', 'Europe/Brussels'));

    $this->actingAs($this->writer)->post(route('news.store'), [
        'title' => 'News of today',
        'content' => 'Text',
        'published_at' => '2026-12-28T17:25',
    ]);
    $this->actingAs($this->writer)->post(route('news.store'), [
        'title' => 'News of tonight',
        'content' => 'Text',
        'published_at' => '2026-12-28T17:35',
    ]);
    auth()->logout();

    $this->get('/news')->assertSee('News of today')->assertDontSee('News of tonight');
});

test('a user cannot comment on news that he cannot see', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('news.comments.store', $this->future), ['body' => 'Hello'])->assertNotFound();
    $this->postJson(route('news.comments.store', $this->future), ['body' => 'Hello'])->assertNotFound();
    expect($this->future->comments()->count())->toBe(0);

    $this->post(route('news.comments.store', $this->old), ['body' => 'Hello'])->assertRedirect();
    expect($this->old->comments()->count())->toBe(1);
});

test('the writer can comment on his own future news', function () {
    $this->actingAs($this->writer)
        ->post(route('news.comments.store', $this->future), ['body' => 'Hello'])
        ->assertRedirect();

    expect($this->future->comments()->count())->toBe(1);
});
