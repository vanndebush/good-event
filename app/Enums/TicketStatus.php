<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Available = 'available';
    case Active = 'active';
    case TransferPending = 'transfer_pending';
    case Used = 'used';
}
