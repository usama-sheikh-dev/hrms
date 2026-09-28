<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Friendly labels for Livewire / Filament nested validation keys
 * so messages never show "data." or "trainingForm." prefixes.
 *
 * @phpstan-type AttributeMap array<string, string>
 */
final class HrmsValidationAttributes
{
    /**
     * @return AttributeMap
     */
    public static function all(): array
    {
        return array_merge(
            self::commonCatalogAttributes(),
            self::employeePersonalAttributes(),
            self::employeeModuleAttributes(),
        );
    }

    /**
     * @return AttributeMap
     */
    public static function commonCatalogAttributes(): array
    {
        return [
            'data.name' => __('Name'),
            'data.code' => __('Code'),
            'data.status' => __('Status'),
            'data.parentId' => __('Parent'),
            'data.officeScope' => __('Office type'),
            'data.cascadeWingId' => __('Wing'),
            'data.cascadeSectionId' => __('Section'),
            'data.employeeTypeId' => __('Employment type'),
            'data.employeeTypeCategory' => __('Employment type category'),
            'data.calculationBasis' => __('Calculation basis'),
            'data.payScaleGrade' => __('Pay scale grade'),
            'data.allowsTimeScale' => __('Allows time scale'),
            'data.timeScaleBps' => __('Time scale BPS'),
            'data.timeScaleDate' => __('Time scale date'),
            'data.employeeTitle' => __('Employee title'),
            'data.employeeId' => __('Employee'),
            'data.attendanceDate' => __('Attendance date'),
            'data.checkInTime' => __('Check-in time'),
            'data.checkOutTime' => __('Check-out time'),
            'data.attendanceTypeId' => __('Attendance type'),
            'data.checkInNote' => __('Check-in note'),
            'data.checkOutNote' => __('Check-out note'),
            'data.leaveTypeId' => __('Leave type'),
            'data.startDate' => __('Start date'),
            'data.endDate' => __('End date'),
            'data.reason' => __('Reason'),
            'data.lfpSubType' => __('LFP sub-type'),
            'data.lfpOtherDetail' => __('LFP detail'),
            'data.exPakistanPurpose' => __('Ex-Pakistan purpose'),
            'data.supportingDocument' => __('Supporting document'),
            'data.document_file' => __('Document file'),
        ];
    }

    /**
     * @return AttributeMap
     */
    public static function employeePersonalAttributes(): array
    {
        return [
            'data.fullName' => __('Full Name'),
            'data.empNumber' => __('File Number'),
            'data.fatherName' => __("Father's name"),
            'data.maritalStatus' => __('Marital status'),
            'data.spouseName' => __('Spouse Name'),
            'data.spouseInService' => __('Whether spouse is in-service'),
            'data.spouseDepartment' => __('Name of department with city'),
            'data.email' => __('Email Address (Personal)'),
            'data.officialEmail' => __('Email Address (Official)'),
            'data.phone' => __('Mobile Number'),
            'data.officePhone' => __('Office Phone No.'),
            'data.emergencyContactNumber' => __('Emergency contact number'),
            'data.emergencyContactName' => __('Emergency contact name'),
            'data.emergencyContactRelationship' => __('Relationship'),
            'data.dualNationality' => __('Dual Nationality'),
            'data.dualNationalityCountry' => __('Name of the Country'),
            'data.cnic' => __('CNIC No.'),
            'data.passportNo' => __('Passport No.'),
            'data.dateOfBirth' => __('Date of Birth'),
            'data.domicileProvinceId' => __('Domicile (Province)'),
            'data.domicileDistrictId' => __('Domicile (District)'),
            'data.placeOfBirth' => __('Place of Birth'),
            'data.gender' => __('Gender'),
            'data.bloodGroup' => __('Blood group'),
            'data.profilePhoto' => __('Profile photo'),
            'data.chronicDisease' => __('Chronic Disease'),
            'data.address' => __('Residential/Postal Address'),
            'data.permanentAddress' => __('Permanent Address'),
            'data.bankBranchName' => __('Bank / Branch Name'),
            'data.accountNumberIban' => __('Account Number (IBAN)'),
            'data.accountTitle' => __('Title of Account'),
            'data.employeeTypeId' => __('Type of Employment'),
            'data.projectId' => __('Project Name'),
            'data.designationId' => __('Designation'),
            'data.payScaleGrade' => __('Pay Scale Grade'),
            'data.joiningDate' => __('Joining Date'),
            'data.governmentServiceEntryDate' => __('Date of Entry into Government Service'),
            'data.dateOfRetirement' => __('Date of Superannuation / Retirement'),
            'data.quotaId' => __('Quota'),
            'data.previousDepartmentName' => __('Parent Office / Previous Department'),
            'data.previousDesignationWithBps' => __('Designation in parent / previous department'),
            'data.parentOfficePayScale' => __('Pay scale in parent office'),
            'data.occupationalGroupCtp' => __('Occupational Group & CTP (If any)'),
            'data.initialDeputationPeriodYears' => __('Initial deputation period (in years)'),
            'data.deputationCompletionDate' => __('Date of Completion of deputation period'),
            'data.firstTimePostingInNavttc' => __('Whether it is first time posting in NAVTTC?'),
            'data.deputationTermNumber' => __('If No (Term: 2nd, 3rd..)'),
            'data.deputationFileNo' => __('File No.'),
            'data.deputationExtensionYears' => __('Extension for further period of'),
            'data.deputationExtendedFrom' => __('Extended with effect from'),
            'data.deputationExpiryDate' => __('Date of Expiry of deputation period'),
            'data.initialContractPeriodMonths' => __('Initial contract period'),
            'data.contractScheme' => __('Contract scheme'),
        ];
    }

    /**
     * @return AttributeMap
     */
    public static function employeeModuleAttributes(): array
    {
        return [
            // Extension
            'extensionForm.deputationExtensionYears' => __('Extension period (years)'),
            'extensionForm.deputationExtendedFrom' => __('Extended from'),
            'extensionForm.deputationExpiryDate' => __('Date of Expiry'),
            'extensionForm.contractExtensionMonths' => __('Extension period (months)'),
            'extensionForm.contractExtendedFrom' => __('Extended from'),
            'extensionForm.contractExpiryDate' => __('Date of Expiry'),
            'extensionForm.resourcePersonTermDays' => __('Further term (days)'),
            'extensionForm.resourcePersonExtendedFrom' => __('Extended from'),
            'extensionForm.resourcePersonExpiryDate' => __('Date of Expiry'),
            'extensionForm.chargeType' => __('Type of Charge'),
            'extensionForm.chargeDesignationId' => __('Designation'),
            'extensionForm.chargePeriod' => __('Charge Period'),
            'extensionForm.chargePeriodFrom' => __('Period from'),
            'extensionForm.chargePeriodTo' => __('Period To'),
            'extensionForm.chargeDuration' => __('Duration'),

            // Posting
            'postingForm.employeeTypeId' => __('Type of Employment'),
            'postingForm.projectId' => __('Project'),
            'postingForm.designationId' => __('Designation'),
            'postingForm.officeScope' => __('Office Type / Place of Posting'),
            'postingForm.orgRegionalOfficeId' => __('Regional Office'),
            'postingForm.orgSubOfficeId' => __('Sub Office'),
            'postingForm.orgWingId' => __('Wing'),
            'postingForm.orgSectionId' => __('Section'),
            'postingForm.orgSubSection1Id' => __('Sub Section 1'),
            'postingForm.orgSubSection2Id' => __('Sub Section 2'),
            'postingForm.dateFrom' => __('Period From'),
            'postingForm.dateTo' => __('Period To'),
            'postingForm.duration' => __('Duration'),
            'postingForm.timeScaleEnabled' => __('Time scale'),
            'postingForm.timeScaleBps' => __('Time scale BPS'),
            'postingForm.timeScaleDate' => __('Time scale date'),
            'postingForm.remarks' => __('Description'),

            // Transfer
            'transferForm.fromOfficeScope' => __('From office type'),
            'transferForm.toOfficeScope' => __('To office type'),
            'transferForm.fromOrgHeadId' => __('From Head Office'),
            'transferForm.fromOrgRegionalOfficeId' => __('From Regional Office'),
            'transferForm.fromOrgSubOfficeId' => __('From Sub Office'),
            'transferForm.fromOrgWingId' => __('From Wing'),
            'transferForm.fromOrgSectionId' => __('From Section'),
            'transferForm.fromOrgSubSection1Id' => __('From Sub Section 1'),
            'transferForm.fromOrgSubSection2Id' => __('From Sub Section 2'),
            'transferForm.toOrgHeadId' => __('To Head Office'),
            'transferForm.toOrgRegionalOfficeId' => __('To Regional Office'),
            'transferForm.toOrgSubOfficeId' => __('To Sub Office'),
            'transferForm.toOrgWingId' => __('To placement'),
            'transferForm.toOrgSectionId' => __('To Section'),
            'transferForm.toOrgSubSection1Id' => __('To Sub Section 1'),
            'transferForm.toOrgSubSection2Id' => __('To Sub Section 2'),
            'transferForm.fromDesignationId' => __('From designation'),
            'transferForm.toDesignationId' => __('To designation'),
            'transferForm.orderNumber' => __('Order number'),
            'transferForm.orderDate' => __('Order date'),
            'transferForm.effectiveDate' => __('Effective date'),
            'transferForm.reason' => __('Reason'),
            'transferForm.status' => __('Status'),
            'transferForm.remarks' => __('Remarks'),

            // Service records
            'serviceRecordRows.*.sanctionedDesignation' => __('Designation'),
            'serviceRecordRows.*.workingAsDesignation' => __('Working as'),
            'serviceRecordRows.*.dateFrom' => __('From'),
            'serviceRecordRows.*.dateTo' => __('To'),

            // Disciplinary
            'disciplinaryForm.penaltyType' => __('Type of Penalty'),
            'disciplinaryForm.penalty' => __('Penalty'),
            'disciplinaryForm.dateOfPenalty' => __('Date of Penalty'),
            'disciplinaryForm.authority' => __('Authority'),
            'disciplinaryForm.remarks' => __('Remarks'),

            // Deputation
            'deputationForm.parentOffice' => __('Parent Office'),
            'deputationForm.parentOfficeDesignation' => __('Designation in parent office'),
            'deputationForm.parentOfficePayScale' => __('Pay scale in parent office'),
            'deputationForm.occupationalGroupCtp' => __('Occupational Group & CTP (if any)'),
            'deputationForm.dateOfEntryIntoGovtService' => __('Date of Entry into Government Service'),
            'deputationForm.dateOfSuperannuation' => __('Date of Superannuation / Retirement'),
            'deputationForm.initialDeputationPeriodYears' => __('Initial deputation period (in years)'),
            'deputationForm.dateOfJoiningInNavttc' => __('Date of joining in NAVTTC'),
            'deputationForm.dateOfCompletionOfDeputation' => __('Date of Completion of deputation period'),
            'deputationForm.deputationAgainstDesignationId' => __('Deputation against the post of'),
            'deputationForm.payScaleInNavttc' => __('Pay Scale in NAVTTC'),
            'deputationForm.firstTimePostingInNavttc' => __('Whether it is first time posting in NAVTTC?'),
            'deputationForm.deputationTermNumber' => __('If No (Term: 2nd, 3rd..)'),
            'deputationForm.deputationFileNo' => __('File No.'),
            'deputationForm.extensionFurtherPeriodYears' => __('Extension for further period of'),
            'deputationForm.extendedWithEffectFrom' => __('Extended with effect from'),
            'deputationForm.dateOfExpiryOfDeputation' => __('Date of Expiry of deputation period'),
            'deputationForm.fileNo' => __('File No.'),
            'deputationForm.remarks' => __('Remarks'),

            // Training
            'trainingForm.title' => __('Title'),
            'trainingForm.locationType' => __('Local / Foreign'),
            'trainingForm.organizedBy' => __('Organized by'),
            'trainingForm.countryCity' => __('Country / City Name'),
            'trainingForm.dateFrom' => __('From'),
            'trainingForm.dateTo' => __('To'),

            // Education
            'educationForm.qualificationId' => __('Qualification'),
            'educationForm.degreeName' => __('Degree name'),
            'educationForm.specialization' => __('Specialization'),
            'educationForm.technicalQualification' => __('Technical qualification'),

            // Death case
            'deathCaseForm.dateOfDeath' => __('Date of death'),
            'deathCaseForm.placeOfDeath' => __('Place of death'),
            'deathCaseForm.causeOfDeath' => __('Cause of death'),
            'deathCaseForm.deathCertificateNo' => __('Death certificate no.'),
            'deathCaseForm.intimationDate' => __('Intimation date'),
            'deathCaseForm.nextOfKinName' => __('Next of kin name'),
            'deathCaseForm.nextOfKinRelation' => __('Next of kin relation'),
            'deathCaseForm.nextOfKinContact' => __('Next of kin contact'),
            'deathCaseForm.remarks' => __('Remarks'),
            'deathCaseDocumentFile' => __('Death certificate document'),

            // House requisition
            'houseRequisitionForm.typeOfAccommodation' => __('Type of accommodation'),
            'houseRequisitionForm.remainingPeriodOfDeputationService' => __('Remaining period of deputation/service'),
            'houseRequisitionForm.accommodationAllottedBy' => __('Accommodation allotted by'),
            'houseRequisitionForm.allottedAccommodationAddress' => __('Allotted accommodation address'),
            'houseRequisitionForm.standardRentRatePerMonth' => __('Standard rent rate per month'),
            'houseRequisitionForm.paidFromDate' => __('Paid from'),
            'houseRequisitionForm.paidToDate' => __('Paid to'),
            'houseRequisitionForm.hiringType' => __('Hiring type'),
            'houseRequisitionForm.nameOfOwner' => __('Name of owner'),
            'houseRequisitionForm.hiredHouseAddress' => __('Hired house address'),
            'houseRequisitionForm.periodOfLeaseAgreementYears' => __('Period of lease agreement'),
            'houseRequisitionForm.startDateOfLeaseAgreement' => __('Start date of lease'),
            'houseRequisitionForm.endDateOfLeaseAgreement' => __('End date of lease'),
            'houseRequisitionForm.hiringRate' => __('Hiring rate'),
            'houseRequisitionForm.hiringPaidFromDate' => __('Hiring paid from'),
            'houseRequisitionForm.hiringPaidToDate' => __('Hiring paid to'),
            'houseRequisitionForm.amountPaidForThePeriod' => __('Amount paid for the period'),

            // Medical reimbursement
            'medicalReimbursementForm.reimbursementAmount' => __('Reimbursement amount'),
            'medicalReimbursementForm.dateOfSanction' => __('Date of sanction'),
            'medicalReimbursementForm.natureOfTreatment' => __('Nature of treatment'),

            // Family members
            'familyMembers.*.name' => __('Family member name'),
            'familyMembers.*.relationship' => __('Relationship'),
            'familyMembers.*.dateOfBirth' => __('Date of birth'),
            'familyMembers.*.cnic' => __('CNIC'),

            // Inactive employee
            'inactiveForm.reasonId' => __('Inactive reason'),
            'inactiveForm.reasonOther' => __('Other reason'),
            'inactiveForm.inactiveDate' => __('Inactive date'),

            // Employment type change
            'employmentTypeChangeForm.employeeTypeId' => __('Type of Employment'),
            'employmentTypeChangeForm.joiningDate' => __('Joining Date'),
            'employmentTypeChangeForm.designationId' => __('Designation'),
            'employmentTypeChangeForm.contractScheme' => __('Contract scheme'),
            'employmentTypeChangeForm.initialContractPeriodMonths' => __('Initial contract period'),
            'employmentTypeChangeForm.projectId' => __('Project'),
            'employmentTypeChangeForm.payScaleGrade' => __('Pay Scale Grade'),
            'employmentTypeChangeForm.resourcePersonTermDays' => __('Term (days)'),
            'employmentTypeChangeForm.governmentServiceEntryDate' => __('Date of Entry into Government Service'),
            'employmentTypeChangeForm.quotaId' => __('Quota'),
            'employmentTypeChangeForm.initialDeputationPeriodYears' => __('Initial deputation period'),
            'employmentTypeChangeForm.firstTimePostingInNavttc' => __('First time posting in NAVTTC'),
            'employmentTypeChangeForm.deputationTermNumber' => __('Deputation term'),
            'employmentTypeChangeForm.deputationFileNo' => __('File No.'),
        ];
    }
}
