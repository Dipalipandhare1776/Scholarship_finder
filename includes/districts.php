<?php
/**
 * ScholarMatch reference data helpers:
 * - Official 36 districts of Maharashtra (with common former names noted for clarity)
 * - Indian states and union territories
 * - Normalization helper for previously saved legacy spellings
 */

function getMaharashtraDistricts(): array
{
    return [
        'Ahilyanagar' => 'Ahilyanagar (Ahmednagar)',
        'Akola' => 'Akola',
        'Amravati' => 'Amravati',
        'Beed' => 'Beed',
        'Bhandara' => 'Bhandara',
        'Buldhana' => 'Buldhana',
        'Chandrapur' => 'Chandrapur',
        'Chhatrapati Sambhajinagar' => 'Chhatrapati Sambhajinagar (Aurangabad)',
        'Dharashiv' => 'Dharashiv (Osmanabad)',
        'Dhule' => 'Dhule',
        'Gadchiroli' => 'Gadchiroli',
        'Gondia' => 'Gondia',
        'Hingoli' => 'Hingoli',
        'Jalgaon' => 'Jalgaon',
        'Jalna' => 'Jalna',
        'Kolhapur' => 'Kolhapur',
        'Latur' => 'Latur',
        'Mumbai City' => 'Mumbai City',
        'Mumbai Suburban' => 'Mumbai Suburban',
        'Nagpur' => 'Nagpur',
        'Nanded' => 'Nanded',
        'Nandurbar' => 'Nandurbar',
        'Nashik' => 'Nashik',
        'Palghar' => 'Palghar',
        'Parbhani' => 'Parbhani',
        'Pune' => 'Pune',
        'Raigad' => 'Raigad',
        'Ratnagiri' => 'Ratnagiri',
        'Sangli' => 'Sangli',
        'Satara' => 'Satara',
        'Sindhudurg' => 'Sindhudurg',
        'Solapur' => 'Solapur',
        'Thane' => 'Thane',
        'Wardha' => 'Wardha',
        'Washim' => 'Washim',
        'Yavatmal' => 'Yavatmal',
    ];
}

function getIndianStates(): array
{
    return [
        'Maharashtra',
        'Andhra Pradesh',
        'Arunachal Pradesh',
        'Assam',
        'Bihar',
        'Chhattisgarh',
        'Goa',
        'Gujarat',
        'Haryana',
        'Himachal Pradesh',
        'Jharkhand',
        'Karnataka',
        'Kerala',
        'Madhya Pradesh',
        'Manipur',
        'Meghalaya',
        'Mizoram',
        'Nagaland',
        'Odisha',
        'Punjab',
        'Rajasthan',
        'Sikkim',
        'Tamil Nadu',
        'Telangana',
        'Tripura',
        'Uttar Pradesh',
        'Uttarakhand',
        'West Bengal',
        'Andaman and Nicobar Islands',
        'Chandigarh',
        'Dadra and Nagar Haveli and Daman and Diu',
        'Delhi',
        'Jammu and Kashmir',
        'Ladakh',
        'Lakshadweep',
        'Puducherry',
    ];
}

function normalizeMaharashtraDistrict(?string $value): string
{
    $raw = trim((string)$value);
    if ($raw === '') {
        return '';
    }

    $districts = getMaharashtraDistricts();
    $key = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $raw));
    $key = trim($key);

    // Direct case-insensitive match
    foreach ($districts as $official => $label) {
        $officialKey = trim(strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $official)));
        if ($key === $officialKey) {
            return $official;
        }
    }

    // Legacy names & common abbreviations
    $aliases = [
        'ahmednagar' => 'Ahilyanagar',
        'ahmadnagar' => 'Ahilyanagar',
        'aurangabad' => 'Chhatrapati Sambhajinagar',
        'chh sambhajinagar' => 'Chhatrapati Sambhajinagar',
        'chh sambhaji nagar' => 'Chhatrapati Sambhajinagar',
        'sambhajinagar' => 'Chhatrapati Sambhajinagar',
        'c sambhajinagar' => 'Chhatrapati Sambhajinagar',
        'osmanabad' => 'Dharashiv',
        'mumbai' => 'Mumbai City',
        'bombay' => 'Mumbai City',
        'pune city' => 'Pune',
    ];

    return $aliases[$key] ?? $raw;
}

function normalizeState(?string $value): string
{
    $raw = trim((string)$value);
    if ($raw === '') {
        return 'Maharashtra';
    }

    foreach (getIndianStates() as $state) {
        if (strcasecmp($raw, $state) === 0) {
            return $state;
        }
    }

    return $raw;
}

function getProfileCategories(): array
{
    return [
        'General' => 'General / Open',
        'OBC' => 'OBC (Other Backward Class)',
        'SC' => 'SC (Scheduled Caste)',
        'ST' => 'ST (Scheduled Tribe)',
        'VJNT' => 'VJNT (Vimukta Jati / Nomadic Tribes)',
        'SBC' => 'SBC (Special Backward Class)',
        'EWS' => 'EWS (Economically Weaker Section)',
        'EBC' => 'EBC (Economically Backward Class)',
        'SEBC' => 'SEBC (Socially & Educationally Backward Class)',
        'Other' => 'Other',
    ];
}

function calculateProfileCompletion(?array $profile): array
{
    $fields = [
        'date_of_birth' => 'Date of Birth',
        'gender' => 'Gender',
        'category' => 'Category',
        'state' => 'State',
        'district' => 'District',
        'annual_income' => 'Annual Family Income',
        'education_level' => 'Education Level',
        'course' => 'Course',
        'year_of_study' => 'Year of Study',
        'percentage' => 'Last Exam Percentage',
    ];

    $completed = 0;
    $missing = [];

    foreach ($fields as $key => $label) {
        $val = $profile[$key] ?? null;
        if ($val !== null && trim((string)$val) !== '') {
            $completed++;
        } else {
            $missing[] = $label;
        }
    }

    $total = count($fields);
    $percent = $total > 0 ? (int)round(($completed / $total) * 100) : 0;

    return [
        'completed' => $completed,
        'total' => $total,
        'percent' => $percent,
        'missing' => $missing,
    ];
}
