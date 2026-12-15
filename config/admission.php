<?php

/*
| Admission and Kardex choices. Labels are what owners and caregivers see.
| Caregiver screens translate these labels (lang/*.json).
*/
return [
    'admitted_from' => ['home' => 'Home', 'hospital' => 'Hospital', 'rehab' => 'Rehab / skilled nursing', 'other_afh' => 'Another adult family home', 'other' => 'Other'],
    'code_status' => [
        'full_code' => 'Full code (CPR)',
        'dnr' => 'DNR (no CPR)',
        'dnr_comfort' => 'DNR, comfort care only',
        'unknown' => 'Not known yet',
    ],
    'legal_types' => ['poa_health' => 'Health care power of attorney', 'guardian' => 'Guardian', 'poa_financial' => 'Financial power of attorney', 'self' => 'Resident decides for self'],
    'diet' => ['regular' => 'Regular', 'diabetic' => 'Diabetic', 'low_sodium' => 'Low salt', 'renal' => 'Renal', 'cardiac' => 'Heart healthy', 'other' => 'Other'],
    'texture' => ['regular' => 'Regular', 'soft' => 'Soft / mechanical soft', 'minced' => 'Minced and moist', 'pureed' => 'Pureed'],
    'liquids' => ['thin' => 'Thin', 'nectar' => 'Mildly thick (nectar)', 'honey' => 'Moderately thick (honey)'],
    'mobility' => ['independent' => 'Walks alone', 'cane' => 'Cane', 'walker' => 'Walker', 'wheelchair' => 'Wheelchair', 'bedbound' => 'Bed-bound'],
    'transfer' => ['independent' => 'Independent', 'standby' => 'Standby help', 'one' => '1 person', 'two' => '2 people', 'lift' => 'Mechanical lift'],
    'fall_risk' => ['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High'],
    'cognition' => ['alert' => 'Alert and oriented', 'mild' => 'Mild memory loss', 'moderate' => 'Moderate dementia', 'severe' => 'Severe dementia'],
    'continence' => ['continent' => 'Continent', 'occasional' => 'Sometimes incontinent', 'incontinent' => 'Incontinent', 'catheter' => 'Catheter / ostomy'],

    /*
    | Admission checklist. "doc" items are done when a document with that
    | category is uploaded; the rest are worked out from the record.
    */
    'checklist' => [
        'details' => 'Resident details and photo',
        'contacts' => 'Emergency contact',
        'code_status' => 'Code status recorded',
        'polst' => 'POLST or advance directive on file',
        'care_needs' => 'Diet, mobility and fall risk',
        'med_check' => 'Medicines checked against doctor orders',
        'doc:DSHS assessment' => 'DSHS assessment uploaded',
        'doc:TB test' => 'TB test uploaded',
        'doc:Physician orders' => 'Physician orders uploaded',
        'agreement' => 'Admission agreement signed',
        'doc:Resident rights' => 'Resident rights acknowledged',
        'doc:Inventory' => 'Inventory of belongings',
        'care_plan' => 'Care plan started (preliminary or full)',
    ],
    'document_categories' => ['DSHS assessment', 'TB test', 'POLST', 'Advance directive', 'Physician orders', 'Resident rights', 'Inventory', 'Insurance card', 'ID', 'General'],
];
