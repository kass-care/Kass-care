<?php

/*
|--------------------------------------------------------------------------
| Negotiated Care Plan sections
|--------------------------------------------------------------------------
| The areas a Washington adult family home negotiated care plan covers
| (WAC 388-76). For each area the plan records what the resident needs,
| what they can do themselves, their preferences, and how staff will help
| (who, how and how often). Add or rename areas here; the form follows.
*/

return [
    'review_months' => 12,       // full review at least yearly, and after any significant change
    'review_warning_days' => 30, // show "review due soon" this many days before

    'medication_support' => [
        'independent' => 'Takes own medications independently',
        'assistance' => 'Needs medication assistance (reminders, opening containers)',
        'administration' => 'Medications administered by staff (nurse delegation as required)',
    ],

    'sections' => [
        'health' => ['Medical conditions and health monitoring', 'Diagnoses, vital signs to watch, appointments, oxygen, therapies, warning signs to report.'],
        'medications' => ['Medications', 'How medications are taken, help needed, pharmacy, allergies, PRN rules.'],
        'bathing' => ['Bathing', 'Shower or bath, how often, help needed, safety equipment.'],
        'dressing' => ['Dressing', 'Help needed, clothing preferences.'],
        'personal_hygiene' => ['Personal hygiene and grooming', 'Oral care, shaving, hair, nails.'],
        'toileting' => ['Toileting and continence', 'Help needed, schedule, products, catheter or ostomy care.'],
        'eating' => ['Eating and nutrition', 'Diet, texture, fluids, help needed, likes and dislikes.'],
        'mobility' => ['Mobility and transfers', 'Walking, wheelchair, transfers, aids, number of staff.'],
        'fall_risk' => ['Falls and safety', 'Fall risk, prevention steps, alarms, bed rails, smoking.'],
        'skin' => ['Skin care', 'Pressure injury risk, repositioning, wound care.'],
        'cognition' => ['Memory and decision making', 'Orientation, cues needed, supervision, wandering or exit-seeking.'],
        'behavior' => ['Mood and behavior', 'Behaviors, triggers, what helps, mental health support.'],
        'communication' => ['Communication, vision and hearing', 'Language, interpreter, glasses, hearing aids.'],
        'sleep' => ['Sleep and night care', 'Routine, night checks, needs at night.'],
        'activities' => ['Activities and social life', 'Hobbies, faith, outings, family contact, routines that matter.'],
        'transport' => ['Appointments and transport', 'Who arranges and accompanies to appointments.'],
    ],
];
