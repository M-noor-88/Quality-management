<?php

declare(strict_types=1);

use App\Modules\Tenancy\Models\Lead;

/*
| Contact-us leads — a public submission from the marketing site lands in the super admin's Console
| inbox. Guests may submit (rate-limited + honeypot); only the super admin reads/handles them.
*/

it('accepts a public contact-us submission', function () {
    $this->post('http://localhost/leads', [
        'name' => 'Dana Prospect',
        'email' => 'dana@acme.example',
        'company' => 'Acme Foods',
        'message' => 'We run ISO 9001 and 22000 — can QMS fit our audit programme?',
    ])->assertRedirect();

    $lead = Lead::query()->first();
    expect($lead)->not->toBeNull()
        ->and($lead->name)->toBe('Dana Prospect')
        ->and($lead->company)->toBe('Acme Foods')
        ->and($lead->handled_at)->toBeNull();
});

it('validates required contact fields', function () {
    $this->from('http://localhost/')
        ->post('http://localhost/leads', ['name' => '', 'email' => 'not-an-email', 'message' => ''])
        ->assertSessionHasErrors(['name', 'email', 'message']);

    expect(Lead::query()->count())->toBe(0);
});

it('rejects a bot via the honeypot', function () {
    $this->post('http://localhost/leads', [
        'name' => 'Bot',
        'email' => 'bot@spam.example',
        'message' => 'buy now',
        'website' => 'http://spam.example', // honeypot — a human never fills this
    ])->assertSessionHasErrors('website');

    expect(Lead::query()->count())->toBe(0);
});

it('shows the inbox to a super admin, newest first with a new count', function () {
    Lead::query()->create(['name' => 'A', 'email' => 'a@x.example', 'message' => 'hi']);
    Lead::query()->create(['name' => 'B', 'email' => 'b@x.example', 'message' => 'hello', 'handled_at' => now()]);

    $this->actingAsPlatform($this->superAdmin())
        ->get('http://localhost/leads')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Platform/Leads/Index')
            ->has('leads', 2)
            ->where('newCount', 1));
});

it('forbids a consultant from the inbox', function () {
    Lead::query()->create(['name' => 'A', 'email' => 'a@x.example', 'message' => 'hi']);

    $this->actingAsPlatform($this->consultant())
        ->get('http://localhost/leads')
        ->assertForbidden();
});

it('redirects a guest away from the inbox', function () {
    $this->get('http://localhost/leads')->assertRedirect('/login');
});

it('marks a lead handled and reopens it (super admin)', function () {
    $lead = Lead::query()->create(['name' => 'A', 'email' => 'a@x.example', 'message' => 'hi']);
    $admin = $this->superAdmin();

    $this->actingAsPlatform($admin)
        ->patch("http://localhost/leads/{$lead->id}/handled")
        ->assertRedirect();
    $lead->refresh();
    expect($lead->handled_at)->not->toBeNull()
        ->and($lead->handled_by)->toBe($admin->id);

    // Toggling again reopens it.
    $this->actingAsPlatform($admin)->patch("http://localhost/leads/{$lead->id}/handled");
    expect($lead->refresh()->handled_at)->toBeNull();
});

it('forbids a consultant from handling a lead', function () {
    $lead = Lead::query()->create(['name' => 'A', 'email' => 'a@x.example', 'message' => 'hi']);

    $this->actingAsPlatform($this->consultant())
        ->patch("http://localhost/leads/{$lead->id}/handled")
        ->assertForbidden();

    expect($lead->refresh()->handled_at)->toBeNull();
});
