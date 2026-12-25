<?php

namespace App\Enums;

enum UserRole: string
{
    case Organizer = 'organizer';
    case Holder = 'holder';
    case Staff = 'staff';
}
