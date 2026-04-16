<?php

namespace App\Model;

interface UserProxyInterface
{
    public const string PERSON_PLATFORM_SUPER_ADMIN = 'SPADM';
    public const string PERSON_PLATFORM_ADMIN = 'ADM';

    public const string PERSON_ORGANIZATION_ADMIN = 'GOVADM';
    public const string PERSON_STAFF = 'REC';
    public const string PERSON_MANAGER = 'HRM';
    public const string PERSON_REVIEWER = 'EVAL';
    public const string PERSON_AUDITOR = 'AUD';
    public const string PERSON_USER = 'CND';

}
