<?php
/**
 * ScholarMatch Smart Eligibility Matching Engine
 * Shared by dashboard.php and check_scholarships.php.
 *
 * Evaluates:
 * - State / domicile
 * - Reservation / category (including Maharashtra Open/EBC, VJNT, SBC, Minority, generic phrases)
 * - Annual family income limit
 * - Minimum exam percentage
 * - Education level hierarchy (School, Diploma, Undergraduate, Postgraduate, PhD)
 * - Gender-specific schemes (e.g., Girls/Female-only schemes like Pragati / Savitribai Phule)
 * - Eligible courses hints
 */

function evaluateScholarshipMatch(array $profile, array $scholarship): array
{
    $passed = [];
    $warnings = [];
    $failed = [];
    $possible = true;
    $pointsEarned = 0;
    $pointsTotal = 0;

    $studentState = strtolower(trim((string)($profile['state'] ?? '')));
    $studentCategory = strtolower(trim((string)($profile['category'] ?? '')));
    $studentGender = strtolower(trim((string)($profile['gender'] ?? '')));
    $studentEducation = strtolower(trim((string)($profile['education_level'] ?? '')));
    $studentCourse = strtolower(trim((string)($profile['course'] ?? '')));
    $studentIncome = $profile['annual_income'] ?? null;
    $studentPercent = $profile['percentage'] ?? null;

    // 1. State Matching (25 pts)
    $pointsTotal += 25;
    $schemeState = strtolower(trim((string)($scholarship['state'] ?? '')));
    if ($schemeState === '' || $schemeState === 'all india' || $schemeState === 'all') {
        $pointsEarned += 25;
        $passed[] = 'Open to students across India';
    } elseif ($studentState === '') {
        $pointsEarned += 10;
        $warnings[] = 'Add your state in your profile to confirm domicile eligibility.';
    } elseif ($studentState === $schemeState) {
        $pointsEarned += 25;
        $passed[] = 'State matches ' . $scholarship['state'];
    } else {
        $possible = false;
        $failed[] = 'Restricted to ' . $scholarship['state'] . ' students (your profile shows ' . ($profile['state'] ?: 'Not set') . ').';
    }

    // 2. Category Matching (25 pts)
    $pointsTotal += 25;
    $schemeCategory = strtolower(trim((string)($scholarship['category'] ?? '')));
    if ($schemeCategory === '' ||
        strpos($schemeCategory, 'all') !== false ||
        strpos($schemeCategory, 'as per scheme') !== false) {
        $pointsEarned += 22;
        if ($schemeCategory !== '') {
            $warnings[] = 'Category rule is "' . $scholarship['category'] . '" — verify exact eligibility online.';
        } else {
            $passed[] = 'No specific category restriction listed';
        }
    } elseif ($schemeCategory === 'open/ebc') {
        if (in_array($studentCategory, ['general', 'open', 'ebc', 'ews', 'sebc', 'open/ebc'], true)) {
            $pointsEarned += 25;
            $passed[] = 'Category matches Open / EBC fee-reimbursement group';
            $warnings[] = 'Confirm Open/EBC institute & admission-quota rules on MahaDBT.';
        } else {
            $possible = false;
            $failed[] = 'Targeted at Open / EBC students (your profile shows ' . ($profile['category'] ?: 'Not set') . ').';
        }
    } elseif (strpos($schemeCategory, 'minority') !== false) {
        $pointsEarned += 15;
        $warnings[] = 'Minority community certificate is required — verify your eligibility on the official portal.';
    } elseif (strpos($schemeCategory, 'pwd') !== false || strpos($schemeCategory, 'disabilit') !== false) {
        $pointsEarned += 15;
        $warnings[] = 'Requires valid Disability Certificate (typically 40% or above) — verify official criteria.';
    } elseif (strpos($schemeCategory, '/') !== false || strpos($schemeCategory, ',') !== false) {
        // Multi-category list e.g. "Open/EBC/SEBC" or "SC/VJNT/SBC"
        $allowedTokens = array_map('trim', preg_split('/[\/,]+/', $schemeCategory));
        if (in_array('open', $allowedTokens, true)) {
            $allowedTokens[] = 'general';
            $allowedTokens[] = 'ews';
        }
        if (in_array($studentCategory, $allowedTokens, true)) {
            $pointsEarned += 25;
            $passed[] = 'Category matches ' . strtoupper($studentCategory);
        } else {
            $possible = false;
            $failed[] = 'For ' . $scholarship['category'] . ' students (your profile shows ' . ($profile['category'] ?: 'Not set') . ').';
        }
    } elseif ($studentCategory === $schemeCategory) {
        $pointsEarned += 25;
        $passed[] = 'Category matches ' . $scholarship['category'];
    } else {
        $possible = false;
        $failed[] = 'For ' . $scholarship['category'] . ' category (your profile shows ' . ($profile['category'] ?: 'Not set') . ').';
    }

    // 3. Income Matching (20 pts)
    $pointsTotal += 20;
    if ($scholarship['max_income'] !== null && $scholarship['max_income'] !== '') {
        $maxIncome = (float)$scholarship['max_income'];
        if ($studentIncome === null || $studentIncome === '') {
            $pointsEarned += 8;
            $warnings[] = 'Add annual family income to check against the ₹' . number_format($maxIncome) . ' limit.';
        } elseif ((float)$studentIncome <= $maxIncome) {
            $pointsEarned += 20;
            $passed[] = 'Income within ₹' . number_format($maxIncome) . ' limit';
        } else {
            $possible = false;
            $failed[] = 'Family income exceeds ₹' . number_format($maxIncome) . ' ceiling (yours: ₹' . number_format((float)$studentIncome) . ').';
        }
    } else {
        $pointsEarned += 14;
        $warnings[] = 'Income ceiling is updated annually — confirm on the official portal.';
    }

    // 4. Percentage Matching (15 pts)
    $pointsTotal += 15;
    if ($scholarship['min_percentage'] !== null && $scholarship['min_percentage'] !== '') {
        $minPct = (float)$scholarship['min_percentage'];
        if ($studentPercent === null || $studentPercent === '') {
            $pointsEarned += 6;
            $warnings[] = 'Add your last exam percentage to verify the ' . $minPct . '% requirement.';
        } elseif ((float)$studentPercent >= $minPct) {
            $pointsEarned += 15;
            $passed[] = 'Percentage meets ' . $minPct . '% minimum';
        } else {
            $possible = false;
            $failed[] = 'Requires at least ' . $minPct . '% marks (your profile shows ' . $studentPercent . '%).';
        }
    } else {
        $pointsEarned += 10;
        $warnings[] = 'Minimum marks/merit cutoff needs official verification.';
    }

    // 5. Education Level Matching (15 pts)
    $pointsTotal += 15;
    $schemeEdu = strtolower(trim((string)($scholarship['education_level'] ?? '')));
    if ($schemeEdu === '' || strpos($schemeEdu, 'all') !== false) {
        $pointsEarned += 15;
        $passed[] = 'Applicable across education levels';
    } elseif ($studentEducation === '') {
        $pointsEarned += 6;
        $warnings[] = 'Set your education level to confirm scheme fit.';
    } else {
        $eduMatched = false;
        if (strpos($schemeEdu, $studentEducation) !== false) {
            $eduMatched = true;
        } elseif (strpos($schemeEdu, 'post-matric') !== false &&
            in_array($studentEducation, ['school', 'diploma', 'undergraduate', 'postgraduate', 'phd'], true)) {
            $eduMatched = true;
        } elseif (strpos($schemeEdu, 'higher education') !== false &&
            in_array($studentEducation, ['diploma', 'undergraduate', 'postgraduate', 'phd'], true)) {
            $eduMatched = true;
        } elseif (strpos($schemeEdu, 'technical') !== false &&
            in_array($studentEducation, ['diploma', 'undergraduate', 'postgraduate'], true)) {
            $eduMatched = true;
        } elseif ((strpos($schemeEdu, 'ug') !== false && $studentEducation === 'undergraduate') ||
            (strpos($schemeEdu, 'pg') !== false && $studentEducation === 'postgraduate')) {
            $eduMatched = true;
        }

        if ($eduMatched) {
            $pointsEarned += 15;
            $passed[] = 'Education level matches ' . $profile['education_level'];
        } else {
            $possible = false;
            $failed[] = 'Targets ' . $scholarship['education_level'] . ' (your profile shows ' . $profile['education_level'] . ').';
        }
    }

    // 6. Gender-specific scheme detection (bonus filter)
    $textBlob = strtolower(($scholarship['scholarship_name'] ?? '') . ' ' . ($scholarship['description'] ?? ''));
    $isFemaleOnly = (
        strpos($textBlob, 'for girl students') !== false ||
        strpos($textBlob, 'for girls only') !== false ||
        strpos($textBlob, 'female students only') !== false ||
        strpos($textBlob, 'pragati scholarship') !== false ||
        strpos($textBlob, 'savitribai phule scholarship') !== false
    );
    if ($isFemaleOnly) {
        if ($studentGender === 'female') {
            $passed[] = 'Eligible under girl student scheme';
        } elseif ($studentGender === '') {
            $warnings[] = 'This scheme is for female students — set your Gender in Profile.';
        } else {
            $possible = false;
            $failed[] = 'This scheme is reserved exclusively for girl/female students.';
        }
    }

    // 7. Course keyword hint (soft guidance, never harshly eliminates ambiguous course names)
    $eligibleCourses = strtolower(trim((string)($scholarship['eligible_courses'] ?? '')));
    if ($eligibleCourses !== '' &&
        strpos($eligibleCourses, 'listed on') === false &&
        strpos($eligibleCourses, 'as per') === false &&
        strpos($eligibleCourses, 'any ') === false &&
        strpos($eligibleCourses, 'all ') === false &&
        $studentCourse !== '') {
        $matchedCourse = false;
        $courseKeywords = ['engineering', 'b.e', 'b.tech', 'be ', 'diploma', 'medical', 'mbbs', 'pharmacy', 'science', 'b.sc', 'bsc', 'commerce', 'b.com', 'arts', 'b.a', 'bca', 'mca', 'mba', 'agriculture', 'nursing', 'law', 'management'];
        foreach ($courseKeywords as $kw) {
            if (strpos($eligibleCourses, $kw) !== false && strpos($studentCourse, $kw) !== false) {
                $matchedCourse = true;
                break;
            }
        }
        if ($matchedCourse) {
            $passed[] = 'Course aligns with eligible stream';
        } else {
            $warnings[] = 'Confirm your course ("' . $profile['course'] . '") is covered under: ' . $scholarship['eligible_courses'] . '.';
        }
    } else {
        $warnings[] = 'Confirm covered courses, institution approval, and active deadline before applying.';
    }

    $score = $pointsTotal > 0 ? (int)round(($pointsEarned / $pointsTotal) * 100) : 0;
    if (!$possible) {
        $score = min($score, 59);
    }

    $tier = 'none';
    if ($possible && $score >= 85) {
        $tier = 'strong';
    } elseif ($possible) {
        $tier = 'potential';
    }

    return [
        'matched' => $possible,
        'score' => $score,
        'tier' => $tier,
        'passed' => array_values(array_unique($passed)),
        'warnings' => array_values(array_unique($warnings)),
        'failed' => array_values(array_unique($failed)),
    ];
}

function getDeadlineBadge(?string $deadline): ?array
{
    $deadline = trim((string)$deadline);
    if ($deadline === '') {
        return null;
    }
    try {
        $today = new DateTime('today');
        $due = new DateTime($deadline);
        $diff = (int)$today->diff($due)->format('%r%a');
        if ($diff < 0) {
            return ['label' => 'Closed ' . abs($diff) . 'd ago', 'class' => 'badge-red'];
        }
        if ($diff === 0) {
            return ['label' => 'Closes Today', 'class' => 'badge-red'];
        }
        if ($diff <= 14) {
            return ['label' => 'Closing in ' . $diff . 'd', 'class' => 'badge-amber'];
        }
        return ['label' => 'Due ' . $due->format('d M Y'), 'class' => 'badge-green'];
    } catch (Exception $e) {
        return null;
    }
}

function getApplicationStatuses(): array
{
    return [
        'Interested' => 'Interested',
        'Applied' => 'Applied',
        'Under Scrutiny' => 'Under Scrutiny',
        'Approved' => 'Approved',
        'Rejected' => 'Rejected',
    ];
}
