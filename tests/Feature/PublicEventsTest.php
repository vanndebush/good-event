<?php

test('the guest home hides Explore Events while public event pages remain accessible', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSeeText('Explore Events');

    $this->get(route('events.index'))
        ->assertOk()
        ->assertSee('href="'.route('events.show', 'demo-acoustic-evening').'"', false);

    $this->get(route('events.show', 'demo-acoustic-evening'))
        ->assertOk()
        ->assertSeeText('Demo Acoustic Evening')
        ->assertSeeText('Log in to claim tickets.')
        ->assertDontSee('data-claim-form', false);
});

test('the public catalog combines location search with a category filter', function () {
    $this->get('/events?q=demo+city&category=music')
        ->assertOk()
        ->assertSeeText('Demo Acoustic Evening')
        ->assertDontSeeText('Demo Street Food Market');
});

test('the public catalog shows a reset action when no events match', function () {
    $this->get('/events?q=nonexistent-venue')
        ->assertOk()
        ->assertSeeText('No matching events found')
        ->assertSeeText('Show All Events');
});

test('published event details show the date and venue', function () {
    $this->get('/events/demo-acoustic-evening')
        ->assertOk()
        ->assertSeeText('Demo Acoustic Evening')
        ->assertSeeText('Jan 15, 2027')
        ->assertSeeText('Main Hall, Demo City');
});

test('unknown event details return a not found response', function () {
    $this->get('/events/unknown-event')->assertNotFound();
});
