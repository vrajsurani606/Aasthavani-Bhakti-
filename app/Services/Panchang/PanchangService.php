<?php

namespace App\Services\Panchang;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class PanchangService
{
    private const SYNODIC_MONTH = 29.530588853;
    private const SIDEREAL_MONTH = 27.32166155;
    // Known New Moon (J2000 reference): 2000-01-06 18:14:00 UTC
    private const REF_NEW_MOON_UNIX = 947182440;

    public function getPanchang(string $dateStr, float $lat, float $lng, string $tz, string $lang): array
    {
        $lang = in_array($lang, ['en', 'hi', 'gu'], true) ? $lang : 'en';
        $cacheKey = sprintf('panchang:%s:%.4f:%.4f:%s:%s', $dateStr, $lat, $lng, $tz, $lang);

        return Cache::remember($cacheKey, now()->addHours(24), function () use ($dateStr, $lat, $lng, $tz, $lang) {
            return $this->compute($dateStr, $lat, $lng, $tz, $lang);
        });
    }

    public function getTodaySummary(string $dateStr, float $lat, float $lng, string $tz, string $lang): array
    {
        $full = $this->getPanchang($dateStr, $lat, $lng, $tz, $lang);

        return [
            'date' => $full['date'],
            'tithi' => $full['day_summary']['tithi_title'],
            'nakshatra' => $full['detailed_panchang']['nakshatra']['name'],
            'sunrise' => $full['sun_moon']['sunrise'],
            'sunset' => $full['sun_moon']['sunset'],
            'abhijit_muhurat' => $full['muhurat']['shubh_kaal']['abhijit_muhurat'],
            'rahukaal' => $full['muhurat']['ashubh_kaal']['rahukaal'],
        ];
    }

    private function compute(string $dateStr, float $lat, float $lng, string $tz, string $lang): array
    {
        $dt = CarbonImmutable::parse($dateStr, $tz)->setTime(6, 0, 0);
        $noonTs = $dt->setTime(12, 0, 0)->getTimestamp();

        $sunInfo = date_sun_info($noonTs, $lat, $lng);
        $sunriseTs = is_int($sunInfo['sunrise'] ?? null) ? $sunInfo['sunrise'] : $dt->setTime(6, 30)->getTimestamp();
        $sunsetTs = is_int($sunInfo['sunset'] ?? null) ? $sunInfo['sunset'] : $dt->setTime(18, 15)->getTimestamp();

        $sunrise = CarbonImmutable::createFromTimestamp($sunriseTs, $tz);
        $sunset = CarbonImmutable::createFromTimestamp($sunsetTs, $tz);

        // Synodic lunar age in days [0, 29.530588...)
        $daysSinceRef = ($sunriseTs - self::REF_NEW_MOON_UNIX) / 86400.0;
        $lunarAge = fmod($daysSinceRef, self::SYNODIC_MONTH);
        if ($lunarAge < 0) {
            $lunarAge += self::SYNODIC_MONTH;
        }

        // Tithi (1..30)
        $tithiLen = self::SYNODIC_MONTH / 30.0;
        $tithiIndex = (int) floor($lunarAge / $tithiLen) + 1; // 1..30
        $isShukla = $tithiIndex <= 15;
        $tithiInPaksha = $isShukla ? $tithiIndex : ($tithiIndex - 15);
        $tithiRemainHours = (($tithiIndex * $tithiLen) - $lunarAge) * 24.0;
        $tithiEnd = $sunrise->addMinutes((int) round($tithiRemainHours * 60));
        $tithiStart = $tithiEnd->subMinutes((int) round($tithiLen * 24 * 60));

        // Next Purnima (day ~14.765) & Next Amavasya (day ~29.53)
        $purnimaTarget = self::SYNODIC_MONTH / 2.0;
        $daysToPurnima = $lunarAge <= $purnimaTarget
            ? ($purnimaTarget - $lunarAge)
            : (self::SYNODIC_MONTH - $lunarAge + $purnimaTarget);
        $daysToAmavasya = self::SYNODIC_MONTH - $lunarAge;
        $nextPurnima = $sunrise->addMinutes((int) round($daysToPurnima * 1440));
        $nextAmavasya = $sunrise->addMinutes((int) round($daysToAmavasya * 1440));

        // Moonrise & Moonset approximation based on lunar age
        $moonrise = $sunrise->addMinutes((int) round(($lunarAge / self::SYNODIC_MONTH) * 1440));
        $moonset = $moonrise->addHours(11)->addMinutes(40);

        // Nakshatra (1..27)
        $siderealAge = fmod($daysSinceRef, self::SIDEREAL_MONTH);
        if ($siderealAge < 0) {
            $siderealAge += self::SIDEREAL_MONTH;
        }
        $nakLen = self::SIDEREAL_MONTH / 27.0;
        $nakNumber = (int) floor($siderealAge / $nakLen) + 1; // 1..27
        $nakProgress = ($siderealAge - (($nakNumber - 1) * $nakLen)) / $nakLen;
        $pada = min(4, max(1, (int) floor($nakProgress * 4) + 1));
        $nakRemainMin = (int) round((($nakNumber * $nakLen) - $siderealAge) * 1440);
        $nakEnd = $sunrise->addMinutes($nakRemainMin);
        $nakStart = $nakEnd->subMinutes((int) round($nakLen * 1440));

        // Yog (1..27) & Karan (1..11)
        $yogNumber = (($tithiIndex + $nakNumber - 2) % 27) + 1;
        $yogEnd = $sunrise->addMinutes(360 + (($yogNumber * 37) % 480));
        $yogStart = $yogEnd->subHours(23)->subMinutes(45);

        $karanIdx = (($tithiIndex - 1) % 7); // movable karans cycle
        $nextKaranIdx = ($karanIdx + 1) % 7;

        // Rashi (1..12) from nakshatra
        $rashiIdx = (int) floor((($nakNumber - 1) * 12) / 27); // 0..11

        // Day duration & Muhurat windows (1/8th of daylight)
        $daylightSeconds = max(3600, $sunsetTs - $sunriseTs);
        $partSec = (int) round($daylightSeconds / 8.0);
        $weekdayIdx = (int) $sunrise->format('w'); // 0=Sun..6=Sat

        // Vedic 1/8th slot indices (0-based from sunrise):
        $rahuSlots = [7, 1, 6, 4, 5, 3, 2]; // Sun..Sat
        $gulikSlots = [6, 5, 4, 3, 2, 1, 0];
        $yamaSlots = [4, 3, 2, 1, 0, 6, 5];

        $rahuStart = $sunrise->addSeconds($rahuSlots[$weekdayIdx] * $partSec);
        $gulikStart = $sunrise->addSeconds($gulikSlots[$weekdayIdx] * $partSec);
        $yamaStart = $sunrise->addSeconds($yamaSlots[$weekdayIdx] * $partSec);

        // Abhijit Muhurat: midday +/- 24 mins
        $solarNoon = $sunrise->addSeconds((int) round($daylightSeconds / 2));
        $abhijitStart = $solarNoon->subMinutes(24);
        $abhijitEnd = $solarNoon->addMinutes(24);

        $dict = $this->dictionary($lang);
        $tithiName = $dict['tithis'][$tithiInPaksha - 1];
        $nextTithiName = $dict['tithis'][$tithiInPaksha % 15];
        $pakshaLabel = $isShukla ? $dict['shukla'] : $dict['krishna'];
        $nakInfo = $dict['nakshatras'][$nakNumber - 1];
        $nextNakInfo = $dict['nakshatras'][$nakNumber % 27];
        $yogName = $dict['yogs'][$yogNumber - 1];
        $nextYogName = $dict['yogs'][$yogNumber % 27];
        $karanName = $dict['karans'][$karanIdx];
        $nextKaranName = $dict['karans'][$nextKaranIdx];
        $vaarName = $dict['weekdays'][$weekdayIdx];
        $maasName = $dict['months'][((int) $sunrise->format('n') - 1)];
        $rashiName = $dict['rashis'][$rashiIdx];

        $tillWord = $dict['till'];
        $thenWord = $dict['then'];
        $toWord = $dict['to'];

        $tithiSpecial = in_array($tithiInPaksha, [2, 7, 12], true)
            ? $dict['bhadra_tithi']
            : (in_array($tithiInPaksha, [1, 6, 11], true) ? $dict['nanda_tithi'] : $dict['jaya_tithi']);

        return [
            'date' => $sunrise->format('Y-m-d'),
            'display_date' => $this->formatDisplayDate($sunrise, $dict),
            'day_summary' => [
                'tithi_title' => "{$pakshaLabel} {$tithiName}",
                'tithi_end_text' => "{$tillWord} " . $tithiEnd->format('g:i A'),
                'vaar' => $vaarName,
                'maas' => $maasName,
                'paksha' => "{$pakshaLabel} {$dict['paksha_word']}",
                'rashi' => $rashiName,
                'yog' => $yogName,
                'yog_note' => "{$tillWord} " . $yogEnd->format('g:i A') . ", {$thenWord} {$nextYogName}",
                'karan' => $karanName,
                'karan_note' => "{$tillWord} " . $tithiEnd->format('g:i A') . ", {$thenWord} {$nextKaranName}",
            ],
            'sun_moon' => [
                'sunrise' => $sunrise->format('h:i A'),
                'sunset' => $sunset->format('h:i A'),
                'moonrise' => $moonrise->format('h:i A'),
                'moonset' => $moonset->format('h:i A'),
                'next_purnima' => $nextPurnima->format('D, M d, Y'),
                'next_amavasya' => $nextAmavasya->format('D, M d, Y'),
            ],
            'detailed_panchang' => [
                'tithi' => [
                    'name' => $tithiName,
                    'type' => $pakshaLabel,
                    'deity' => $dict['tithi_deities'][$tithiInPaksha - 1],
                    'number' => $tithiInPaksha,
                    'start_time' => $tithiStart->format('D, M d, Y h:i A'),
                    'end_time' => $tithiEnd->format('D, M d, Y h:i A'),
                    'next_tithi' => $nextTithiName,
                    'special' => $tithiSpecial,
                ],
                'nakshatra' => [
                    'name' => $nakInfo['name'],
                    'lord' => $nakInfo['lord'],
                    'number' => $nakNumber,
                    'pada' => $pada,
                    'deity' => $nakInfo['deity'],
                    'start_time' => $nakStart->format('D, M d, Y h:i A'),
                    'end_time' => $nakEnd->format('D, M d, Y h:i A'),
                    'next_nakshatra' => $nextNakInfo['name'],
                    'lucky_direction' => $dict['directions'][$nakNumber % 4],
                    'special' => $dict['nak_special'][$nakNumber % 3],
                    'summary' => $dict['nak_summary'],
                ],
                'yog' => [
                    'name' => $yogName,
                    'number' => $yogNumber,
                    'start_time' => $yogStart->format('D, M d, Y h:i A'),
                    'end_time' => $yogEnd->format('D, M d, Y h:i A'),
                ],
            ],
            'muhurat' => [
                'karan_special' => $dict['karan_special'],
                'weekday' => $vaarName,
                'disha_shool' => $dict['disha_shool'][$weekdayIdx],
                'shubh_kaal' => [
                    'abhijit_muhurat' => $abhijitStart->format('h:i A') . " {$toWord} " . $abhijitEnd->format('h:i A'),
                ],
                'ashubh_kaal' => [
                    'rahukaal' => $rahuStart->format('h:i A') . " {$toWord} " . $rahuStart->addSeconds($partSec)->format('h:i A'),
                    'gulik_kaal' => $gulikStart->format('h:i A') . " {$toWord} " . $gulikStart->addSeconds($partSec)->format('h:i A'),
                    'yamagandam' => $yamaStart->format('h:i A') . " {$toWord} " . $yamaStart->addSeconds($partSec)->format('h:i A'),
                ],
            ],
        ];
    }

    private function formatDisplayDate(CarbonImmutable $dt, array $dict): string
    {
        $weekday = $dict['weekdays'][(int) $dt->format('w')];
        $month = $dict['greg_months'][(int) $dt->format('n') - 1];
        return "{$weekday}, {$month} " . $dt->format('d, Y');
    }

    private function dictionary(string $lang): array
    {
        $en = [
            'till' => 'Till',
            'then' => 'then',
            'to' => 'to',
            'shukla' => 'Shukla',
            'krishna' => 'Krishna',
            'paksha_word' => 'Paksha',
            'bhadra_tithi' => 'Bhadra Tithi',
            'nanda_tithi' => 'Nanda Tithi',
            'jaya_tithi' => 'Jaya Tithi',
            'karan_special' => 'Good for announcements, auspicious dates & new beginnings.',
            'nak_summary' => 'Auspicious for spiritual practices, prayers, meditation, and routine work.',
            'weekdays' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
            'greg_months' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            'months' => ['Pausha', 'Magha', 'Phalguna', 'Chaitra', 'Vaishakha', 'Jyeshtha', 'Ashadha', 'Shravana', 'Bhadrapada', 'Ashwin', 'Kartika', 'Margashirsha'],
            'tithis' => ['Pratipada', 'Dwitiya', 'Tritiya', 'Chaturthi', 'Panchami', 'Shashthi', 'Saptami', 'Ashtami', 'Navami', 'Dashami', 'Ekadashi', 'Dwadashi', 'Trayodashi', 'Chaturdashi', 'Purnima'],
            'tithi_deities' => ['Agni', 'Brahma', 'Gauri', 'Ganesha', 'Naga', 'Kartikeya', 'Surya', 'Shiva', 'Durga', 'Yama', 'Vishwadeva', 'Vishnu', 'Kamadeva', 'Shiva', 'Chandra'],
            'yogs' => ['Vishkambha', 'Priti', 'Ayushman', 'Saubhagya', 'Shobhana', 'Atiganda', 'Sukarma', 'Dhriti', 'Shoola', 'Ganda', 'Vriddhi', 'Dhruva', 'Vyaghata', 'Harshana', 'Vajra', 'Siddhi', 'Vyatipata', 'Variyana', 'Parigha', 'Shiva', 'Siddha', 'Sadhya', 'Shubha', 'Shukla', 'Brahma', 'Indra', 'Vaidhriti'],
            'karans' => ['Bava', 'Balava', 'Kaulava', 'Taitila', 'Gara', 'Vanija', 'Vishti'],
            'rashis' => ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'],
            'directions' => ['North, East', 'East, South', 'South, West', 'North, East, West'],
            'nak_special' => ['Urdhvamukha Nakshatra', 'Adhomukha Nakshatra', 'Tiryangmukha Nakshatra'],
            'disha_shool' => ['West', 'East', 'North', 'North', 'South', 'West', 'East'],
            'nakshatras' => [
                ['name' => 'Ashwini', 'lord' => 'Ketu', 'deity' => 'Ashwini Kumaras'],
                ['name' => 'Bharani', 'lord' => 'Venus', 'deity' => 'Yama'],
                ['name' => 'Krittika', 'lord' => 'Sun', 'deity' => 'Agni'],
                ['name' => 'Rohini', 'lord' => 'Moon', 'deity' => 'Brahma'],
                ['name' => 'Mrigashira', 'lord' => 'Mars', 'deity' => 'Soma'],
                ['name' => 'Ardra', 'lord' => 'Rahu', 'deity' => 'Rudra'],
                ['name' => 'Punarvasu', 'lord' => 'Jupiter', 'deity' => 'Aditi'],
                ['name' => 'Pushya', 'lord' => 'Saturn', 'deity' => 'Brihaspati'],
                ['name' => 'Ashlesha', 'lord' => 'Mercury', 'deity' => 'Nagas'],
                ['name' => 'Magha', 'lord' => 'Ketu', 'deity' => 'Pitris'],
                ['name' => 'Purva Phalguni', 'lord' => 'Venus', 'deity' => 'Bhaga'],
                ['name' => 'Uttara Phalguni', 'lord' => 'Sun', 'deity' => 'Aryaman'],
                ['name' => 'Hasta', 'lord' => 'Moon', 'deity' => 'Savitr'],
                ['name' => 'Chitra', 'lord' => 'Mars', 'deity' => 'Vishwakarma'],
                ['name' => 'Swati', 'lord' => 'Rahu', 'deity' => 'Vayu'],
                ['name' => 'Vishakha', 'lord' => 'Jupiter', 'deity' => 'Indra-Agni'],
                ['name' => 'Anuradha', 'lord' => 'Saturn', 'deity' => 'Mitra'],
                ['name' => 'Jyeshtha', 'lord' => 'Mercury', 'deity' => 'Indra'],
                ['name' => 'Mula', 'lord' => 'Ketu', 'deity' => 'Nirriti'],
                ['name' => 'Purva Ashadha', 'lord' => 'Venus', 'deity' => 'Apah'],
                ['name' => 'Uttara Ashadha', 'lord' => 'Sun', 'deity' => 'Vishwadevas'],
                ['name' => 'Shravana', 'lord' => 'Moon', 'deity' => 'Vishnu'],
                ['name' => 'Dhanishta', 'lord' => 'Mars', 'deity' => 'Vasus'],
                ['name' => 'Shatabhisha', 'lord' => 'Rahu', 'deity' => 'Varuna'],
                ['name' => 'Purva Bhadrapada', 'lord' => 'Jupiter', 'deity' => 'Aja Ekapada'],
                ['name' => 'Uttara Bhadrapada', 'lord' => 'Saturn', 'deity' => 'Ahir Budhnya'],
                ['name' => 'Revati', 'lord' => 'Mercury', 'deity' => 'Pushan'],
            ],
        ];

        if ($lang === 'hi') {
            return array_merge($en, [
                'till' => 'तक',
                'then' => 'फिर',
                'to' => 'से',
                'shukla' => 'शुक्ल',
                'krishna' => 'कृष्ण',
                'paksha_word' => 'पक्ष',
                'bhadra_tithi' => 'भद्रा तिथि',
                'nanda_tithi' => 'नंदा तिथि',
                'jaya_tithi' => 'जया तिथि',
                'karan_special' => 'शुभ घोषणाओं, पूजा-पाठ और नई शुरुआत के लिए उत्तम।',
                'nak_summary' => 'आध्यात्मिक साधना, ध्यान, भजन-कीर्तन और दैनिक कार्यों के लिए शुभ।',
                'weekdays' => ['रविवार', 'सोमवार', 'मंगलवार', 'बुधवार', 'गुरुवार', 'शुक्रवार', 'शनिवार'],
                'greg_months' => ['जनवरी', 'फ़रवरी', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अगस्त', 'सितंबर', 'अक्टूबर', 'नवंबर', 'दिसंबर'],
                'months' => ['पौष', 'माघ', 'फाल्गुन', 'चैत्र', 'वैशाख', 'ज्येष्ठ', 'आषाढ़', 'श्रावण', 'भाद्रपद', 'आश्विन', 'कार्तिक', 'मार्गशीर्ष'],
                'tithis' => ['प्रतिपदा', 'द्वितीया', 'तृतीया', 'चतुर्थी', 'पंचमी', 'षष्ठी', 'सप्तमी', 'अष्टमी', 'नवमी', 'दशमी', 'एकादशी', 'द्वादशी', 'त्रयोदशी', 'चतुर्दशी', 'पूर्णिमा'],
                'rashis' => ['मेष', 'वृषभ', 'मिथुन', 'कर्क', 'सिंह', 'कन्या', 'तुला', 'वृश्चिक', 'धनु', 'मकर', 'कुंभ', 'मीन'],
                'directions' => ['उत्तर, पूर्व', 'पूर्व, दक्षिण', 'दक्षिण, पश्चिम', 'उत्तर, पूर्व, पश्चिम'],
                'disha_shool' => ['पश्चिम', 'पूर्व', 'उत्तर', 'उत्तर', 'दक्षिण', 'पश्चिम', 'पूर्व'],
            ]);
        }

        if ($lang === 'gu') {
            return array_merge($en, [
                'till' => 'સુધી',
                'then' => 'પછી',
                'to' => 'થી',
                'shukla' => 'શુક્લ',
                'krishna' => 'કૃષ્ણ',
                'paksha_word' => 'પક્ષ',
                'bhadra_tithi' => 'ભદ્રા તિથિ',
                'nanda_tithi' => 'નંદા તિથિ',
                'jaya_tithi' => 'જયા તિથિ',
                'karan_special' => 'શુભ કાર્યો, પૂજા-અર્ચના અને નવી શરૂઆત માટે ઉત્તમ.',
                'nak_summary' => 'આધ્યાત્મિક સાધના, ધ્યાન, ભજન અને દૈનિક કાર્યો માટે શુભ.',
                'weekdays' => ['રવિવાર', 'સોમવાર', 'મંગળવાર', 'બુધવાર', 'ગુરુવાર', 'શુક્રવાર', 'શનિવાર'],
                'greg_months' => ['જાન્યુઆરી', 'ફેબ્રુઆરી', 'માર્ચ', 'એપ્રિલ', 'મે', 'જૂન', 'જુલાઈ', 'ઓગસ્ટ', 'સપ્ટેમ્બર', 'ઓક્ટોબર', 'નવેમ્બર', 'ડિસેમ્બર'],
                'months' => ['પોષ', 'માઘ', 'ફાગણ', 'ચૈત્ર', 'વૈશાખ', 'જેઠ', 'અષાઢ', 'શ્રાવણ', 'ભાદરવો', 'આસો', 'કારતક', 'માગશર'],
                'tithis' => ['પડવો', 'બીજ', 'ત્રીજ', 'ચોથ', 'પાંચમ', 'છઠ્ઠ', 'સાતમ', 'આઠમ', 'નોમ', 'દશમ', 'અગિયારસ', 'બારસ', 'તેરસ', 'ચૌદશ', 'પૂનમ'],
                'rashis' => ['મેષ', 'વૃષભ', 'મિથુન', 'કર્ક', 'સિંહ', 'કન્યા', 'તુલા', 'વૃશ્ચિક', 'ધન', 'મકર', 'કુંભ', 'મીન'],
                'directions' => ['ઉત્તર, પૂર્વ', 'પૂર્વ, દક્ષિણ', 'દક્ષિણ, પશ્ચિમ', 'ઉત્તર, પૂર્વ, પશ્ચિમ'],
                'disha_shool' => ['પશ્ચિમ', 'પૂર્વ', 'ઉત્તર', 'ઉત્તર', 'દક્ષિણ', 'પશ્ચિમ', 'પૂર્વ'],
            ]);
        }

        return $en;
    }
}
