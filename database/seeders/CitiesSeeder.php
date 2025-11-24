<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitiesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::insert(
            "INSERT INTO cities (id, name, country_id, region, subregion, latitude, longitude, population, area_km2, created_at, updated_at, status) VALUES
            (1,	'Nairobi',	25,	'Eastern Africa',	'Central Kenya',	-1.2863890,	36.8172230,	4500000,	696.00,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (2,	'Mombasa',	25,	'Eastern Africa',	'Coastal Kenya',	-4.0434770,	39.6682070,	1208333,	295.00,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (3,	'Kisumu',	25,	'Eastern Africa',	'Western Kenya',	-0.0917020,	34.7679560,	409928,	417.00,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (4,	'Nakuru',	25,	'Eastern Africa',	'Rift Valley',	-0.3030990,	36.0800250,	570674,	290.00,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (5,	'Eldoret',	25,	'Eastern Africa',	'Rift Valley',	0.5142770,	35.2697800,	475716,	222.00,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (6,	'Thika',	25,	'Eastern Africa',	'Central Kenya',	-1.0332610,	37.0693270,	251057,	93.50,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (7,	'Nyeri',	25,	'Eastern Africa',	'Central Kenya',	-0.4201310,	36.9475910,	225357,	50.40,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (8,	'Machakos',	25,	'Eastern Africa',	'Eastern Kenya',	-1.5177200,	37.2634140,	192947,	39.50,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (9,	'Malindi',	25,	'Eastern Africa',	'Coastal Kenya',	-3.2191860,	40.1168520,	119859,	24.80,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (10,	'Naivasha',	25,	'Eastern Africa',	'Rift Valley',	-0.7166670,	36.4319440,	181966,	65.00,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (11,	'Kitale',	25,	'Eastern Africa',	'Rift Valley',	1.0161110,	35.0061110,	106187,	36.00,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (12,	'Garissa',	25,	'Eastern Africa',	'North Eastern Kenya',	-0.4569440,	39.6583330,	119696,	22.00,	'2025-01-15 12:58:53',	'2025-01-15 12:58:53',	'active'),
            (13,	'Dodoma',	47,	'Eastern Africa',	'Central Tanzania',	-6.1630000,	35.7516000,	410956,	2769.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (14,	'Dar es Salaam',	47,	'Eastern Africa',	'Coastal Tanzania',	-6.7924000,	39.2083000,	6438566,	1393.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (15,	'Mwanza',	47,	'Eastern Africa',	'Northern Tanzania',	-2.5164000,	32.9176000,	706453,	1325.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (16,	'Arusha',	47,	'Eastern Africa',	'Northern Tanzania',	-3.3869000,	36.6829000,	416442,	208.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (17,	'Mbeya',	47,	'Eastern Africa',	'Southern Highlands',	-8.9099000,	33.4563000,	385279,	233.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (18,	'Tanga',	47,	'Eastern Africa',	'Coastal Tanzania',	-5.0680000,	39.0989000,	273332,	474.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (19,	'Morogoro',	47,	'Eastern Africa',	'Central Tanzania',	-6.8278000,	37.6591000,	305000,	260.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (20,	'Zanzibar City',	47,	'Eastern Africa',	'Zanzibar Archipelago',	-6.1659000,	39.2026000,	223033,	54.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (21,	'Kigoma',	47,	'Eastern Africa',	'Western Tanzania',	-4.8769000,	29.6266000,	215458,	28.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (22,	'Shinyanga',	47,	'Eastern Africa',	'Northern Tanzania',	-3.6612000,	33.4214000,	161391,	30.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (23,	'Iringa',	47,	'Eastern Africa',	'Southern Highlands',	-7.7697000,	35.6908000,	151345,	60.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active'),
            (24,	'Tabora',	47,	'Eastern Africa',	'Central Tanzania',	-5.0268000,	32.8357000,	127880,	39.00,	'2025-01-15 13:00:55',	'2025-01-15 13:00:55',	'active')"
        );
    }
}
