<?php

declare(strict_types=1);

namespace App\Domain\JobApplications;

/**
 * Any status may follow any other (ADR 0012); the order is for display only.
 */
enum ApplicationStatus: string
{
    case Preparing = 'preparing';
    case Applied = 'applied';
    case Interviewing = 'interviewing';
    case Offer = 'offer';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
}
