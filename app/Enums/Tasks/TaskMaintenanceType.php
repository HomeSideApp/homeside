<?php

namespace App\Enums\Tasks;

/**
 * Maintenance intervention type.
 */
enum TaskMaintenanceType: string
{
    case Preventive = 'preventive';
    case Corrective = 'corrective';
    case TechnicalReview = 'technical_review';
    case InstallationImprovement = 'installation_improvement';
}
