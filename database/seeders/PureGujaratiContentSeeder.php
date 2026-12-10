<?php

namespace Database\Seeders;

use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\Episode;
use App\Models\Plan;
use App\Models\Series;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PureGujaratiContentSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Categories - Pure Devotional Gujarati
        $categoriesMap = [
            'bhagavad-gita' => [
                'name' => 'શ્રીમદ્ ભગવદ્ ગીતા',
                'description' => 'કુરુક્ષેત્રના પાવન ધર્મક્ષેત્રમાંથી ભગવાન શ્રીકૃષ્ણનો અર્જુનને અમર દિવ્ય ઉપદેશ',
                'thumbnail' => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=600&auto=format&fit=crop&q=85',
            ],
            'ram-katha' => [
                'name' => 'સંપૂર્ણ શ્રી રામ કથા',
                'description' => 'મર્યાદા પુરુષોત્તમ ભગવાન શ્રી રામનું આદર્શ જીવન, ત્યાગ અને રામરાજ્ય દર્શન',
                'thumbnail' => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=600&auto=format&fit=crop&q=85',
            ],
            'shiv-mahima' => [
                'name' => 'શિવ મહિમા & ૧૨ જ્યોતિર્લિંગ',
                'description' => 'દેવાધિદેવ મહાદેવની પરમ કૃપા અને સોમનાથ સહિત દ્વાદશ જ્યોતિર્લિંગ દર્શન',
                'thumbnail' => 'https://images.unsplash.com/photo-1545063914-a1a6eb821c88?w=600&auto=format&fit=crop&q=85',
            ],
            'hanuman-bhakti' => [
                'name' => 'હનુમાન ભક્તિ & ચાલીસા',
                'description' => 'સંકટમોચન કષ્ટભંજન હનુમાનજી મહારાજના પાવન પાઠ અને સુંદરકાંડ',
                'thumbnail' => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=600&auto=format&fit=crop&q=85',
            ],
            'bhajan-kirtan' => [
                'name' => 'દિવ્ય ભજન & સંકીર્તન',
                'description' => 'પરમ શાંતિ અને ભક્તિભાવ પ્રગટાવતા પ્રભાતિયાં, ધૂન અને ભજનો',
                'thumbnail' => 'https://images.unsplash.com/photo-1609137144813-7d9921338f24?w=600&auto=format&fit=crop&q=85',
            ],
            'aarti-stotram' => [
                'name' => 'પાવન આરતી & સ્તોત્ર',
                'description' => 'પ્રાતઃ તેમજ સંધ્યાકાળની મંગળા આરતીઓ અને દિવ્ય રુદ્ર સ્તોત્ર',
                'thumbnail' => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=600&auto=format&fit=crop&q=85',
            ],
            'meditation-mantras' => [
                'name' => 'ધ્યાન & વૈદિક મંત્રો',
                'description' => 'ગાયત્રી મંત્ર, મહામૃત્યુંજય જાપ અને આત્મશાંતિ આપતા વૈદિક નાદ',
                'thumbnail' => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=600&auto=format&fit=crop&q=85',
            ],
        ];

        foreach ($categoriesMap as $slug => $data) {
            Category::where('slug', $slug)->update($data);
        }

        // 2. Series - Pure Devotional Gujarati
        $series1 = Series::where('slug', 'like', '%bhagavad-gita%')->first();
        if ($series1) {
            $series1->update([
                'title' => 'શ્રીમદ્ ભગવદ્ ગીતા અમૃતવાણી — ગહન જીવન દર્શન',
                'description' => 'કુરુક્ષેત્રના પાવન ધર્મક્ષેત્રમાં ભગવાન શ્રીકૃષ્ણ દ્વારા અર્જુનને આપેલ પરમ દિવ્ય ગીતા જ્ઞાન અને જીવન જીવવાની સાચી કળા.',
                'artist_narrator' => 'પૂજ્ય સ્વામી ચિન્મયાનંદજી મહારાજ',
            ]);

            $episodesGita = [
                1 => ['title' => 'પ્રથમ અધ્યાય: અર્જુન વિષાદ યોગ — દ્વંદ્વ અને મોહ નિવારણ', 'desc' => 'જીવનના સંઘર્ષો અને મૂંઝવણમાંથી મુક્તિ મેળવવાનો દિવ્ય માર્ગ.'],
                2 => ['title' => 'દ્વિતીય અધ્યાય: સાંખ્ય યોગ — આત્માની અમરતા અને સ્થિતપ્રજ્ઞતા', 'desc' => 'શરીર નશ્વર છે પરંતુ આત્મા અજર-અમર છે તેનું પરમ સત્ય.'],
                3 => ['title' => 'તૃતીય અધ્યાય: કર્મયોગ — નિષ્કામ કર્મ જ સાચી ઈશ્વર પૂજા', 'desc' => 'ફળની આશા વિના શ્રેષ્ઠ કર્મ કરવાની દિવ્ય પ્રેરણા.'],
                4 => ['title' => 'ચતુર્થ અધ્યાય: જ્ઞાન-કર્મ સંન્યાસ યોગ — અવતાર રહસ્ય', 'desc' => 'યદા યદા હિ ધર્મસ્ય... ભગવાનના પૃથ્વી પર દિવ્ય અવતારનું રહસ્ય.'],
                5 => ['title' => 'પંચમ અધ્યાય: સંન્યાસ યોગ — આંતરિક પરમ શાંતિ', 'desc' => 'ઈન્દ્રિયો પર વિજય મેળવી પરમાત્મામાં લીન થવાની પાવન સાધના.'],
            ];

            foreach ($episodesGita as $num => $epData) {
                Episode::where('series_id', $series1->id)->where('episode_number', $num)->update([
                    'title' => $epData['title'],
                    'description' => $epData['desc'],
                    'language' => 'gu',
                ]);
            }
        }

        $series2 = Series::where('slug', 'like', '%ram-katha%')->first();
        if ($series2) {
            $series2->update([
                'title' => 'સંપૂર્ણ શ્રી રામ કથા — મર્યાદા પુરુષોત્તમ ચરિત્ર',
                'description' => 'પ્રભુ શ્રીરામચંદ્રજીનું આદર્શ જીવન, પિતૃભક્તિ, ભ્રાતૃપ્રેમ, સત્ય અને ધર્મની સંગીતમય અમૃતગાથા.',
                'artist_narrator' => 'પૂજ્ય પ્રેમભૂષણજી મહારાજ',
            ]);

            $episodesRam = [
                1 => ['title' => 'બાલકાંડ: પ્રભુ શ્રીરામ પ્રાગટ્ય મહોત્સવ & બાલલીલા', 'desc' => 'અયોધ્યા નગરીમાં ભગવાન શ્રીરામનો પાવન જન્મોત્સવ અને બાલચરિત્ર.'],
                2 => ['title' => 'અયોધ્યાકાંડ: પિતૃ આજ્ઞા પાલન & વન ગમન પ્રસંગ', 'desc' => 'ધર્મના રક્ષણ કાજે રાજપાટનો ત્યાગ અને ૧૪ વર્ષ વનવાસ.'],
                3 => ['title' => 'અરણ્યકાંડ: માતા શબરી ભક્તિ & રામ મિલન', 'desc' => 'ભાવથી અર્પિત બોર સ્વીકારી શબરીનો ઉદ્ધાર કરતાં પ્રભુ શ્રીરામ.'],
                4 => ['title' => 'કિષ્કિન્ધા & લંકાકાંડ: રામસેતુ નિર્માણ & વિજયાદશમી', 'desc' => 'વાનર સેના દ્વારા સમુદ્ર પર સેતુ નિર્માણ અને અધર્મ પર ધર્મનો વિજય.'],
            ];

            foreach ($episodesRam as $num => $epData) {
                Episode::where('series_id', $series2->id)->where('episode_number', $num)->update([
                    'title' => $epData['title'],
                    'description' => $epData['desc'],
                    'language' => 'gu',
                ]);
            }
        }

        // 3. Audio Albums and Tracks - Pure Devotional Gujarati
        $album1 = AudioAlbum::where('slug', 'like', '%pratah%')->first();
        if ($album1) {
            $album1->update([
                'title' => 'પ્રાતઃકાલીન દિવ્ય આરતીઓ & સ્તુતિ સંગ્રહ',
                'description' => 'દિવસની મંગલમય શરૂઆત માટે પાવન આરતીઓ અને મનમોહક સ્તુતિઓ.',
                'artist_narrator' => 'અનુરાધા પૌડવાલ & પં. જસરાજ',
            ]);
        }

        $album2 = AudioAlbum::where('slug', 'like', '%vedic%')->first();
        if ($album2) {
            $album2->update([
                'title' => 'શાંતિદાયક મહામૃત્યુંજય & ગાયત્રી મંત્ર જાપ',
                'description' => '૧૦૮ વાર પાવન વૈદિક મંત્રોચ્ચારણ જે માનસિક શાંતિ અને આધ્યાત્મિક ઊર્જા પ્રદાન કરે છે.',
                'artist_narrator' => 'ઋષિકેશ વેદપાઠી વિદ્વાન',
            ]);
        }

        $tracksMap = [
            ['title' => 'જય ગણેશ દેવા — સુખકર્તા દુઃખહર્તા આરતી', 'artist' => 'અનુરાધા પૌડવાલ', 'desc' => 'પ્રથમ પૂજ્ય ગણપતિ બાપ્પાની મંગલકારી પ્રાતઃ આરતી.'],
            ['title' => 'શ્રી હનુમાન ચાલીસા — સંકટમોચન મહાપાઠ', 'artist' => 'હરિહરન', 'desc' => 'સર્વ ભય અને કષ્ટોનું નિવારણ કરતો પરમ શક્તિશાળી હનુમાન ચાલીસા પાઠ.'],
            ['title' => 'ઓમ જય જગદીશ હરે — સંધ્યાકાલીન મહા આરતી', 'artist' => 'સુરેશ વાડકર', 'desc' => 'સમસ્ત જગતના પાલનહાર શ્રી હરિ વિષ્ણુ ભગવાનની પાવન આરતી.'],
            ['title' => 'કર્પૂરગૌરં કરુણાવતારં — ભોળાનાથ રુદ્ર સ્તુતિ', 'artist' => 'શંકર મહાદેવન', 'desc' => 'દેવાધિદેવ મહાદેવની દિવ્ય કરુણા અને પાવન શિવ સ્તુતિ.'],
            ['title' => 'ઓમ ભૂર્ભુવઃ સ્વઃ — ગાયત્રી મંત્ર (૧૦૮ પાવન જાપ)', 'artist' => 'વેદ ધ્વનિ આશ્રમ', 'desc' => 'બ્રહ્મતેજ અને સદ્બુદ્ધિ પ્રદાન કરતો વેદોનો સર્વશ્રેષ્ઠ મહામંત્ર.'],
            ['title' => 'મહામૃત્યુંજય મંત્ર — ત્ર્યંબકં યજામહે (સંજીવની જાપ)', 'artist' => 'પં. વિદ્યાધર', 'desc' => 'આરોગ્ય, દીર્ઘાયુ અને અકાળ મૃત્યુથી રક્ષણ આપતો પાવન શિવ મંત્ર.'],
            ['title' => 'ઓમ નમઃ શિવાય — અખંડ ધ્યાન મંગલ ધૂન', 'artist' => 'કૈલાશ ધ્યાન મંડળ', 'desc' => 'માનસિક શાંતિ અને ઊંડા ધ્યાનની અનુભૂતિ કરાવતી અવિરત શિવ ધૂન.'],
        ];

        $tracks = AudioTrack::orderBy('id')->get();
        foreach ($tracks as $index => $track) {
            if (isset($tracksMap[$index])) {
                $track->update([
                    'title' => $tracksMap[$index]['title'],
                    'artist_narrator' => $tracksMap[$index]['artist'],
                    'description' => $tracksMap[$index]['desc'],
                    'language' => 'gu',
                ]);
            }
        }

        // 4. Plans - Pure Gujarati descriptions & badges
        $plansMap = [
            'free-trial' => [
                'name' => '૭-દિવસીય નિઃશુલ્ક ટ્રાયલ',
                'description' => '૭ દિવસ સુધી તમામ 4K વિડિયો કથાઓ અને પાવન ભજનો કોઈ પણ જાહેરાત વિના સંપૂર્ણ ફ્રી માણો',
                'badge' => '૭ દિવસ નિઃશુલ્ક',
            ],
            'monthly-premium' => [
                'name' => 'માસિક ભક્તિ પાસ',
                'description' => '૨ ડિવાઇસ પર અવિરત 1080p સ્ટ્રીમિંગ અને તમામ કથાઓનું અમર્યાદિત શ્રવણ',
                'badge' => 'લોકપ્રિય માસિક',
            ],
            'quarterly-premium' => [
                'name' => 'ત્રિમાસિક દિવ્ય સદસ્યતા (૩ મહિના)',
                'description' => '૩ મહિના સુધી શ્રેષ્ઠ બચત સાથે ૩ સ્ક્રીન પર એકસાથે જાહેરાત-મુક્ત ભક્તિ દર્શન',
                'badge' => 'સૌથી વધુ પસંદગી',
            ],
            'annual-vip' => [
                'name' => 'વાર્ષિક VIP પરમ સદસ્યતા (૧ વર્ષ)',
                'description' => 'સંપૂર્ણ પરિવાર માટે ૪ સ્ક્રીન પર હાઈએસ્ટ ક્વોલિટી ડોલ્બી ઓડિયો અને 4K અલ્ટ્રા એચડી દર્શન (૩૩% બચત)',
                'badge' => 'સર્વોત્તમ બચત (33% OFF)',
            ],
        ];

        foreach ($plansMap as $slug => $pData) {
            Plan::where('slug', $slug)->update($pData);
        }
    }
}
