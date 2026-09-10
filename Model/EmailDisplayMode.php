<?php

declare(strict_types=1);

namespace RunAsRoot\EuWarranty\Model;

/**
 * How the Warranty Notice is included in the order confirmation email, when
 * Email > Enabled is turned on.
 */
enum EmailDisplayMode: string
{
    case HTML = 'html';
    case PDF = 'pdf';
}
