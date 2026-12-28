<?php

use App\Models\News;
use App\Models\User;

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
