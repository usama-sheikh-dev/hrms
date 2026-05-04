<?php

namespace App\Support;

use App\Mail\InstituteRegistrationNotificationMail;
use App\Services\InstituteRegistrationNotificationService;

/**
 * Canonical {@see email_activity_logs.email_type} values for reporting and filters.
 */
final class EmailActivityType
{
    public const OTP_VERIFY = 'otp_verify';

    public const NEW_INSTITUTE = 'new_institute';

    public const APPLICATION_SUBMITTED = 'application_submitted';

    public const FEE_CLASS_A = 'fee_class_a';

    public const FEE_CLASS_B = 'fee_class_b';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const RECOMMENDED = 'recommended';

    public const NOT_RECOMMENDED = 'not_recommended';

    /** Evaluator invitation when a visit is in auto-assign / invitation flow ({@see VisitInvitationMail}). */
    public const VISIT_INVITATION = 'visit_invitation';

    /** 14-step reminder template from Email Management (bulk reminder). */
    public const STEP_14_REMINDER = '14_step_reminder';

    /** Custom / ad-hoc body from Email Management (non-reminder bulk). */
    public const EMAIL_MANAGEMENT_CUSTOM = 'email_management_custom';

    /** Visit / system mails not mapped to a registration notification type. */
    public const OTHER = 'other';

    /** Post-visit recommendations sent to institute ({@see VisitRecommendationsSharedToInstituteMail}). */
    public const VISIT_RECOMMENDATIONS_SHARED = 'visit_recommendations_shared';

    /** Institute submitted recommendation responses ({@see VisitRecommendationsCompletedAdminMail}). */
    public const VISIT_RECOMMENDATIONS_COMPLETED = 'visit_recommendations_completed';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::OTP_VERIFY,
            self::NEW_INSTITUTE,
            self::APPLICATION_SUBMITTED,
            self::FEE_CLASS_A,
            self::FEE_CLASS_B,
            self::APPROVED,
            self::REJECTED,
            self::RECOMMENDED,
            self::NOT_RECOMMENDED,
            self::STEP_14_REMINDER,
            self::EMAIL_MANAGEMENT_CUSTOM,
            self::VISIT_INVITATION,
            self::VISIT_RECOMMENDATIONS_SHARED,
            self::VISIT_RECOMMENDATIONS_COMPLETED,
            self::OTHER,
        ];
    }

    public static function label(?string $type): string
    {
        if ($type === null || $type === '') {
            return 'Other';
        }

        return match ($type) {
            self::OTP_VERIFY => 'OTP verify',
            self::NEW_INSTITUTE => 'New institute',
            self::APPLICATION_SUBMITTED => 'Application submitted',
            self::FEE_CLASS_A => 'Fee (Class A)',
            self::FEE_CLASS_B => 'Fee (Class B)',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::RECOMMENDED => 'Recommended',
            self::NOT_RECOMMENDED => 'Not recommended',
            self::VISIT_INVITATION => 'Visit invitation',
            self::VISIT_RECOMMENDATIONS_SHARED => 'Visit recommendations (shared)',
            self::VISIT_RECOMMENDATIONS_COMPLETED => 'Visit recommendations (completed)',
            self::STEP_14_REMINDER => '14-step reminder',
            self::EMAIL_MANAGEMENT_CUSTOM => 'Email management (custom)',
            self::OTHER => 'Other',
            default => $type,
        };
    }

    public static function fromInstitutePurpose(string $purpose): string
    {
        return match ($purpose) {
            InstituteRegistrationNotificationService::PURPOSE_NEW_INSTITUTE_ADMIN => self::NEW_INSTITUTE,
            InstituteRegistrationNotificationService::PURPOSE_APPLICATION_SUBMITTED_ADMIN => self::APPLICATION_SUBMITTED,
            InstituteRegistrationNotificationService::PURPOSE_FEE_PAID_ADMIN => self::FEE_CLASS_A,
            InstituteRegistrationNotificationService::PURPOSE_INSTITUTE_APPROVED => self::APPROVED,
            InstituteRegistrationNotificationService::PURPOSE_INSTITUTE_REJECTED => self::REJECTED,
            InstituteRegistrationNotificationService::PURPOSE_INSTITUTE_RECOMMENDED => self::RECOMMENDED,
            InstituteRegistrationNotificationService::PURPOSE_INSTITUTE_NOT_RECOMMENDED => self::NOT_RECOMMENDED,
            default => self::OTHER,
        };
    }

    public static function forInstituteMail(InstituteRegistrationNotificationMail $mail): string
    {
        $explicit = $mail->activityEmailType ?? null;
        if ($explicit !== null && $explicit !== '') {
            return $explicit;
        }

        return self::fromInstitutePurpose($mail->emailPurpose);
    }
}
