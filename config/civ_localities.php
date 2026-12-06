<?php

/**
 * Référentiel géographique des localités suivies en Côte d'Ivoire.
 *
 * Chaque entrée est la source de vérité pour le nom, le district sanitaire
 * (région) et les coordonnées. L'administration ne saisit plus jamais ces
 * informations à la main : elle choisit un nom, le reste est dérivé ici.
 *
 * Les libellés de district sont alignés sur ceux déjà utilisés dans la table
 * `localities` et sur les correspondances de `App\Support\DistrictMap`
 * (ex. Bouaké -> Gbêkê, Daloa -> Haut-Sassandra, Guiglo -> Montagnes).
 */
return [
    // ---------------------------------------------------------------------
    // Grand Abidjan
    // ---------------------------------------------------------------------
    ['name' => 'Abobo',        'district' => 'Abidjan', 'latitude' => 5.416100, 'longitude' => -4.015900],
    ['name' => 'Adjamé',       'district' => 'Abidjan', 'latitude' => 5.359000, 'longitude' => -4.019900],
    ['name' => 'Anyama',       'district' => 'Abidjan', 'latitude' => 5.494000, 'longitude' => -4.052000],
    ['name' => 'Attécoubé',    'district' => 'Abidjan', 'latitude' => 5.336000, 'longitude' => -4.041000],
    ['name' => 'Bingerville',  'district' => 'Abidjan', 'latitude' => 5.355000, 'longitude' => -3.886000],
    ['name' => 'Cocody',       'district' => 'Abidjan', 'latitude' => 5.348400, 'longitude' => -3.986600],
    ['name' => 'Koumassi',     'district' => 'Abidjan', 'latitude' => 5.293000, 'longitude' => -3.955000],
    ['name' => 'Marcory',      'district' => 'Abidjan', 'latitude' => 5.302000, 'longitude' => -3.987000],
    ['name' => 'Plateau',      'district' => 'Abidjan', 'latitude' => 5.324000, 'longitude' => -4.019000],
    ['name' => 'Port-Bouët',   'district' => 'Abidjan', 'latitude' => 5.253000, 'longitude' => -3.932000],
    ['name' => 'Songon',       'district' => 'Abidjan', 'latitude' => 5.317000, 'longitude' => -4.250000],
    ['name' => 'Treichville',  'district' => 'Abidjan', 'latitude' => 5.293000, 'longitude' => -4.011000],
    ['name' => 'Yopougon',     'district' => 'Abidjan', 'latitude' => 5.334700, 'longitude' => -4.072800],

    // ---------------------------------------------------------------------
    // Centre, Nord et Est
    // ---------------------------------------------------------------------
    ['name' => 'Yamoussoukro',    'district' => 'Lacs',            'latitude' => 6.827600, 'longitude' => -5.289300],
    ['name' => 'Toumodi',         'district' => 'Lacs',            'latitude' => 6.557000, 'longitude' => -5.018000],
    ['name' => 'Tiébissou',       'district' => 'Lacs',            'latitude' => 6.600000, 'longitude' => -5.183000],
    ['name' => 'Bouaké',          'district' => 'Gbêkê',           'latitude' => 7.693900, 'longitude' => -5.030300],
    ['name' => 'Katiola',         'district' => 'Hambol',          'latitude' => 8.137000, 'longitude' => -5.101000],
    ['name' => 'Sakassou',        'district' => 'Gbêkê',           'latitude' => 7.455000, 'longitude' => -5.283000],
    ['name' => 'Korhogo',         'district' => 'Poro',            'latitude' => 9.458000, 'longitude' => -5.629600],
    ['name' => 'Ferkessédougou',  'district' => 'Tchologo',        'latitude' => 9.593000, 'longitude' => -5.194000],
    ['name' => 'Boundiali',       'district' => 'Bagoué',          'latitude' => 9.522000, 'longitude' => -6.487000],
    ['name' => 'Odienné',         'district' => 'Kabadougou',      'latitude' => 9.505000, 'longitude' => -7.564000],
    ['name' => 'Séguéla',         'district' => 'Worodougou',      'latitude' => 7.961000, 'longitude' => -6.673000],
    ['name' => 'Mankono',         'district' => 'Béré',            'latitude' => 8.058000, 'longitude' => -6.190000],

    // ---------------------------------------------------------------------
    // Ouest
    // ---------------------------------------------------------------------
    ['name' => 'Man',        'district' => 'Montagnes', 'latitude' => 7.412500, 'longitude' => -7.553600],
    ['name' => 'Danané',     'district' => 'Montagnes', 'latitude' => 7.260000, 'longitude' => -8.155000],
    ['name' => 'Guiglo',     'district' => 'Montagnes', 'latitude' => 6.544000, 'longitude' => -7.494000],
    ['name' => 'Duékoué',    'district' => 'Montagnes', 'latitude' => 6.742000, 'longitude' => -7.349000],

    // ---------------------------------------------------------------------
    // Centre-Ouest et Haut-Sassandra
    // ---------------------------------------------------------------------
    ['name' => 'Daloa',      'district' => 'Haut-Sassandra',       'latitude' => 6.877400, 'longitude' => -6.450200],
    ['name' => 'Issia',      'district' => 'Haut-Sassandra',       'latitude' => 6.492000, 'longitude' => -6.586000],
    ['name' => 'Bouaflé',    'district' => 'Marahoué',             'latitude' => 6.990000, 'longitude' => -5.744000],
    ['name' => 'Sinfra',     'district' => 'Marahoué',             'latitude' => 6.621000, 'longitude' => -5.911000],

    // ---------------------------------------------------------------------
    // Gôh-Djiboua et Sud-Ouest
    // ---------------------------------------------------------------------
    ['name' => 'Gagnoa',     'district' => 'Gôh-Djiboua',  'latitude' => 6.132000, 'longitude' => -5.951000],
    ['name' => 'Divo',       'district' => 'Gôh-Djiboua',  'latitude' => 5.839000, 'longitude' => -5.357000],
    ['name' => 'Lakota',     'district' => 'Gôh-Djiboua',  'latitude' => 5.848000, 'longitude' => -5.682000],
    ['name' => 'San-Pédro',  'district' => 'San-Pédro',    'latitude' => 4.748500, 'longitude' => -6.636300],
    ['name' => 'Soubré',     'district' => 'Nawa',         'latitude' => 5.786000, 'longitude' => -6.594000],
    ['name' => 'Sassandra',  'district' => 'Gbôklé',       'latitude' => 4.950000, 'longitude' => -6.083000],
    ['name' => 'Tabou',      'district' => 'San-Pédro',    'latitude' => 4.423000, 'longitude' => -7.353000],

    // ---------------------------------------------------------------------
    // Est et Sud-Est
    // ---------------------------------------------------------------------
    ['name' => 'Abengourou',   'district' => 'Indénié-Djuablin', 'latitude' => 6.730000, 'longitude' => -3.496000],
    ['name' => 'Agnibilékrou', 'district' => 'Indénié-Djuablin', 'latitude' => 7.131000, 'longitude' => -3.205000],
    ['name' => 'Bondoukou',    'district' => 'Gontougo',         'latitude' => 8.040000, 'longitude' => -2.800000],
    ['name' => 'Bouna',        'district' => 'Bounkani',         'latitude' => 9.269000, 'longitude' => -2.995000],
    ['name' => 'Agboville',    'district' => 'Agnéby-Tiassa',    'latitude' => 5.928000, 'longitude' => -4.213000],
    ['name' => 'Adzopé',       'district' => 'La Mé',            'latitude' => 6.107000, 'longitude' => -3.862000],
    ['name' => 'Dabou',        'district' => 'Grands-Ponts',     'latitude' => 5.322000, 'longitude' => -4.377000],
    ['name' => 'Grand-Bassam', 'district' => 'Sud-Comoé',        'latitude' => 5.200000, 'longitude' => -3.733000],
    ['name' => 'Aboisso',      'district' => 'Sud-Comoé',        'latitude' => 5.468000, 'longitude' => -3.208000],
];
