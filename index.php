<?php
declare(strict_types=1);

/**
 * SOL Checker + Campaign Rules Engine (single-file)
 * Shared hosting friendly. No DB.
 * PHP 7.4+ recommended (8+ ideal).
 */

date_default_timezone_set('UTC');

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function dt(?string $ymd): ?DateTimeImmutable {
  $ymd = trim((string)$ymd);
  if ($ymd === '') return null;
  $d = DateTimeImmutable::createFromFormat('Y-m-d', $ymd);
  return $d ?: null;
}

function fmt(?DateTimeImmutable $d): string {
  return $d ? $d->format('M d, Y') : '-';
}

function daysFromYears(float $years): int {
  return (int) round($years * 365.25); // supports 2.5 years
}

function addYears(DateTimeImmutable $d, int $years): DateTimeImmutable {
  return $d->add(new DateInterval('P'.$years.'Y'));
}

function diffYears(DateTimeImmutable $from, DateTimeImmutable $to): float {
  // approximate years
  $days = (int)$from->diff($to)->format('%r%a');
  return $days / 365.25;
}

function calcAge(DateTimeImmutable $dob, DateTimeImmutable $onDate): int {
  $diff = $dob->diff($onDate);
  return (int)$diff->y;
}

/**
 * SOL chart data: State => [PI, MAL, DEATH, DDR]
 * DDR = true means 10-year death discovery rule overrides Death SOL for deceased cases.
 *
 * Notes:
 * - Puerto Rico MAL was blank in screenshot; set to 1.
 * - Virgin Islands row unclear; set conservative defaults (2/2/2) — edit if needed.
 */
$SOL = [
  'Alabama' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Alaska' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>true],
  'Arizona' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>true],
  'Arkansas' => ['pi'=>3.0, 'mal'=>2.0, 'death'=>3.0, 'ddr'=>false],
  'California' => ['pi'=>2.0, 'mal'=>1.0, 'death'=>2.0, 'ddr'=>true],
  'Colorado' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Connecticut' => ['pi'=>3.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Delaware' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Florida' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Georgia' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false], // always disqualify per global rule
  'Hawaii' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Idaho' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Illinois' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Indiana' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Iowa' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>true],
  'Kansas' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>true],
  'Kentucky' => ['pi'=>1.0, 'mal'=>1.0, 'death'=>1.0, 'ddr'=>false],
  'Louisiana' => ['pi'=>1.0, 'mal'=>1.0, 'death'=>1.0, 'ddr'=>false],
  'Maine' => ['pi'=>6.0, 'mal'=>3.0, 'death'=>2.0, 'ddr'=>false],
  'Maryland' => ['pi'=>3.0, 'mal'=>5.0, 'death'=>3.0, 'ddr'=>false],
  'Massachusetts' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>3.0, 'ddr'=>true],
  'Michigan' => ['pi'=>3.0, 'mal'=>2.0, 'death'=>3.0, 'ddr'=>false],
  'Minnesota' => ['pi'=>3.0, 'mal'=>4.0, 'death'=>3.0, 'ddr'=>false],
  'Mississippi' => ['pi'=>3.0, 'mal'=>2.0, 'death'=>3.0, 'ddr'=>false],
  'Missouri' => ['pi'=>5.0, 'mal'=>3.0, 'death'=>3.0, 'ddr'=>false],
  'Montana' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>3.0, 'ddr'=>false],
  'Nebraska' => ['pi'=>4.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],

  'Nevada' => ['pi'=>2.0, 'mal'=>3.0, 'death'=>2.0, 'ddr'=>false],
  'New Hampshire' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>3.0, 'ddr'=>true],
  'New Jersey' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'New Mexico' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>3.0, 'ddr'=>false],
  'New York' => ['pi'=>3.0, 'mal'=>2.5, 'death'=>2.0, 'ddr'=>false],
  'North Carolina' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>2.0, 'ddr'=>false],
  'North Dakota' => ['pi'=>6.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Ohio' => ['pi'=>2.0, 'mal'=>1.0, 'death'=>2.0, 'ddr'=>true],
  'Oklahoma' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Oregon' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>3.0, 'ddr'=>false],
  'Pennsylvania' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Puerto Rico' => ['pi'=>1.0, 'mal'=>1.0, 'death'=>1.0, 'ddr'=>false],
  'Rhode Island' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>3.0, 'ddr'=>true],
  'South Carolina' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>3.0, 'ddr'=>false],
  'South Dakota' => ['pi'=>3.0, 'mal'=>2.0, 'death'=>3.0, 'ddr'=>false],
  'Tennessee' => ['pi'=>1.0, 'mal'=>1.0, 'death'=>1.0, 'ddr'=>true],
  'Texas' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Utah' => ['pi'=>4.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>true],

  'Vermont' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>2.0, 'ddr'=>false],
  'Virgin Islands' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false], // edit if needed
  'Virginia' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
  'Washington' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>3.0, 'ddr'=>true],
  'Washington DC' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>2.0, 'ddr'=>false],
  'West Virginia' => ['pi'=>2.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>true],
  'Wisconsin' => ['pi'=>3.0, 'mal'=>3.0, 'death'=>3.0, 'ddr'=>true],
  'Wyoming' => ['pi'=>4.0, 'mal'=>2.0, 'death'=>2.0, 'ddr'=>false],
];

$states = array_keys($SOL);
sort($states);

$campaigns = [
  'talc' => 'Talcum',
  'depo' => 'Depo-Provera',
  'hair' => 'Hair Relaxer',
  'paraquat' => 'Paraquat',
];

$talcCancerTypes = [
  'Epithelial Ovarian Carcinoma',
  'Clear Cell Carcinoma',
  'Endometrioid Carcinoma',
  'Mucinous Carcinoma',
  'Serous Carcinoma',
  'Fallopian Tube Cancer (only if ovarian)',
  'Primary Peritoneal Carcinoma (only if ovarian)',
  'Adenosarcoma (only if ovarian)',
  'Carcinosarcoma (only if ovarian)',
  'Fibrosarcoma (only if ovarian)',
  'Leiomyosarcoma (only if ovarian)',
];

$hairCancers = [
  'Uterine Cancer',
  'Ovarian Cancer',
  'Endometrial Cancer',
];

$hairBrands = [
  'Africa’s Best','African Pride','Bantu','Creme of Nature','Dark & Lovely','Luster’s','Just For Me',
  'Mizani Relaxer','Motions','Optimum','ORS Olive Oil (only when mixed with relaxer)','Soft & Beautiful','TCB Naturals','Ultra Precise',
  'Other (must confirm contains formaldehyde/phthalates)',
];

$depoAllowedManufacturers = [
  'Pharmacia & Upjohn Company LLC',
  'Greenstone LLC',
  'A-S Medication Solutions',
  'Prasco Laboratories',
  'Preferred Pharmaceuticals Inc.',
];

$input = [
  'campaign' => $_POST['campaign'] ?? 'talc',
  'state' => $_POST['state'] ?? '',
  'case_type' => $_POST['case_type'] ?? 'living', // living|deceased

  // Common
  'dob' => $_POST['dob'] ?? '',
  'diagnosis_date' => $_POST['diagnosis_date'] ?? '',
  'death_date' => $_POST['death_date'] ?? '',
  'discovery_date' => $_POST['discovery_date'] ?? '',

  // Global admin
  'represented' => $_POST['represented'] ?? 'no', // yes|no
  'ssn_confirmed' => $_POST['ssn_confirmed'] ?? 'no', // yes|no
  'inmate' => $_POST['inmate'] ?? 'no', // yes|no

  // TALCUM
  'talc_cancer_type' => $_POST['talc_cancer_type'] ?? '',
  'talc_found_in_ovary' => $_POST['talc_found_in_ovary'] ?? 'yes', // yes|no
  'talc_brca' => $_POST['talc_brca'] ?? 'no', // yes|no
  'talc_perineal_adult_use' => $_POST['talc_perineal_adult_use'] ?? 'yes', // yes|no
  'talc_childhood_only' => $_POST['talc_childhood_only'] ?? 'no', // yes|no
  'talc_use_start' => $_POST['talc_use_start'] ?? '',

  // DEPO
  'depo_meningioma' => $_POST['depo_meningioma'] ?? 'yes', // yes|no
  'depo_product' => $_POST['depo_product'] ?? 'depo', // depo|subq
  'depo_manufacturer' => $_POST['depo_manufacturer'] ?? '',
  'depo_injections' => $_POST['depo_injections'] ?? '2',
  'depo_first_injection' => $_POST['depo_first_injection'] ?? '',
  'depo_in_us' => $_POST['depo_in_us'] ?? 'yes', // yes|no
  'depo_bio_female' => $_POST['depo_bio_female'] ?? 'yes', // yes|no

  // HAIR
  'hair_cancer_type' => $_POST['hair_cancer_type'] ?? '',
  'hair_brand' => $_POST['hair_brand'] ?? '',
  'hair_brand_contains' => $_POST['hair_brand_contains'] ?? 'yes', // yes|no (phthalates/formaldehyde)
  'hair_times_per_year' => $_POST['hair_times_per_year'] ?? '5',
  'hair_years_used' => $_POST['hair_years_used'] ?? '4',
  'hair_first_full_year_start' => $_POST['hair_first_full_year_start'] ?? '',

  // PARAQUAT
  'pq_direct_exposure' => $_POST['pq_direct_exposure'] ?? 'yes', // yes|no
  'pq_exposure_start_year' => $_POST['pq_exposure_start_year'] ?? '1964',
  'pq_license_or_under' => $_POST['pq_license_or_under'] ?? 'yes', // yes|no
  'pq_w2' => $_POST['pq_w2'] ?? 'yes', // yes|no
  'pq_brand_name' => $_POST['pq_brand_name'] ?? 'yes', // yes|no
  'pq_neuro_meds' => $_POST['pq_neuro_meds'] ?? 'yes', // yes|no
  'pq_neurologist' => $_POST['pq_neurologist'] ?? 'yes', // yes|no
  'pq_residential_only' => $_POST['pq_residential_only'] ?? 'no', // yes|no
  'pq_drift' => $_POST['pq_drift'] ?? 'no', // yes|no

  // DEATH record requirement for Talc
  'medical_records_exist' => $_POST['medical_records_exist'] ?? 'yes', // yes|no
];

function runSOLCheck(array $SOL, string $state, string $caseType, ?DateTimeImmutable $diagnosis, ?DateTimeImmutable $death, ?DateTimeImmutable $discovery, int $bufferDays): array {
  // returns [ok, qualified, label, eventDate, expireDate, daysLeft, minQualifyingDate, reason]
  $today = (new DateTimeImmutable('today'))->setTime(0,0,0);

  if (!isset($SOL[$state])) {
    return ['ok'=>false, 'msg'=>'Please select a valid state.'];
  }
  if ($state === 'Georgia') {
    return ['ok'=>true, 'qualified'=>false, 'reason'=>'Disqualified: Georgia is not allowed per criteria.'];
  }

  $row = $SOL[$state];
  $solYears = 0.0;
  $label = '';
  $eventDate = null;

  if ($caseType === 'living') {
    $eventDate = $diagnosis;
    $solYears = (float)$row['pi'];
    $label = "PI SOL ({$solYears} years)";
  } else {
    // deceased
    if ($row['ddr'] === true) {
      $solYears = 10.0;
      $eventDate = $discovery ?: $death;
      $label = "Death Discovery Rule (DDR) (10 years)";
    } else {
      $eventDate = $death;
      $solYears = (float)$row['death'];
      $label = "Death SOL ({$solYears} years)";
    }
  }

  if (!$eventDate) {
    return ['ok'=>false, 'msg'=>'Missing required date for SOL check (diagnosis/death/discovery).'];
  }

  $solDays = daysFromYears($solYears);
  $expire = $eventDate->add(new DateInterval('P'.$solDays.'D'));
  $daysLeft = (int)$today->diff($expire)->format('%r%a');

  $qualified = true;
  $reasons = [];

  if ($expire <= $today) {
    $qualified = false;
    $reasons[] = 'SOL has expired.';
  } elseif ($bufferDays > 0 && $daysLeft <= $bufferDays) {
    $qualified = false;
    $reasons[] = "Within {$bufferDays} days of expiring.";
  }

  $minDays = $solDays - $bufferDays;
  if ($minDays < 0) $minDays = 0;
  $minQualDate = $today->sub(new DateInterval('P'.$minDays.'D'));

  return [
    'ok'=>true,
    'qualified'=>$qualified,
    'label'=>$label,
    'event_date'=>$eventDate,
    'expire_date'=>$expire,
    'days_left'=>$daysLeft,
    'min_qualifying_date'=>$minQualDate,
    'reason'=> $qualified ? 'Meets SOL rules.' : implode(' ', $reasons),
  ];
}

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $campaign = $input['campaign'];
  $state = $input['state'];
  $caseType = $input['case_type'];

  $today = (new DateTimeImmutable('today'))->setTime(0,0,0);

  $dob = dt($input['dob']);
  $dx = dt($input['diagnosis_date']);
  $death = dt($input['death_date']);
  $disc = dt($input['discovery_date']);

  $dq = [];
  $mins = []; // minimum requirements (date-based) to qualify

  // Global: Georgia DQ (applies to all campaigns)
  if ($state === 'Georgia') {
    $dq[] = 'Georgia is an automatic disqualification.';
  }

  // Global admin rules common to most campaigns in your criteria sets
  // (Paraquat also includes not represented, not inmate, SSN confirmed)
  $represented = $input['represented'] === 'yes';
  $ssnConfirmed = $input['ssn_confirmed'] === 'yes';
  $inmate = $input['inmate'] === 'yes';

  // Helper: require field
  $require = function($cond, string $msg) use (&$dq) {
    if (!$cond) $dq[] = $msg;
  };

  // ---- Campaign rules
  if ($campaign === 'talc') {
    // 1) Cancer type + ovarian location
    $require($input['talc_cancer_type'] !== '', 'Select a qualifying ovarian-related cancer type.');
    if ($input['talc_cancer_type'] !== '' && !in_array($input['talc_cancer_type'], $GLOBALS['talcCancerTypes'], true)) {
      $dq[] = 'Cancer type is not in the accepted Talcum list.';
    }
    $require($input['talc_found_in_ovary'] === 'yes', 'Disqualified: Cancer must be found in the ovary (not uterus).');

    // 2) Diagnosis within last 10 years (2015–Present)
    $require((bool)$dx, 'Diagnosis date is required for Talcum.');
    if ($dx) {
      $cutoff2015 = new DateTimeImmutable('2015-01-01');
      $cutoff10y = $today->sub(new DateInterval('P10Y'));
      $cutoff = $cutoff10y > $cutoff2015 ? $cutoff10y : $cutoff2015;
      if ($dx < $cutoff) {
        $dq[] = 'Diagnosis is outside the allowed Talcum window (last 10 years; 2015–Present).';
        $mins[] = ['label'=>'Minimum diagnosis date', 'value'=>$cutoff];
      }
    }

    // 3) Perineal use for at least 4 years before diagnosis
    $useStart = dt($input['talc_use_start']);
    $require((bool)$useStart, 'Talcum: start date of perineal (genital) use is required.');
    $require($input['talc_perineal_adult_use'] === 'yes', 'Disqualified: Adult perineal (genital) use is required.');
    $require($input['talc_childhood_only'] === 'no', 'Disqualified: Childhood-only talc use is not allowed.');
    if ($dx && $useStart) {
      $minDx = addYears($useStart, 4);
      if ($dx < $minDx) {
        $dq[] = 'Disqualified: Must have at least 4 years of talc perineal use before diagnosis.';
        $mins[] = ['label'=>'Minimum diagnosis date (4 years after talc use start)', 'value'=>$minDx];
      }
    }

    // 4) Age 18–70 at diagnosis
    $require((bool)$dob, 'Date of birth is required for Talcum.');
    if ($dob && $dx) {
      $age = calcAge($dob, $dx);
      if ($age < 18 || $age > 70) {
        $dq[] = 'Disqualified: Diagnosis age must be between 18 and 70.';
      }
    }

    // 6) No BRCA1/2
    $require($input['talc_brca'] === 'no', 'Disqualified: BRCA1/BRCA2 genetic disorder not allowed.');

    // 7) No MI or TX
    if ($state === 'Michigan' || $state === 'Texas') {
      $dq[] = 'Disqualified: Talcum cases from Michigan or Texas are not allowed.';
    }

    // 8) If death case and no medical records => DQ
    if ($caseType === 'deceased' && $input['medical_records_exist'] !== 'yes') {
      $dq[] = 'Disqualified: Death case not allowed without medical records.';
    }

    // 9) Not represented
    $require(!$represented, 'Disqualified: Currently represented by an attorney.');

    // 10) SSN confirmed
    $require($ssnConfirmed, 'Disqualified: SSN must be confirmed (not collected).');

    // Talc does NOT specify state SOL usage in your rules,
    // so we do NOT run the SOL chart here unless you want it later.
    $solBlock = null;

  } elseif ($campaign === 'depo') {
    // Must have meningioma after Depo use
    $require($input['depo_meningioma'] === 'yes', 'Disqualified: Must have meningioma diagnosis after Depo use.');

    // Require diagnosis date & DOB
    $require((bool)$dx, 'Diagnosis date is required for Depo-Provera.');
    $require((bool)$dob, 'Date of birth is required for Depo-Provera.');

    // Product use: at least 2 injections
    $inj = (int)$input['depo_injections'];
    if ($inj < 2) $dq[] = 'Disqualified: Must have at least two (2) injections/uses.';

    // Manufacturer (if brand-name Depo-Provera)
    if ($input['depo_product'] === 'depo') {
      // allow either Pfizer brand OR authorized generic manufacturers list
      // We'll accept blank manufacturer if user indicates Pfizer is used via dropdown choice.
      // Here manufacturer is optional but validated if chosen.
      if ($input['depo_manufacturer'] !== '' && !in_array($input['depo_manufacturer'], $depoAllowedManufacturers, true)) {
        $dq[] = 'Disqualified: Manufacturer not in authorized generic list.';
      }
    }

    // Latency: diagnosis >= 2 years after first shot
    $firstShot = dt($input['depo_first_injection']);
    $require((bool)$firstShot, 'Date of first Depo injection is required.');
    if ($firstShot && $dx) {
      $minDx = addYears($firstShot, 2);
      if ($dx < $minDx) {
        $dq[] = 'Disqualified: Diagnosis must be at least 2 years after first injection (latency).';
        $mins[] = ['label'=>'Minimum diagnosis date (2-year latency)', 'value'=>$minDx];
      }
    }

    // Must be post-1992 use in US (we enforce "in US" + first shot >= 1992-01-01)
    $require($input['depo_in_us'] === 'yes', 'Disqualified: Depo injections must have occurred within the United States.');
    if ($firstShot) {
      $minUse = new DateTimeImmutable('1992-01-01');
      if ($firstShot < $minUse) {
        $dq[] = 'Disqualified: Depo use must be post-1992 within the U.S.';
        $mins[] = ['label'=>'Minimum first injection date', 'value'=>$minUse];
      }
    }

    // Geographic DQ list
    $geoDQ = ['Alabama','Louisiana','Kentucky','Tennessee','Texas','Mississippi'];
    if (in_array($state, $geoDQ, true)) {
      $dq[] = 'Disqualified: Depo-Provera does not accept cases from '.$state.'.';
    }

    // Demographics/admin
    $require($input['depo_bio_female'] === 'yes', 'Disqualified: Must be born as a biological female.');

    // Must NOT be born in 1990 or later
    if ($dob) {
      $year = (int)$dob->format('Y');
      if ($year >= 1990) {
        $dq[] = 'Disqualified: Must NOT be born in 1990 or later.';
      }
    }

    $require($ssnConfirmed, 'Disqualified: SSN must be confirmed (not collected).');
    $require(!$represented, 'Disqualified: Currently represented by an attorney.');

    // SOL: State-specific SOL applies; DQ if expired or within 60 days of expiring
    // Use PI SOL based on state + diagnosis date (living/death not specified; we use living PI rule per your Depo note)
    $solBlock = null;
    if ($dx && isset($SOL[$state])) {
      $solBlock = runSOLCheck($SOL, $state, 'living', $dx, null, null, 60);
      if ($solBlock['ok'] && !$solBlock['qualified']) {
        $dq[] = 'Disqualified: '.$solBlock['reason'].' (Depo SOL rule: buffer is 60 days)';
        $mins[] = ['label'=>'Minimum diagnosis date to qualify today (SOL w/ 60-day buffer)', 'value'=>$solBlock['min_qualifying_date']];
      }
    } elseif (!$dx) {
      // already handled
    } else {
      $dq[] = 'Cannot run SOL check without a valid state from the SOL chart.';
    }

  } elseif ($campaign === 'hair') {
    // Diagnosis within last 10 years
    $require((bool)$dx, 'Diagnosis date is required for Hair Relaxer.');
    if ($dx) {
      $cutoff = $today->sub(new DateInterval('P10Y'));
      if ($dx < $cutoff) {
        $dq[] = 'Disqualified: Diagnosis must be within the last 10 years.';
        $mins[] = ['label'=>'Minimum diagnosis date (last 10 years)', 'value'=>$cutoff];
      }
    }

    // Cancer type
    $require($input['hair_cancer_type'] !== '', 'Select a qualifying cancer type for Hair Relaxer.');
    if ($input['hair_cancer_type'] !== '' && !in_array($input['hair_cancer_type'], $hairCancers, true)) {
      $dq[] = 'Disqualified: Cancer type not accepted for Hair Relaxer.';
    }

    // Age <=55 at diagnosis
    $require((bool)$dob, 'Date of birth is required for Hair Relaxer.');
    if ($dob && $dx) {
      $age = calcAge($dob, $dx);
      if ($age > 55) $dq[] = 'Disqualified: Diagnosis age must be 55 or younger.';
    }

    // Product use: 5+ times/year for at least 4 years
    $times = (int)$input['hair_times_per_year'];
    $yrsUsed = (int)$input['hair_years_used'];
    if ($times < 5) $dq[] = 'Disqualified: Must use relaxer 5+ times per year.';
    if ($yrsUsed < 4) $dq[] = 'Disqualified: Must have used relaxer for at least 4 years.';

    // Latency: 4+ years between first full year of use and diagnosis
    $fullYearStart = dt($input['hair_first_full_year_start']);
    $require((bool)$fullYearStart, 'Hair Relaxer: First full year of product use start date is required.');
    if ($dx && $fullYearStart) {
      $minDx = addYears($fullYearStart, 4);
      if ($dx < $minDx) {
        $dq[] = 'Disqualified: Must have at least 4 years of latency between first full year of use and diagnosis.';
        $mins[] = ['label'=>'Minimum diagnosis date (4-year latency)', 'value'=>$minDx];
      }
    }

    // Not inmate
    $require(!$inmate, 'Disqualified: Current inmate cases are not accepted.');

    // SSN confirmed
    $require($ssnConfirmed, 'Disqualified: SSN must be confirmed (not collected).');

    // Not represented
    $require(!$represented, 'Disqualified: Currently represented by an attorney.');

    // Brand must be known + contains phthalates or formaldehyde
    $require($input['hair_brand'] !== '', 'Disqualified: Must know the brand used.');
    if ($input['hair_brand'] !== '' && !in_array($input['hair_brand'], $hairBrands, true)) {
      $dq[] = 'Disqualified: Brand selection is invalid.';
    }
    $require($input['hair_brand_contains'] === 'yes', 'Disqualified: Brand must contain formaldehyde or phthalates.');

    // For death cases: death caused by cancer
    if ($caseType === 'deceased') {
      $require((bool)$death, 'Death date is required for death cases.');
      $cause = $_POST['hair_death_caused_by_cancer'] ?? 'no';
      $require($cause === 'yes', 'Disqualified: For death cases, death must be caused by the cancer.');
    }

    // Hair Relaxer rules did not specify using state SOL chart, so not run here.
    $solBlock = null;

  } elseif ($campaign === 'paraquat') {
    // No deceased cases accepted
    if ($caseType === 'deceased') $dq[] = 'Disqualified: Paraquat does not accept deceased cases.';

    // Diagnosis required + must be Parkinson's after exposure
    $require((bool)$dx, 'Diagnosis date is required for Paraquat.');
    $require($input['pq_direct_exposure'] === 'yes', 'Disqualified: Must have direct Paraquat exposure (used/mixed/applied/transferred/plant work).');

    // Diagnosis age between 40 and 60
    $require((bool)$dob, 'Date of birth is required for Paraquat.');
    if ($dob && $dx) {
      $age = calcAge($dob, $dx);
      if ($age < 40 || $age > 60) $dq[] = 'Disqualified: PD diagnosis age must be between 40 and 60.';
    }

    // Exposure after 1963
    $expYear = (int)$input['pq_exposure_start_year'];
    if ($expYear <= 1963) {
      $dq[] = 'Disqualified: Exposure must have occurred after 1963.';
      $mins[] = ['label'=>'Minimum exposure start year', 'value'=>new DateTimeImmutable('1964-01-01')];
    }

    // License / worked under someone with one
    $require($input['pq_license_or_under'] === 'yes', 'Disqualified: Must have a certified/restricted pesticide license OR worked under someone who had one.');

    // W-2 worker
    $require($input['pq_w2'] === 'yes', 'Disqualified: Must be a W-2 worker.');

    // Brand-name Paraquat only
    $require($input['pq_brand_name'] === 'yes', 'Disqualified: Must have used brand-name Paraquat products (not generics).');

    // SSN confirmed
    $require($ssnConfirmed, 'Disqualified: SSN must be confirmed (not collected).');

    // Not represented
    $require(!$represented, 'Disqualified: Currently represented by an attorney or another tort with same diagnosis.');

    // Not inmate
    $require(!$inmate, 'Disqualified: Current inmate cases are not accepted.');

    // PD meds by neurologist
    $require($input['pq_neuro_meds'] === 'yes', 'Disqualified: Must be prescribed and using PD medications.');
    $require($input['pq_neurologist'] === 'yes', 'Disqualified: PD medications must be prescribed by a neurologist.');

    // No residential-only and no drift
    $require($input['pq_residential_only'] === 'no', 'Disqualified: No residential-use-only cases.');
    $require($input['pq_drift'] === 'no', 'Disqualified: No drift cases.');

    // Paraquat rules did not specify using state SOL chart, so not run here.
    $solBlock = null;
  } else {
    $dq[] = 'Invalid campaign selected.';
    $solBlock = null;
  }

  // Final decision
  $qualified = count($dq) === 0;

  $result = [
    'qualified' => $qualified,
    'campaign' => $campaign,
    'campaign_label' => $campaigns[$campaign] ?? 'Unknown',
    'state' => $state,
    'case_type' => $caseType,
    'today' => $today,
    'dx' => $dx,
    'dob' => $dob,
    'death' => $death,
    'dq' => $dq,
    'mins' => $mins,
    'solBlock' => $solBlock,
  ];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>SOL Checker</title>
  <style>
    :root{
      --bg:#0b1220; --card:#111a2e; --border:rgba(255,255,255,.10);
      --text:#e8eefc; --muted:rgba(232,238,252,.78);
      --good:#22c55e; --bad:#ef4444; --warn:#f59e0b; --accent:#4f7cff;
    }
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;margin:0;background:var(--bg);color:var(--text)}
    .wrap{max-width:1080px;margin:0 auto;padding:26px}
    .header{display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap}
    h1{margin:0;font-size:22px;letter-spacing:.2px}
    .sub{margin:6px 0 0;color:var(--muted);font-size:13px}
    .card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:18px;margin-top:16px}
    .grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .grid3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
    @media (max-width:860px){ .grid2,.grid3{grid-template-columns:1fr} }
    label{display:block;font-size:12px;color:var(--muted);margin:10px 0 6px}
    select,input{width:100%;padding:10px;border-radius:12px;border:1px solid rgba(255,255,255,.15);background:#0b1220;color:var(--text)}
    .btn{display:inline-block;margin-top:14px;background:var(--accent);color:#081026;border:none;padding:10px 14px;border-radius:12px;font-weight:800;cursor:pointer}
    .pill{display:inline-block;padding:7px 11px;border-radius:999px;font-size:12px;font-weight:900}
    .good{background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.35);color:#a7f3d0}
    .bad{background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.35);color:#fecaca}
    .warn{background:rgba(245,158,11,.15);border:1px solid rgba(245,158,11,.35);color:#fde68a}
    .hr{height:1px;background:var(--border);margin:12px 0}
    .note{font-size:12px;color:var(--muted);line-height:1.55}
    .sectionTitle{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .sectionTitle strong{font-size:13px}
    .list{margin:8px 0 0;padding-left:18px;color:var(--text)}
    .list li{margin:6px 0}
    .kpi{padding:12px;border-radius:14px;border:1px solid rgba(255,255,255,.10);background:rgba(255,255,255,.03)}
    .kpi .t{font-size:12px;color:var(--muted)}
    .kpi .v{font-size:15px;font-weight:900;margin-top:3px}
    .tabs{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
    .tab{padding:8px 10px;border-radius:999px;border:1px solid rgba(255,255,255,.14);color:var(--muted);cursor:pointer;font-size:12px;font-weight:800;background:rgba(255,255,255,.03)}
    .tab.active{border-color:rgba(79,124,255,.55);color:var(--text);background:rgba(79,124,255,.10)}
    .hide{display:none}
    .checkboxRow{display:flex;gap:10px;align-items:center;margin-top:10px}
    .checkboxRow input{width:auto}
    .mini{font-size:12px;color:var(--muted)}
    .date-wrap{
  position: relative;
  display: flex;
  gap: 10px;
  align-items: center;
}

.date-text{
  width: 100%;
  padding: 12px 44px 12px 12px;
  border-radius: 12px;
  border: 1px solid rgba(255,255,255,.15);
  background: #0b1220;
  color: var(--text);
  font-size: 15px;
}

.date-text::placeholder{
  color: rgba(232,238,252,.45);
}

.date-btn{
  position: absolute;
  right: 10px;
  width: 34px;
  height: 34px;
  border-radius: 10px;
  border: 1px solid rgba(255,255,255,.14);
  background: rgba(255,255,255,.06);
  cursor: pointer;
  display: grid;
  place-items: center;
}

.date-btn:hover{
  background: rgba(255,255,255,.10);
}

.date-btn svg{
  width: 16px;
  height: 16px;
  opacity: .9;
}

/* Hidden date input (used only to open native picker + hold YYYY-MM-DD) */
.date-native{
  position:absolute;
  left:-9999px;
  width:1px;
  height:1px;
  opacity:0;
  pointer-events:none;
}

  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="header">
        <div>
          <h1>SOL Checker + Campaign Rules</h1>
          <div class="sub">Select a campaign, enter state + required dates, and get a pass/fail decision with minimum qualifying thresholds.</div>
        </div>
      </div>

      <form method="post">
        <div class="grid3">
          <div>
            <label>Campaign</label>
            <select name="campaign" id="campaign" required>
              <?php foreach ($campaigns as $k=>$v): ?>
                <option value="<?=h($k)?>" <?=($input['campaign']===$k?'selected':'')?>><?=h($v)?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>State</label>
            <select name="state" required>
              <option value="">Select a state/territory</option>
              <?php foreach ($states as $s): ?>
                <option value="<?=h($s)?>" <?=($input['state']===$s?'selected':'')?>><?=h($s)?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Case Type</label>
            <select name="case_type" id="case_type">
              <option value="living" <?=($input['case_type']==='living'?'selected':'')?>>Living</option>
              <option value="deceased" <?=($input['case_type']==='deceased'?'selected':'')?>>Deceased</option>
            </select>
          </div>
        </div>

        <div class="hr"></div>

        <div class="sectionTitle">
          <strong>Common Inputs</strong>
          <span class="mini">Used for age & basic campaign checks</span>
        </div>

        <div class="grid3">
          <div>
            <label>Date of Birth</label>
<div class="date-wrap">
  <input
    class="date-text"
    type="text"
    inputmode="numeric"
    placeholder="MM/DD/YYYY"
    data-text-for="dob"
    value="<?=h(isset($_POST['dob_mdy']) ? $_POST['dob_mdy'] : '')?>"
  />
  <button class="date-btn" type="button" data-open-native="dob" aria-label="Open calendar">
    <svg viewBox="0 0 24 24" fill="none">
      <path d="M7 2v2M17 2v2M3.5 9h17M5 6h14a1.5 1.5 0 0 1 1.5 1.5V19A2 2 0 0 1 18.5 21h-13A2 2 0 0 1 3.5 19V7.5A1.5 1.5 0 0 1 5 6Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
    </svg>
  </button>
  <input class="date-native" type="date" name="dob" id="dob" value="<?=h($input['dob'])?>">
  <input type="hidden" name="dob_mdy" value="<?=h(isset($_POST['dob_mdy']) ? $_POST['dob_mdy'] : '')?>">
</div>

          </div>
          <div>
            <label>Diagnosis Date</label>
<div class="date-wrap">
  <input
    class="date-text"
    type="text"
    inputmode="numeric"
    placeholder="MM/DD/YYYY"
    data-text-for="diagnosis_date"
    value="<?=h(isset($_POST['diagnosis_date_mdy']) ? $_POST['diagnosis_date_mdy'] : '')?>"
  />
  <button class="date-btn" type="button" data-open-native="diagnosis_date" aria-label="Open calendar">
    <svg viewBox="0 0 24 24" fill="none">
      <path d="M7 2v2M17 2v2M3.5 9h17M5 6h14a1.5 1.5 0 0 1 1.5 1.5V19A2 2 0 0 1 18.5 21h-13A2 2 0 0 1 3.5 19V7.5A1.5 1.5 0 0 1 5 6Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
    </svg>
  </button>
  <input class="date-native" type="date" name="diagnosis_date" id="diagnosis_date" value="<?=h($input['diagnosis_date'])?>">
  <input type="hidden" name="diagnosis_date_mdy" value="<?=h(isset($_POST['diagnosis_date_mdy']) ? $_POST['diagnosis_date_mdy'] : '')?>">
</div>

          </div>
          <div>
            <label>Death Date (only if deceased)</label>
<div class="date-wrap">
  <input
    class="date-text"
    type="text"
    inputmode="numeric"
    placeholder="MM/DD/YYYY"
    data-text-for="death_date"
    value="<?=h(isset($_POST['death_date_mdy']) ? $_POST['death_date_mdy'] : '')?>"
  />
  <button class="date-btn" type="button" data-open-native="death_date" aria-label="Open calendar">
    <svg viewBox="0 0 24 24" fill="none">
      <path d="M7 2v2M17 2v2M3.5 9h17M5 6h14a1.5 1.5 0 0 1 1.5 1.5V19A2 2 0 0 1 18.5 21h-13A2 2 0 0 1 3.5 19V7.5A1.5 1.5 0 0 1 5 6Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
    </svg>
  </button>
  <input class="date-native" type="date" name="death_date" id="death_date" value="<?=h($input['death_date'])?>">
  <input type="hidden" name="death_date_mdy" value="<?=h(isset($_POST['death_date_mdy']) ? $_POST['death_date_mdy'] : '')?>">
</div>

          </div>
        </div>

        <div class="grid3">
          <div>
            <label>Currently represented by an attorney?</label>
            <select name="represented">
              <option value="no" <?=($input['represented']==='no'?'selected':'')?>>No</option>
              <option value="yes" <?=($input['represented']==='yes'?'selected':'')?>>Yes</option>
            </select>
          </div>
          <div>
            <label>Valid U.S. SSN confirmed? (not collected)</label>
            <select name="ssn_confirmed">
              <option value="no" <?=($input['ssn_confirmed']==='no'?'selected':'')?>>No</option>
              <option value="yes" <?=($input['ssn_confirmed']==='yes'?'selected':'')?>>Yes</option>
            </select>
          </div>
          <div>
            <label>Currently an inmate (prison/jail)?</label>
            <select name="inmate">
              <option value="no" <?=($input['inmate']==='no'?'selected':'')?>>No</option>
              <option value="yes" <?=($input['inmate']==='yes'?'selected':'')?>>Yes</option>
            </select>
          </div>
        </div>

        <div class="hr"></div>

        <div class="tabs">
          <div class="tab active" data-tab="talc_tab">Talcum</div>
          <div class="tab" data-tab="depo_tab">Depo-Provera</div>
          <div class="tab" data-tab="hair_tab">Hair Relaxer</div>
          <div class="tab" data-tab="paraquat_tab">Paraquat</div>
        </div>

        <!-- TALC -->
        <div id="talc_tab" class="card" style="margin-top:12px;">
          <div class="sectionTitle"><strong>Talcum Rules</strong><span class="mini">Ovarian-only + 10y window + 4y use</span></div>

          <div class="grid2">
            <div>
              <label>Qualifying Cancer Type</label>
              <select name="talc_cancer_type">
                <option value="">Select</option>
                <?php foreach ($talcCancerTypes as $t): ?>
                  <option value="<?=h($t)?>" <?=($input['talc_cancer_type']===$t?'selected':'')?>><?=h($t)?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label>Cancer found in ovary (NOT uterus)?</label>
              <select name="talc_found_in_ovary">
                <option value="yes" <?=($input['talc_found_in_ovary']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['talc_found_in_ovary']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
          </div>

          <div class="grid3">
            <div>
              <label>Adult perineal (genital) talc use?</label>
              <select name="talc_perineal_adult_use">
                <option value="yes" <?=($input['talc_perineal_adult_use']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['talc_perineal_adult_use']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
            <div>
              <label>Childhood-only talc use?</label>
              <select name="talc_childhood_only">
                <option value="no" <?=($input['talc_childhood_only']==='no'?'selected':'')?>>No</option>
                <option value="yes" <?=($input['talc_childhood_only']==='yes'?'selected':'')?>>Yes</option>
              </select>
            </div>
            <div>
              <label>Talc perineal use start date</label>
              <input type="date" name="talc_use_start" value="<?=h($input['talc_use_start'])?>" />
            </div>
          </div>

          <div class="grid3">
            <div>
              <label>BRCA1/BRCA2 genetic disorder?</label>
              <select name="talc_brca">
                <option value="no" <?=($input['talc_brca']==='no'?'selected':'')?>>No</option>
                <option value="yes" <?=($input['talc_brca']==='yes'?'selected':'')?>>Yes</option>
              </select>
            </div>
            <div>
              <label>If deceased: medical records exist?</label>
              <select name="medical_records_exist">
                <option value="yes" <?=($input['medical_records_exist']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['medical_records_exist']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
            <div class="note">
              Talcum auto-DQ: Michigan, Texas • Age 18–70 at diagnosis • Dx within last 10y (2015–Present) • 4y perineal use pre-dx • No BRCA • Not represented • SSN confirmed.
            </div>
          </div>
        </div>

        <!-- DEPO -->
        <div id="depo_tab" class="card hide" style="margin-top:12px;">
          <div class="sectionTitle"><strong>Depo-Provera Rules</strong><span class="mini">Includes SOL (60-day buffer)</span></div>

          <div class="grid3">
            <div>
              <label>Meningioma diagnosis after Depo use?</label>
              <select name="depo_meningioma">
                <option value="yes" <?=($input['depo_meningioma']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['depo_meningioma']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
            <div>
              <label>Product</label>
              <select name="depo_product">
                <option value="depo" <?=($input['depo_product']==='depo'?'selected':'')?>>Depo-Provera</option>
                <option value="subq" <?=($input['depo_product']==='subq'?'selected':'')?>>Depo-SubQ Provera</option>
              </select>
            </div>
            <div>
              <label>Number of injections/uses</label>
              <input type="number" min="0" name="depo_injections" value="<?=h((string)$input['depo_injections'])?>" />
            </div>
          </div>

          <div class="grid3">
            <div>
              <label>Date of first injection</label>
              <input type="date" name="depo_first_injection" value="<?=h($input['depo_first_injection'])?>" />
            </div>
            <div>
              <label>Injections occurred within the U.S.?</label>
              <select name="depo_in_us">
                <option value="yes" <?=($input['depo_in_us']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['depo_in_us']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
            <div>
              <label>Biological female?</label>
              <select name="depo_bio_female">
                <option value="yes" <?=($input['depo_bio_female']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['depo_bio_female']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
          </div>

          <div class="grid2">
            <div>
              <label>Authorized generic manufacturer (optional)</label>
              <select name="depo_manufacturer">
                <option value="">(Blank / Pfizer brand-name)</option>
                <?php foreach ($depoAllowedManufacturers as $m): ?>
                  <option value="<?=h($m)?>" <?=($input['depo_manufacturer']===$m?'selected':'')?>><?=h($m)?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="note">
              Depo auto-DQ states: AL, LA, KY, TN, TX, MS • Latency: dx ≥ 2y after first shot • Use post-1992 • SOL uses state PI SOL with 60-day buffer • Not born 1990+ • Not represented • SSN confirmed.
            </div>
          </div>
        </div>

        <!-- HAIR -->
        <div id="hair_tab" class="card hide" style="margin-top:12px;">
          <div class="sectionTitle"><strong>Hair Relaxer Rules</strong><span class="mini">10y window + age ≤55 + 4y latency</span></div>

          <div class="grid3">
            <div>
              <label>Qualifying Cancer Type</label>
              <select name="hair_cancer_type">
                <option value="">Select</option>
                <?php foreach ($hairCancers as $c): ?>
                  <option value="<?=h($c)?>" <?=($input['hair_cancer_type']===$c?'selected':'')?>><?=h($c)?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label>Brand used</label>
              <select name="hair_brand">
                <option value="">Select</option>
                <?php foreach ($hairBrands as $b): ?>
                  <option value="<?=h($b)?>" <?=($input['hair_brand']===$b?'selected':'')?>><?=h($b)?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label>Brand contains formaldehyde or phthalates?</label>
              <select name="hair_brand_contains">
                <option value="yes" <?=($input['hair_brand_contains']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['hair_brand_contains']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
          </div>

          <div class="grid3">
            <div>
              <label>Uses per year (must be 5+)</label>
              <input type="number" min="0" name="hair_times_per_year" value="<?=h((string)$input['hair_times_per_year'])?>" />
            </div>
            <div>
              <label>Years used (must be 4+)</label>
              <input type="number" min="0" name="hair_years_used" value="<?=h((string)$input['hair_years_used'])?>" />
            </div>
            <div>
              <label>First full year of use start date</label>
              <input type="date" name="hair_first_full_year_start" value="<?=h($input['hair_first_full_year_start'])?>" />
            </div>
          </div>

          <div class="grid2">
            <div>
              <label>If deceased: death caused by cancer?</label>
              <select name="hair_death_caused_by_cancer">
                <option value="no" <?=(($_POST['hair_death_caused_by_cancer'] ?? 'no')==='no'?'selected':'')?>>No</option>
                <option value="yes" <?=(($_POST['hair_death_caused_by_cancer'] ?? 'no')==='yes'?'selected':'')?>>Yes</option>
              </select>
            </div>
            <div class="note">
              Hair Relaxer: dx within last 10y • age at dx ≤55 • 5+ uses/year for 4+ years • latency ≥4y from first full year • not inmate • not represented • SSN confirmed • brand known + contains formaldehyde/phthalates.
            </div>
          </div>
        </div>

        <!-- PARAQUAT -->
        <div id="paraquat_tab" class="card hide" style="margin-top:12px;">
          <div class="sectionTitle"><strong>Paraquat Rules</strong><span class="mini">Occupational exposure only • no death cases</span></div>

          <div class="grid3">
            <div>
              <label>Direct Paraquat exposure?</label>
              <select name="pq_direct_exposure">
                <option value="yes" <?=($input['pq_direct_exposure']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['pq_direct_exposure']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
            <div>
              <label>Exposure start year (must be after 1963)</label>
              <input type="number" min="1900" max="2100" name="pq_exposure_start_year" value="<?=h((string)$input['pq_exposure_start_year'])?>" />
            </div>
            <div>
              <label>License OR worked under license holder?</label>
              <select name="pq_license_or_under">
                <option value="yes" <?=($input['pq_license_or_under']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['pq_license_or_under']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
          </div>

          <div class="grid3">
            <div>
              <label>W-2 worker?</label>
              <select name="pq_w2">
                <option value="yes" <?=($input['pq_w2']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['pq_w2']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
            <div>
              <label>Brand-name Paraquat (not generic)?</label>
              <select name="pq_brand_name">
                <option value="yes" <?=($input['pq_brand_name']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['pq_brand_name']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
            <div>
              <label>Prescribed PD meds?</label>
              <select name="pq_neuro_meds">
                <option value="yes" <?=($input['pq_neuro_meds']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['pq_neuro_meds']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
          </div>

          <div class="grid3">
            <div>
              <label>Prescribed by neurologist?</label>
              <select name="pq_neurologist">
                <option value="yes" <?=($input['pq_neurologist']==='yes'?'selected':'')?>>Yes</option>
                <option value="no" <?=($input['pq_neurologist']==='no'?'selected':'')?>>No</option>
              </select>
            </div>
            <div>
              <label>Residential use only?</label>
              <select name="pq_residential_only">
                <option value="no" <?=($input['pq_residential_only']==='no'?'selected':'')?>>No</option>
                <option value="yes" <?=($input['pq_residential_only']==='yes'?'selected':'')?>>Yes</option>
              </select>
            </div>
            <div>
              <label>Drift case?</label>
              <select name="pq_drift">
                <option value="no" <?=($input['pq_drift']==='no'?'selected':'')?>>No</option>
                <option value="yes" <?=($input['pq_drift']==='yes'?'selected':'')?>>Yes</option>
              </select>
            </div>
          </div>

          <div class="note">
            Paraquat: dx age 40–60 • exposure after 1963 • direct exposure only • license/under license • W-2 • brand-name only • SSN confirmed • not represented • not inmate • PD meds prescribed by neurologist • no residential-only • no drift • no death cases.
          </div>
        </div>

        <button class="btn" type="submit">Check Qualification</button>
      </form>
    </div>

    <?php if ($result): ?>
      <div class="card">
        <?php if ($result['qualified']): ?>
          <span class="pill good">QUALIFIED</span>
        <?php else: ?>
          <span class="pill bad">DISQUALIFIED</span>
        <?php endif; ?>

        <div class="hr"></div>

        <div class="grid3">
          <div class="kpi">
            <div class="t">Campaign</div>
            <div class="v"><?=h($result['campaign_label'])?></div>
          </div>
          <div class="kpi">
            <div class="t">State</div>
            <div class="v"><?=h($result['state'] ?: '-')?></div>
          </div>
          <div class="kpi">
            <div class="t">Case Type</div>
            <div class="v"><?=h($result['case_type']==='living'?'Living':'Deceased')?></div>
          </div>
        </div>

        <div class="grid3" style="margin-top:10px;">
          <div class="kpi">
            <div class="t">DOB</div>
            <div class="v"><?=h(fmt($result['dob']))?></div>
          </div>
          <div class="kpi">
            <div class="t">Diagnosis Date</div>
            <div class="v"><?=h(fmt($result['dx']))?></div>
          </div>
          <div class="kpi">
            <div class="t">Death Date</div>
            <div class="v"><?=h(fmt($result['death']))?></div>
          </div>
        </div>

        <?php if (!$result['qualified']): ?>
          <div class="hr"></div>
          <div class="sectionTitle"><strong>Disqualification Reasons</strong></div>
          <ul class="list">
            <?php foreach ($result['dq'] as $r): ?>
              <li><?=h($r)?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <?php if (!empty($result['mins'])): ?>
          <div class="hr"></div>
          <span class="pill warn">Minimum Requirements to Qualify (date-based)</span>
          <ul class="list">
            <?php foreach ($result['mins'] as $m): ?>
              <li><strong><?=h($m['label'])?>:</strong> <?=h(fmt($m['value']))?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <?php if (is_array($result['solBlock'])): ?>
          <div class="hr"></div>
          <div class="sectionTitle"><strong>SOL Check (Depo only)</strong></div>
          <?php if ($result['solBlock']['ok']): ?>
            <?php if ($result['solBlock']['qualified']): ?>
              <span class="pill good">SOL PASS</span>
            <?php else: ?>
              <span class="pill bad">SOL FAIL</span>
            <?php endif; ?>
            <div class="grid3" style="margin-top:10px;">
              <div class="kpi"><div class="t">SOL Used</div><div class="v"><?=h($result['solBlock']['label'])?></div></div>
              <div class="kpi"><div class="t">Expiration</div><div class="v"><?=h(fmt($result['solBlock']['expire_date']))?></div></div>
              <div class="kpi"><div class="t">Days Left</div><div class="v"><?=h((string)$result['solBlock']['days_left'])?></div></div>
            </div>
            <div class="note" style="margin-top:10px;">
              Depo rule applied: DQ if expired OR within <strong>60</strong> days of expiring.
            </div>
          <?php else: ?>
            <span class="pill bad">SOL NOT RUN</span>
            <div class="note" style="margin-top:10px;"><?=h($result['solBlock']['msg'] ?? 'Could not run SOL.')?></div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="card">
      <div class="note">
        <strong>Global SOL note:</strong> Georgia is always disqualified. Only Depo-Provera runs the state SOL chart here (with a 60-day buffer) because that’s the only campaign in your ruleset that explicitly requires SOL.
      </div>
    </div>
  </div>

  <script>
    // Tab switching + auto-open correct tab based on selected campaign
    const tabs = document.querySelectorAll('.tab');
    const panels = {
      talc: document.getElementById('talc_tab'),
      depo: document.getElementById('depo_tab'),
      hair: document.getElementById('hair_tab'),
      paraquat: document.getElementById('paraquat_tab'),
    };

    function setActive(campaign){
      tabs.forEach(t => t.classList.remove('active'));
      Object.values(panels).forEach(p => p.classList.add('hide'));

      const map = {talc:'talc_tab', depo:'depo_tab', hair:'hair_tab', paraquat:'paraquat_tab'};
      const id = map[campaign] || 'talc_tab';

      document.querySelector(`.tab[data-tab="${id}"]`)?.classList.add('active');
      document.getElementById(id)?.classList.remove('hide');
    }

    tabs.forEach(t => {
      t.addEventListener('click', () => {
        const tabId = t.getAttribute('data-tab');
        const reverse = {talc_tab:'talc', depo_tab:'depo', hair_tab:'hair', paraquat_tab:'paraquat'};
        const c = reverse[tabId] || 'talc';
        document.getElementById('campaign').value = c;
        setActive(c);
      });
    });

    document.getElementById('campaign').addEventListener('change', (e) => {
      setActive(e.target.value);
    });

    // initial
    setActive(document.getElementById('campaign').value);
    
  function pad2(n){ return String(n).padStart(2,'0'); }

  function ymdToMdy(ymd){
    if(!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '';
    const [y,m,d] = ymd.split('-');
    return `${m}/${d}/${y}`;
  }

  function mdyToYmd(mdy){
    if(!mdy) return '';
    // allow messy input: 1/2/2023, 01-02-2023, 01022023 etc.
    mdy = mdy.trim();

    // If user pasted 8 digits like 01022023
    if(/^\d{8}$/.test(mdy)){
      const mm = mdy.slice(0,2), dd = mdy.slice(2,4), yyyy = mdy.slice(4,8);
      return `${yyyy}-${mm}-${dd}`;
    }

    // normalize separators
    mdy = mdy.replace(/[-.]/g,'/');
    const parts = mdy.split('/').map(x => x.trim()).filter(Boolean);
    if(parts.length !== 3) return '';

    let [mm,dd,yyyy] = parts;
    if(yyyy.length === 2) yyyy = '20' + yyyy; // naive but useful

    mm = pad2(mm);
    dd = pad2(dd);

    if(!/^\d{2}$/.test(mm) || !/^\d{2}$/.test(dd) || !/^\d{4}$/.test(yyyy)) return '';
    const y = Number(yyyy), m = Number(mm), d = Number(dd);
    if(m < 1 || m > 12 || d < 1 || d > 31 || y < 1900 || y > 2100) return '';

    return `${yyyy}-${mm}-${dd}`;
  }

  function attachDateWidget(textInput){
    const key = textInput.getAttribute('data-text-for');
    const native = document.getElementById(key);
    const hiddenMdy = document.querySelector(`input[name="${key}_mdy"]`);
    const openBtn = document.querySelector(`[data-open-native="${key}"]`);

    // If server has YYYY-MM-DD value, show MM/DD/YYYY in text box
    if(native && native.value && !textInput.value){
      textInput.value = ymdToMdy(native.value);
      if(hiddenMdy) hiddenMdy.value = textInput.value;
    }

    // typing/paste in text box -> update native date
    textInput.addEventListener('input', () => {
      // auto-insert slashes while typing digits
      let v = textInput.value.replace(/[^\d]/g,'');
      if(v.length >= 3) v = v.slice(0,2) + '/' + v.slice(2);
      if(v.length >= 6) v = v.slice(0,5) + '/' + v.slice(5,9);
      textInput.value = v;

      if(hiddenMdy) hiddenMdy.value = textInput.value;

      const ymd = mdyToYmd(textInput.value);
      if(native){
        native.value = ymd || '';
      }
    });

    // native picker -> update text box
    if(native){
      native.addEventListener('change', () => {
        textInput.value = ymdToMdy(native.value);
        if(hiddenMdy) hiddenMdy.value = textInput.value;
      });
    }

    // open picker button
    if(openBtn && native){
      openBtn.addEventListener('click', () => {
        // showPicker works in modern Chromium; fallback to focus+click
        if(native.showPicker) native.showPicker();
        else { native.focus(); native.click(); }
      });
    }
  }

  document.querySelectorAll('.date-text[data-text-for]').forEach(attachDateWidget);
  </script>
</body>
</html>
