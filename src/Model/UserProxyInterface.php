<?php

namespace App\Model;

interface UserProxyInterface
{
    // 🔐 Administration plateforme
    public const string PERSON_SUPER_ADMIN = 'SPADM'; // super admin plateforme (toi / équipe technique)
    public const string PERSON_ADMIN = 'ADM';         // admin technique

    // 🏛️ Administration publique (institution)
    public const string PERSON_GOV_ADMIN = 'GOVADM';  // admin institution (ministère)
    
    // 👥 Ressources humaines (recrutement)
    public const string PERSON_RECRUITER = 'REC';     // agent RH qui gère les offres
    public const string PERSON_HR_MANAGER = 'HRM';    // responsable RH (validation)

    // 🧑‍⚖️ Commission / jury (important pour concours)
    public const string PERSON_EVALUATOR = 'EVAL';    // évaluateur / jury de recrutement

    // 📊 Supervision / contrôle
    public const string PERSON_AUDITOR = 'AUD';       // contrôle / inspection / transparence

    // 👤 Utilisateurs finaux
    public const string PERSON_CANDIDATE = 'CND';     // candidat (principal pour ton MVP)

}