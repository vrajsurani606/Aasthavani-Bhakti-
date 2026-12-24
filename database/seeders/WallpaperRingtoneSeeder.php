<?php

namespace Database\Seeders;

use App\Models\Ringtone;
use App\Models\RingtoneCategory;
use App\Models\Wallpaper;
use App\Models\WallpaperCategory;
use Illuminate\Database\Seeder;

class WallpaperRingtoneSeeder extends Seeder
{
    public function run(): void
    {
        $wpCats = [
            ['slug' => 'for-you', 'name_en' => 'For You', 'name_hi' => 'आपके लिए', 'name_gu' => 'તમારા માટે', 'icon_url' => null, 'sort_order' => 1],
            ['slug' => 'todays-special', 'name_en' => "Today's Special", 'name_hi' => 'आज का विशेष', 'name_gu' => 'આજનું વિશેષ', 'icon_url' => null, 'sort_order' => 2],
            ['slug' => 'shiv', 'name_en' => 'Shiv Ji', 'name_hi' => 'शिव जी', 'name_gu' => 'શિવજી', 'icon_url' => 'images/art/shiv-kailash.jpg', 'sort_order' => 3],
            ['slug' => 'hanuman', 'name_en' => 'Hanuman Ji', 'name_hi' => 'हनुमान जी', 'name_gu' => 'હનુમાનજી', 'icon_url' => 'images/art/vedic-meditation.jpg', 'sort_order' => 4],
            ['slug' => 'ram', 'name_en' => 'Shri Ram', 'name_hi' => 'श्री राम', 'name_gu' => 'શ્રી રામ', 'icon_url' => 'images/art/ram-ayodhya.jpg', 'sort_order' => 5],
            ['slug' => 'krishna', 'name_en' => 'Shri Krishna', 'name_hi' => 'श्री कृष्ण', 'name_gu' => 'શ્રી કૃષ્ણ', 'icon_url' => 'images/art/krishna-flute.jpg', 'sort_order' => 6],
            ['slug' => 'khatu-shyam', 'name_en' => 'Khatu Shyam', 'name_hi' => 'खाटू श्याम', 'name_gu' => 'ખાટુ શ્યામ', 'icon_url' => 'images/art/krishna-flute.jpg', 'sort_order' => 7],
            ['slug' => 'ganesh', 'name_en' => 'Ganesh Ji', 'name_hi' => 'गणेश जी', 'name_gu' => 'ગણેશજી', 'icon_url' => 'images/art/aarti-thali.jpg', 'sort_order' => 8],
            ['slug' => 'durga', 'name_en' => 'Maa Durga', 'name_hi' => 'माँ दुर्गा', 'name_gu' => 'મા દુર્ગા', 'icon_url' => 'images/art/aarti-thali.jpg', 'sort_order' => 9],
            ['slug' => 'lakshmi', 'name_en' => 'Maa Lakshmi', 'name_hi' => 'माँ लक्ष्मी', 'name_gu' => 'મા લક્ષ્મી', 'icon_url' => 'images/art/aarti-thali.jpg', 'sort_order' => 10],
            ['slug' => 'vishnu', 'name_en' => 'Lord Vishnu', 'name_hi' => 'भगवान विष्णु', 'name_gu' => 'ભગવાન વિષ્ણુ', 'icon_url' => 'images/art/ram-ayodhya.jpg', 'sort_order' => 11],
            ['slug' => 'ghanshyam', 'name_en' => 'Ghanshyam Maharaj', 'name_hi' => 'घनश्याम महाराज', 'name_gu' => 'ઘનશ્યામ મહારાજ', 'icon_url' => 'images/art/vedic-meditation.jpg', 'sort_order' => 12],
        ];

        $wpCatMap = [];
        foreach ($wpCats as $c) {
            $wpCatMap[$c['slug']] = WallpaperCategory::firstOrCreate(['slug' => $c['slug']], $c);
        }

        if (Wallpaper::count() === 0) {
            $starterWallpapers = [
                ['category' => 'krishna', 'title_en' => 'Radha Krishna Divine Flute', 'title_hi' => 'राधा कृष्ण दिव्य मुरली', 'title_gu' => 'રાધા કૃષ્ણ દિવ્ય વાંસળી', 'media_type' => 'image', 'thumb' => 'images/art/krishna-flute.jpg', 'full' => 'images/art/krishna-flute.jpg', 'special' => true],
                ['category' => 'shiv', 'title_en' => 'Mahadev Kailash Darshan', 'title_hi' => 'महादेव कैलाश दर्शन', 'title_gu' => 'મહાદેવ કૈલાશ દર્શન', 'media_type' => 'image', 'thumb' => 'images/art/shiv-kailash.jpg', 'full' => 'images/art/shiv-kailash.jpg', 'special' => true],
                ['category' => 'ram', 'title_en' => 'Shri Ram Ayodhya Mandir', 'title_hi' => 'श्री राम अयोध्या मंदिर', 'title_gu' => 'શ્રી રામ અયોધ્યા મંદિર', 'media_type' => 'image', 'thumb' => 'images/art/ram-ayodhya.jpg', 'full' => 'images/art/ram-ayodhya.jpg', 'special' => false],
                ['category' => 'hanuman', 'title_en' => 'Sankatmochan Hanuman Dhyan', 'title_hi' => 'संकटमोचन हनुमान ध्यान', 'title_gu' => 'સંકટમોચન હનુમાન ધ્યાન', 'media_type' => 'image', 'thumb' => 'images/art/vedic-meditation.jpg', 'full' => 'images/art/vedic-meditation.jpg', 'special' => true],
                ['category' => 'durga', 'title_en' => 'Sacred Evening Aarti Thali', 'title_hi' => 'पावन संध्या आरती थाली', 'title_gu' => 'પાવન સંધ્યા આરતી થાળી', 'media_type' => 'image', 'thumb' => 'images/art/aarti-thali.jpg', 'full' => 'images/art/aarti-thali.jpg', 'special' => false],
            ];

            foreach ($starterWallpapers as $idx => $w) {
                Wallpaper::create([
                    'category_id' => $wpCatMap[$w['category']]->id,
                    'title_en' => $w['title_en'],
                    'title_hi' => $w['title_hi'],
                    'title_gu' => $w['title_gu'],
                    'media_type' => $w['media_type'],
                    'thumbnail_url' => $w['thumb'],
                    'full_image_url' => $w['full'],
                    'is_todays_special' => $w['special'],
                    'is_premium' => false,
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                ]);
            }
        }

        $rtCats = [
            ['slug' => 'for-you', 'name_en' => 'For You', 'name_hi' => 'आपके लिए', 'name_gu' => 'તમારા માટે', 'thumbnail_url' => null, 'sort_order' => 1],
            ['slug' => 'shiv', 'name_en' => 'Shiv Ji', 'name_hi' => 'शिव जी', 'name_gu' => 'શિવજી', 'thumbnail_url' => 'images/art/shiv-kailash.jpg', 'sort_order' => 2],
            ['slug' => 'hanuman', 'name_en' => 'Hanuman Ji', 'name_hi' => 'हनुमान जी', 'name_gu' => 'હનુમાનજી', 'thumbnail_url' => 'images/art/vedic-meditation.jpg', 'sort_order' => 3],
            ['slug' => 'krishna', 'name_en' => 'Krishna', 'name_hi' => 'श्री कृष्ण', 'name_gu' => 'શ્રી કૃષ્ણ', 'thumbnail_url' => 'images/art/krishna-flute.jpg', 'sort_order' => 4],
            ['slug' => 'ram', 'name_en' => 'Shri Ram', 'name_hi' => 'श्री राम', 'name_gu' => 'શ્રી રામ', 'thumbnail_url' => 'images/art/ram-ayodhya.jpg', 'sort_order' => 5],
            ['slug' => 'lakshmi', 'name_en' => 'Lakshmi', 'name_hi' => 'माँ लक्ष्मी', 'name_gu' => 'મા લક્ષ્મી', 'thumbnail_url' => 'images/art/aarti-thali.jpg', 'sort_order' => 6],
            ['slug' => 'ganesh', 'name_en' => 'Ganesh', 'name_hi' => 'गणेश जी', 'name_gu' => 'ગણેશજી', 'thumbnail_url' => 'images/art/aarti-thali.jpg', 'sort_order' => 7],
            ['slug' => 'durga', 'name_en' => 'Durga', 'name_hi' => 'माँ दुर्गा', 'name_gu' => 'મા દુર્ગા', 'thumbnail_url' => 'images/art/aarti-thali.jpg', 'sort_order' => 8],
        ];

        $rtCatMap = [];
        foreach ($rtCats as $c) {
            $rtCatMap[$c['slug']] = RingtoneCategory::firstOrCreate(['slug' => $c['slug']], $c);
        }

        if (Ringtone::count() === 0) {
            $starterRingtones = [
                ['category' => 'shiv', 'tone_type' => 'ringtone', 'title_en' => 'Om Namah Shivaya Sacred Tune', 'title_hi' => 'ॐ नमः शिवाय धुन', 'title_gu' => 'ૐ નમઃ શિવાય ધૂન', 'thumb' => 'images/art/shiv-kailash.jpg', 'audio' => 'audio/om-meditation.wav', 'sec' => 18, 'popular' => true],
                ['category' => 'hanuman', 'tone_type' => 'ringtone', 'title_en' => 'Hanuman Chalisa Chime', 'title_hi' => 'हनुमान चालीसा टोन', 'title_gu' => 'હનુમાન ચાલીસા ટોન', 'thumb' => 'images/art/vedic-meditation.jpg', 'audio' => 'audio/hanuman-chalisa-chime.wav', 'sec' => 20, 'popular' => true],
                ['category' => 'krishna', 'tone_type' => 'ringtone', 'title_en' => 'Gayatri Tanpura Divine Flute', 'title_hi' => 'गायत्री तानपुरा धुन', 'title_gu' => 'ગાયત્રી તાનપુરા ધૂન', 'thumb' => 'images/art/krishna-flute.jpg', 'audio' => 'audio/gayatri-tanpura.wav', 'sec' => 24, 'popular' => true],
                ['category' => 'durga', 'tone_type' => 'message_tone', 'title_en' => 'Morning Temple Aarti Bell', 'title_hi' => 'प्रातः मंदिर घंटी', 'title_gu' => 'પ્રભાત મંદિર ઘંટડી', 'thumb' => 'images/art/aarti-thali.jpg', 'audio' => 'audio/morning-aarti-bells.wav', 'sec' => 8, 'popular' => true],
            ];

            foreach ($starterRingtones as $idx => $r) {
                Ringtone::create([
                    'category_id' => $rtCatMap[$r['category']]->id,
                    'tone_type' => $r['tone_type'],
                    'title_en' => $r['title_en'],
                    'title_hi' => $r['title_hi'],
                    'title_gu' => $r['title_gu'],
                    'thumbnail_url' => $r['thumb'],
                    'audio_url' => $r['audio'],
                    'duration_seconds' => $r['sec'],
                    'is_popular' => $r['popular'],
                    'is_premium' => false,
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                ]);
            }
        }
    }
}
