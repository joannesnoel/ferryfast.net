<?php

namespace App\Enums;

enum IdType: string
{
    case PASSPORT = 'passport';
    case NATIONAL_ID = 'national_id';
    case DRIVERS_LICENSE = 'drivers_license';
    case POSTAL_ID = 'postal_id';
    case VOTERS_ID = 'voters_id';
    case PRC_ID = 'prc_id';
    case SENIOR_CITIZEN_ID = 'senior_citizen_id';
    case PWD_ID = 'pwd_id';
    case COMPANY_ID = 'company_id';
    case SCHOOL_ID = 'school_id';
    case OTHER = 'other';

    public function label(): string
    {
        return match($this) {
            self::PASSPORT => 'Passport',
            self::NATIONAL_ID => 'National ID (PhilID)',
            self::DRIVERS_LICENSE => "Driver's License",
            self::POSTAL_ID => 'Postal ID',
            self::VOTERS_ID => "Voter's ID",
            self::PRC_ID => 'PRC ID',
            self::SENIOR_CITIZEN_ID => 'Senior Citizen ID',
            self::PWD_ID => 'PWD ID',
            self::COMPANY_ID => 'Company ID',
            self::SCHOOL_ID => 'School ID',
            self::OTHER => 'Other Government ID',
        };
    }
}
