<?php

return [
    'emergency_number'    => '185',
    'vulnerable_ages'     => ['0-4', '65+'],
    'long_duration_days'  => 3,
    'household_threshold' => 3,

    'signs' => [
        'resp'        => ['label' => 'Difficulté à respirer ou respiration très rapide', 'critical' => true],
        'conscience'  => ['label' => 'Confusion, somnolence inhabituelle ou perte de connaissance', 'critical' => true],
        'boire'       => ['label' => 'Incapable de boire ou de manger', 'critical' => true],
        'convulsions' => ['label' => 'Convulsions', 'critical' => true],
        'deshydrat'   => ['label' => "Signes de déshydratation (bouche sèche, yeux enfoncés, très peu d'urines)", 'critical' => false],
        'sang'        => ['label' => 'Sang dans les selles ou les vomissements', 'critical' => false],
    ],

    'rules' => [
        'eleve'  => 'Au moins un signe de gravité critique, OU au moins deux signes de gravité.',
        'modere' => 'Un seul signe de gravité non critique, OU aucun signe mais : personne très jeune/âgée, OU symptômes depuis 3 jours ou plus, OU 3 personnes ou plus du foyer avec les mêmes signes.',
        'faible' => 'Aucun des critères ci-dessus.',
    ],

    'advice' => [
        'eleve'  => "Rendez-vous SANS ATTENDRE au centre de santé le plus proche ou appelez les secours. Ne restez pas seul(e).",
        'modere' => "Consultez un centre de santé dans les 24 heures. Buvez régulièrement, reposez-vous, isolez la personne des autres si possible, lavez-vous souvent les mains.",
        'faible' => "Surveillez l'évolution à domicile, hydratez-vous, appliquez les gestes barrières. Allez au centre de santé si l'état s'aggrave ou si de nouveaux signes apparaissent.",
    ],

    'disclaimer' => 'Cet outil ne pose pas de diagnostic et ne recommande aucun médicament. Il oriente seulement vers une conduite à tenir.',
];