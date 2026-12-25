<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\EventService;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $demoPassword = config('ticketing.demo_password');

        if (! is_string($demoPassword) || $demoPassword === '') {
            throw new RuntimeException('DEMO_PASSWORD is not configured.');
        }

        $organizer = User::create([
            'name' => 'Demo Organizer',
            'email' => 'org@goodevent.demo',
            'password' => $demoPassword,
            'role' => UserRole::Organizer,
        ]);

        User::create([
            'name' => 'Demo Holder A',
            'email' => 'holder1@goodevent.demo',
            'password' => $demoPassword,
            'role' => UserRole::Holder,
        ]);

        User::create([
            'name' => 'Demo Holder B',
            'email' => 'holder2@goodevent.demo',
            'password' => $demoPassword,
            'role' => UserRole::Holder,
        ]);

        User::create([
            'name' => 'Demo Staff',
            'email' => 'staff@goodevent.demo',
            'password' => $demoPassword,
            'role' => UserRole::Staff,
        ]);

        $eventService = app(EventService::class);
        $startsAt = now('UTC')->addDays(30);

        $eventService->createEvent([
            'organizer_id' => $organizer->id,
            'title' => 'Demo Acoustic Evening',
            'description' => 'A sample event for testing ticketing.',
            'venue' => 'GoodEvent Hall',
            'starts_at' => $startsAt,
            'capacity' => 50,
        ]);

        $eventService->createEvent([
            'organizer_id' => $organizer->id,
            'title' => 'Demo Community Gathering',
            'description' => 'A second sample event for testing ticketing.',
            'venue' => 'Community Center',
            'starts_at' => $startsAt->addDays(7),
            'capacity' => 30,
        ]);
    }
}
