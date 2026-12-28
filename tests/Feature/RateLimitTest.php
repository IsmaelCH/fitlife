<?php

use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('contact form allows 5 submissions per minute and rejects the 6th with 429', function () {
    Mail::fake();

    $payload = [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'subject' => 'Hello',
        'message' => 'Test message',
    ];

    for ($i = 0; $i < 5; $i++) {
        $this->post('/contact', $payload)->assertRedirect(route('contact.form'));
    }

    $this->post('/contact', $payload)->assertStatus(429);
});

test('news creation allows 5 submissions per minute and rejects the 6th with 429', function () {
    $user = User::factory()->create();

    $payload = [
        'title' => 'Test news',
        'content' => 'Test content',
    ];

    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)->post('/news', $payload)->assertRedirect();
    }

    $this->actingAs($user)->post('/news', $payload)->assertStatus(429);
});

test('contact and news rate limits use separate counters', function () {
    Mail::fake();

    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)->post('/contact', [
            'email' => 'test@example.com',
            'message' => 'Test message',
        ]);
    }

    $this->actingAs($user)->post('/contact', [
        'email' => 'test@example.com',
        'message' => 'Test message',
    ])->assertStatus(429);

    $this->actingAs($user)->post('/news', [
        'title' => 'Test news',
        'content' => 'Test content',
    ])->assertRedirect();
});
