<?php

namespace App\Support;

final class DashboardActivityType
{
    public const NEW_INSTITUTE_REGISTERED = 'new_institute_registered';

    public const REGISTRATION_FORM_COMPLETE = 'registration_form_complete';

    public const FEE_CLASS_A_FULLY_PAID = 'fee_class_a_fully_paid';

    public const FEE_CLASS_B_FULLY_PAID = 'fee_class_b_fully_paid';

    public const ALL_VISIT_INVITATIONS_DECLINED = 'all_visit_invitations_declined';

    public const VISIT_RECOMMENDATIONS_SUBMITTED = 'visit_recommendations_submitted';

    public const APPLICATION_VERIFIED_BY_QAB = 'application_verified_by_qab';
}
