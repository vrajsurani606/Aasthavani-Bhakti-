<?php

namespace Database\Seeders;

use App\Models\Artist;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\Episode;
use App\Models\LiveStream;
use App\Models\Playlist;
use App\Models\Series;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BhaktiCatalogEnrichmentSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::all()->keyBy('slug');

        // 1. Seed Authentic Devotional Artists
        $artistsData = [
            [
                'slug' => 'anup-jalota',
                'name' => 'અનૂપ જલોટા',
                'title' => 'ભજન સમ્રાટ • Padma Shri',
                'bio' => 'ભારતીય ભક્તિ સંગીતના અગ્રગણ્ય સ્વર, જેમણે અસંખ્ય કૃષ્ણ, રામ અને સંતવાણી ભજનોને અમર બનાવ્યા છે.',
                'avatar' => 'images/art/artist-male.jpg',
                'cover_image' => 'images/art/krishna-flute.jpg',
                'primary_deity' => 'krishna',
                'language' => 'hi',
                'followers_count' => 148500,
                'is_featured' => true,
                'display_order' => 1,
            ],
            [
                'slug' => 'anuradha-paudwal',
                'name' => 'અનુરાધા પૌડવાલ',
                'title' => 'દિવ્ય સ્તુતિ & આરતી સ્વર',
                'bio' => 'પ્રાતઃકાલીન આરતી, ગાયત્રી મંત્ર, દુર્ગા સપ્તશતી અને શિવ સ્તુતિ માટે વિશ્વભરમાં પ્રસિદ્ધ ભક્તિ ગાયિકા.',
                'avatar' => 'images/art/artist-female.jpg',
                'cover_image' => 'images/art/aarti-thali.jpg',
                'primary_deity' => 'mataji',
                'language' => 'hi',
                'followers_count' => 192400,
                'is_featured' => true,
                'display_order' => 2,
            ],
            [
                'slug' => 'hariharan',
                'name' => 'હરિહરન',
                'title' => 'હનુમાન ચાલીસા & શાસ્ત્રીય ભક્તિ',
                'bio' => 'શ્રી હનુમાન ચાલીસા અને ભક્તિ ગીતોમાં શાસ્ત્રીય ઊંડાણ અને અલૌકિક ભાવ લાવનાર સુપ્રસિદ્ધ ગાયક.',
                'avatar' => 'images/art/ram-ayodhya.jpg',
                'cover_image' => 'images/art/ram-ayodhya.jpg',
                'primary_deity' => 'hanuman',
                'language' => 'hi',
                'followers_count' => 176300,
                'is_featured' => true,
                'display_order' => 3,
            ],
            [
                'slug' => 'hemant-chauhan',
                'name' => 'હેમંત ચૌહાણ',
                'title' => 'ગુજરાતી સંતવાણી & ભજન સાધક',
                'bio' => 'સૌરાષ્ટ્ર-ગુજરાતની પ્રાચીન સંતવાણી, નરસિંહ મહેતા અને મીરાંબાઈના પદોના લોકલાડીલા ભજન ગાયક.',
                'avatar' => 'images/art/krishna-flute.jpg',
                'cover_image' => 'images/art/krishna-flute.jpg',
                'primary_deity' => 'krishna',
                'language' => 'gu',
                'followers_count' => 134900,
                'is_featured' => true,
                'display_order' => 4,
            ],
            [
                'slug' => 'lata-mangeshkar',
                'name' => 'લતા મંગેશકર',
                'title' => 'સ્વરકોકિલા • અમર ભક્તિ ગીતો',
                'bio' => 'રામ રતન ધન પાયો, વૈષ્ણવ જન અને ભગવદ્ ગીતા શ્લોકોને અમર કરનાર ભારત રત્ન સ્વરસામ્રાજ્ઞી.',
                'avatar' => 'images/art/artist-female.jpg',
                'cover_image' => 'images/art/ram-ayodhya.jpg',
                'primary_deity' => 'ram',
                'language' => 'hi',
                'followers_count' => 245000,
                'is_featured' => true,
                'display_order' => 5,
            ],
            [
                'slug' => 'shankar-mahadevan',
                'name' => 'શંકર મહાદેવન',
                'title' => 'શિવ તાંડવ & ગણેશ વંદના',
                'bio' => 'શક્તિશાળી સ્તોત્રો, શિવ તાંડવ અને ગણેશ આરાધનામાં અદ્ભુત ઊર્જા ભરનાર સ્વરકાર.',
                'avatar' => 'images/art/shiv-kailash.jpg',
                'cover_image' => 'images/art/shiv-kailash.jpg',
                'primary_deity' => 'shiv',
                'language' => 'sa',
                'followers_count' => 164200,
                'is_featured' => true,
                'display_order' => 6,
            ],
            [
                'slug' => 'suresh-wadkar',
                'name' => 'સુરેશ વાડકર',
                'title' => 'સંધ્યા આરતી & શાસ્ત્રીય ભજન',
                'bio' => 'ઓમ જય જગદીશ હરે અને સાંઈ ભજનોમાં શાંતિપૂર્ણ શાસ્ત્રીય ગાયકીના આચાર્ય.',
                'avatar' => 'images/art/aarti-thali.jpg',
                'cover_image' => 'images/art/aarti-thali.jpg',
                'primary_deity' => 'vishnu',
                'language' => 'hi',
                'followers_count' => 112800,
                'is_featured' => false,
                'display_order' => 7,
            ],
            [
                'slug' => 'rameshbhai-oza',
                'name' => 'પૂજ્ય રમેશભાઈ ઓઝા',
                'title' => 'ભાગવત કથાકાર (ભાઈશ્રી)',
                'bio' => 'શ્રીમદ્ ભાગવત કથા, ગીતા ચિંતન અને સનાતન જીવન મૂલ્યોના વિશ્વવિખ્યાત પ્રવચનકાર.',
                'avatar' => 'images/art/artist-male.jpg',
                'cover_image' => 'images/art/ram-ayodhya.jpg',
                'primary_deity' => 'krishna',
                'language' => 'gu',
                'followers_count' => 158000,
                'is_featured' => true,
                'display_order' => 8,
            ],
            [
                'slug' => 'bhai-harjinder-singh',
                'name' => 'ભાઈ હરજિન્દર સિંહ જી',
                'title' => 'શબદ કીર્તન & ગુરબાણી',
                'bio' => 'શાંતિમય શબદ કીર્તન અને વાહેગુરુ સિમરનના જાણીતા રાગી જથા.',
                'avatar' => 'images/art/vedic-meditation.jpg',
                'cover_image' => 'images/art/vedic-meditation.jpg',
                'primary_deity' => 'sikh',
                'language' => 'hi',
                'followers_count' => 89400,
                'is_featured' => false,
                'display_order' => 9,
            ],
        ];

        $artists = [];
        foreach ($artistsData as $a) {
            $artists[$a['slug']] = Artist::updateOrCreate(['slug' => $a['slug']], $a);
        }

        // 2. Link Existing Tracks & Albums & Series to Artists / Deities / Sub-types & Heal Broken Covers
        $existingLinks = [
            1 => ['artist' => 'anuradha-paudwal', 'deity' => 'ganesh', 'sub' => 'aarti', 'thumb' => 'images/art/aarti-thali.jpg'],
            2 => ['artist' => 'hariharan', 'deity' => 'hanuman', 'sub' => 'chalisa', 'thumb' => 'images/art/ram-ayodhya.jpg'],
            3 => ['artist' => 'suresh-wadkar', 'deity' => 'vishnu', 'sub' => 'aarti', 'thumb' => 'images/art/aarti-thali.jpg'],
            4 => ['artist' => 'shankar-mahadevan', 'deity' => 'shiv', 'sub' => 'stotra', 'thumb' => 'images/art/shiv-kailash.jpg'],
            5 => ['artist' => 'anuradha-paudwal', 'deity' => 'meditation', 'sub' => 'mantra', 'thumb' => 'images/art/vedic-meditation.jpg'],
            6 => ['artist' => 'shankar-mahadevan', 'deity' => 'shiv', 'sub' => 'mantra', 'thumb' => 'images/art/shiv-kailash.jpg'],
            7 => ['artist' => 'hemant-chauhan', 'deity' => 'shiv', 'sub' => 'meditation', 'thumb' => 'images/art/vedic-meditation.jpg'],
        ];
        foreach ($existingLinks as $id => $meta) {
            $track = AudioTrack::find($id);
            if ($track) {
                $track->update([
                    'artist_id' => $artists[$meta['artist']]->id ?? $track->artist_id,
                    'deity_slug' => $meta['deity'],
                    'sub_type' => $meta['sub'],
                    'thumbnail' => $meta['thumb'],
                ]);
            }
        }

        AudioAlbum::where('slug', 'pratah-divya-aartiyan')->update([
            'artist_id' => $artists['anuradha-paudwal']->id,
            'deity_slug' => 'ganesh',
            'release_year' => 2024,
            'thumbnail' => 'images/art/aarti-thali.jpg',
            'banner' => 'images/art/aarti-thali.jpg',
        ]);
        AudioAlbum::where('slug', 'vedic-peace-mantras')->update([
            'artist_id' => $artists['shankar-mahadevan']->id,
            'deity_slug' => 'meditation',
            'release_year' => 2025,
            'thumbnail' => 'images/art/vedic-meditation.jpg',
            'banner' => 'images/art/vedic-meditation.jpg',
        ]);

        Series::where('slug', 'bhagavad-gita-amritvani')->update([
            'artist_id' => $artists['rameshbhai-oza']->id,
            'deity_slug' => 'krishna',
            'sub_type' => 'discourse',
            'thumbnail' => 'images/art/krishna-flute.jpg',
            'banner' => 'images/art/krishna-flute.jpg',
        ]);
        Episode::whereHas('series', fn ($q) => $q->where('slug', 'bhagavad-gita-amritvani'))
            ->update(['thumbnail' => 'images/art/krishna-flute.jpg']);

        Series::where('slug', 'sampurna-shri-ram-katha')->update([
            'artist_id' => $artists['lata-mangeshkar']->id,
            'deity_slug' => 'ram',
            'sub_type' => 'katha',
            'thumbnail' => 'images/art/ram-ayodhya.jpg',
            'banner' => 'images/art/ram-ayodhya.jpg',
        ]);
        Episode::whereHas('series', fn ($q) => $q->where('slug', 'sampurna-shri-ram-katha'))
            ->update(['thumbnail' => 'images/art/ram-ayodhya.jpg']);

        // 3. Seed Enriched Albums & Audio Tracks Across All Deities & Formats
        $audioUrls = [
            'om' => 'https://ia800201.us.archive.org/12/items/OmChantingMeditation_201610/Om%20Chanting%20Meditation.mp3',
            'gayatri' => 'https://ia800705.us.archive.org/24/items/GayatriMantra108TimesByAnuradhaPaudwal/Gayatri%20Mantra%20108%20times%20by%20Anuradha%20Paudwal.mp3',
            'maha' => 'https://ia800301.us.archive.org/15/items/MahaMrityunjayaMantra108Times_201610/Maha%20Mrityunjaya%20Mantra%20108%20Times.mp3',
            'hanuman' => 'https://ia800501.us.archive.org/11/items/HanumanChalisa_201610/Hanuman%20Chalisa.mp3',
        ];

        $albumsData = [
            [
                'slug' => 'krishna-murali-bhajans',
                'title' => 'મુરલી મનોહર — શ્રી કૃષ્ણ ભજન સંગ્રહ',
                'description' => 'વૃંદાવનની કુંજ ગલીઓથી નરસિંહ મહેતા અને મીરાંબાઈના હૃદયસ્પર્શી કૃષ્ણ ભજનો.',
                'thumbnail' => 'images/art/krishna-flute.jpg',
                'banner' => 'images/art/krishna-flute.jpg',
                'artist_slug' => 'anup-jalota',
                'category_slug' => 'bhajan-kirtan',
                'deity_slug' => 'krishna',
                'language' => 'hi',
                'release_year' => 2025,
                'is_premium' => false,
                'is_featured' => true,
            ],
            [
                'slug' => 'shiv-tandav-and-jyotirlinga',
                'title' => 'હર હર મહાદેવ — શિવ તાંડવ & રુદ્રાષ્ટકમ્',
                'description' => 'દ્વાદશ જ્યોતિર્લિંગ સ્મરણ, શિવ તાંડવ સ્તોત્ર અને પંચાક્ષરી ધૂન.',
                'thumbnail' => 'images/art/shiv-kailash.jpg',
                'banner' => 'images/art/shiv-kailash.jpg',
                'artist_slug' => 'shankar-mahadevan',
                'category_slug' => 'shiv-mahima',
                'deity_slug' => 'shiv',
                'language' => 'sa',
                'release_year' => 2025,
                'is_premium' => false,
                'is_featured' => true,
            ],
            [
                'slug' => 'shakti-maa-ambe-aarti',
                'title' => 'માઁ અંબે & નવરાત્રિ આરાધના',
                'description' => 'જય આદ્યા શક્તિ, અંબાજી સ્તુતિ અને દુર્ગા ચાલીસા.',
                'thumbnail' => 'images/art/aarti-thali.jpg',
                'banner' => 'images/art/aarti-thali.jpg',
                'artist_slug' => 'hemant-chauhan',
                'category_slug' => 'aarti-stotram',
                'deity_slug' => 'mataji',
                'language' => 'gu',
                'release_year' => 2024,
                'is_premium' => false,
                'is_featured' => true,
            ],
            [
                'slug' => 'ram-navami-vandana',
                'title' => 'રામ લલ્લા — અયોધ્યા દિવ્ય ભજન',
                'description' => 'શ્રી રામચંદ્ર કૃપાલુ ભજમન, રઘુપતિ રાઘવ અને સંપૂર્ણ રામાયણ ચૌપાઈ.',
                'thumbnail' => 'images/art/ram-ayodhya.jpg',
                'banner' => 'images/art/ram-ayodhya.jpg',
                'artist_slug' => 'lata-mangeshkar',
                'category_slug' => 'ram-katha',
                'deity_slug' => 'ram',
                'language' => 'hi',
                'release_year' => 2025,
                'is_premium' => false,
                'is_featured' => true,
            ],
        ];

        $albums = [];
        foreach ($albumsData as $al) {
            $artist = $artists[$al['artist_slug']] ?? null;
            $cat = $categories[$al['category_slug']] ?? $categories->first();
            $albums[$al['slug']] = AudioAlbum::updateOrCreate(
                ['slug' => $al['slug']],
                [
                    'title' => $al['title'],
                    'description' => $al['description'],
                    'thumbnail' => $al['thumbnail'],
                    'banner' => $al['banner'],
                    'artist_narrator' => $artist?->name,
                    'artist_id' => $artist?->id,
                    'category_id' => $cat?->id,
                    'deity_slug' => $al['deity_slug'],
                    'language' => $al['language'],
                    'release_year' => $al['release_year'],
                    'is_premium' => $al['is_premium'],
                    'is_featured' => $al['is_featured'],
                    'status' => 'published',
                ]
            );
        }

        $tracksData = [
            [
                'slug' => 'achyutam-keshavam-krishna-damodaram',
                'title' => 'અચ્યુતમ્ કેશવમ્ કૃષ્ણ દામોદરમ્',
                'album' => 'krishna-murali-bhajans',
                'cat' => 'bhajan-kirtan',
                'artist' => 'anup-jalota',
                'deity' => 'krishna',
                'sub' => 'bhajan',
                'lang' => 'hi',
                'dur' => 342,
                'plays' => 48200,
                'audio' => $audioUrls['om'],
                'thumb' => 'images/art/krishna-flute.jpg',
                'lyrics' => "अच्युतं केशवं कृष्ण दामोदरं,\nराम नारायणं जानकी वल्लभम्।\n\nकौन कहता है भगवान आते नहीं,\nतुम मीरा के जैसे बुलाते नहीं।",
            ],
            [
                'slug' => 'vaishnav-jan-to-tene-re-kahiye',
                'title' => 'વૈષ્ણવ જન તો તેને રે કહીએ',
                'album' => 'krishna-murali-bhajans',
                'cat' => 'bhajan-kirtan',
                'artist' => 'hemant-chauhan',
                'deity' => 'krishna',
                'sub' => 'morning',
                'lang' => 'gu',
                'dur' => 410,
                'plays' => 42900,
                'audio' => $audioUrls['gayatri'],
                'thumb' => 'images/art/krishna-flute.jpg',
                'lyrics' => "વૈષ્ણવ જન તો તેને રે કહીએ, જે પીડ પરાઈ જાણે રે,\nપરદુઃખે ઉપકાર કરે તોયે, મન અભિમાન ન આણે રે.",
            ],
            [
                'slug' => 'shiv-tandav-stotram-jitatavi',
                'title' => 'શિવ તાંડવ સ્તોત્રમ્ — જટાટવીગલજ્જલ',
                'album' => 'shiv-tandav-and-jyotirlinga',
                'cat' => 'shiv-mahima',
                'artist' => 'shankar-mahadevan',
                'deity' => 'shiv',
                'sub' => 'stotra',
                'lang' => 'sa',
                'dur' => 495,
                'plays' => 56100,
                'audio' => $audioUrls['maha'],
                'thumb' => 'images/art/shiv-kailash.jpg',
                'lyrics' => "जटाटवीगलज्जलप्रवाहपावितस्थले,\nगलेऽवलम्ब्य लम्बितां भुजङ्गतुङ्गमालिकाम्।\nडमड्डमड्डमड्डमन्निनादवड्डमर्वयं,\nचकार चण्डताण्डवं तनोतु नः शिवः शिवम्॥",
            ],
            [
                'slug' => 'shri-ramchandra-kripalu-bhajman',
                'title' => 'શ્રી રામચંદ્ર કૃપાલુ ભજમન',
                'album' => 'ram-navami-vandana',
                'cat' => 'ram-katha',
                'artist' => 'lata-mangeshkar',
                'deity' => 'ram',
                'sub' => 'bhajan',
                'lang' => 'hi',
                'dur' => 365,
                'plays' => 39400,
                'audio' => $audioUrls['gayatri'],
                'thumb' => 'images/art/ram-ayodhya.jpg',
                'lyrics' => "श्री रामचन्द्र कृपालु भजुमन हरण भवभय दारुणं,\nनवकंज लोचन कंज मुख कर कंज पद कंजारुणं।",
            ],
            [
                'slug' => 'jay-aadya-shakti-maa-ambe-aarti',
                'title' => 'જય આદ્યા શક્તિ — માઁ અંબાજી મહાઆરતી',
                'album' => 'shakti-maa-ambe-aarti',
                'cat' => 'aarti-stotram',
                'artist' => 'hemant-chauhan',
                'deity' => 'mataji',
                'sub' => 'aarti',
                'lang' => 'gu',
                'dur' => 430,
                'plays' => 51800,
                'audio' => $audioUrls['hanuman'],
                'thumb' => 'images/art/aarti-thali.jpg',
                'lyrics' => "જય આદ્યા શક્તિ માઁ જય આદ્યા શક્તિ,\nઅખંડ બ્રહ્માંડ દીપાવ્યા, પડવે પ્રગટ થયાં, ૐ જયો જયો માઁ જગદંબે.",
            ],
            [
                'slug' => 'sankatmochan-hanuman-ashtak',
                'title' => 'સંકટમોચન હનુમાન અષ્ટક',
                'album' => 'pratah-divya-aartiyan',
                'cat' => 'hanuman-bhakti',
                'artist' => 'hariharan',
                'deity' => 'hanuman',
                'sub' => 'chalisa',
                'lang' => 'hi',
                'dur' => 388,
                'plays' => 44200,
                'audio' => $audioUrls['hanuman'],
                'thumb' => 'images/art/ram-ayodhya.jpg',
                'lyrics' => "बाल समय रवि भक्षि लियो तब, तीनहुं लोक भयो अंधियारो।\nको नहिं जानत है जग में कपि, संकटमोचन नाम तिहारो॥",
            ],
            [
                'slug' => 'vakratunda-mahakaya-ganesh-vandana',
                'title' => 'વક્રતુંડ મહાકાય — પ્રાતઃ ગણેશ સ્તુતિ',
                'album' => 'pratah-divya-aartiyan',
                'cat' => 'aarti-stotram',
                'artist' => 'shankar-mahadevan',
                'deity' => 'ganesh',
                'sub' => 'morning',
                'lang' => 'sa',
                'dur' => 275,
                'plays' => 36100,
                'audio' => $audioUrls['om'],
                'thumb' => 'images/art/aarti-thali.jpg',
                'lyrics' => "वक्रतुण्ड महाकाय सूर्यकोटि समप्रभ।\nनिर्विघ्नं कुरु मे देव सर्वकार्येषु सर्वदा॥",
            ],
            [
                'slug' => 'vishnu-sahasranam-shantakaram',
                'title' => 'શાંતાકારં ભુજગશયનં — વિષ્ણુ વંદના',
                'album' => 'vedic-peace-mantras',
                'cat' => 'aarti-stotram',
                'artist' => 'suresh-wadkar',
                'deity' => 'vishnu',
                'sub' => 'stotra',
                'lang' => 'sa',
                'dur' => 460,
                'plays' => 28700,
                'audio' => $audioUrls['maha'],
                'thumb' => 'images/art/vedic-meditation.jpg',
                'lyrics' => "शान्ताकारं भुजगशयनं पद्मनाभं सुरेशं,\nविश्वाधारं गगनसदृशं मेघवर्णं शुभाङ्गम्।",
            ],
            [
                'slug' => 'shirdi-sai-baba-kakad-aarti',
                'title' => 'શિરડી સાંઈ બાબા — સંધ્યા ધૂપ આરતી',
                'album' => 'pratah-divya-aartiyan',
                'cat' => 'aarti-stotram',
                'artist' => 'suresh-wadkar',
                'deity' => 'sai-baba',
                'sub' => 'aarti',
                'lang' => 'hi',
                'dur' => 415,
                'plays' => 33900,
                'audio' => $audioUrls['gayatri'],
                'thumb' => 'images/art/aarti-thali.jpg',
                'lyrics' => "आरती साईं बाबा, सौख्य दातार जीवा।\nचरण रजतली द्यावा दासां विसावा, भक्तां विसावा॥",
            ],
            [
                'slug' => 'navkar-mahamantra-jain-dhun',
                'title' => 'ણમો અરિહંતાણં — શ્રી નવકાર મહામંત્ર',
                'album' => 'vedic-peace-mantras',
                'cat' => 'meditation-mantras',
                'artist' => 'anuradha-paudwal',
                'deity' => 'jain',
                'sub' => 'mantra',
                'lang' => 'gu',
                'dur' => 520,
                'plays' => 31200,
                'audio' => $audioUrls['om'],
                'thumb' => 'images/art/vedic-meditation.jpg',
                'lyrics' => "ણમો અરિહંતાણં, ણમો સિદ્ધાણં,\nણમો આયરિયાણં, ણમો ઉવજ્ઝાયાણં,\nણમો લોએ સવ્વસાહૂણં.",
            ],
            [
                'slug' => 'waheguru-simran-mool-mantar',
                'title' => 'ઇક ઓંકાર સતનામ — વાહેગુરુ સિમરન',
                'album' => 'vedic-peace-mantras',
                'cat' => 'meditation-mantras',
                'artist' => 'bhai-harjinder-singh',
                'deity' => 'sikh',
                'sub' => 'meditation',
                'lang' => 'hi',
                'dur' => 640,
                'plays' => 27800,
                'audio' => $audioUrls['maha'],
                'thumb' => 'images/art/vedic-meditation.jpg',
                'lyrics' => "ੴ सति नामु करता पुरखु निरभउ निरवैरु,\nअकाल मूरति अजूनी सैभं गुर प्रसादि॥",
            ],
            [
                'slug' => 'sandhya-om-dhyaan-meditation',
                'title' => 'બ્રહ્મમુહૂર્ત & સંધ્યા ઓમકાર ધ્યાન',
                'album' => 'vedic-peace-mantras',
                'cat' => 'meditation-mantras',
                'artist' => 'anuradha-paudwal',
                'deity' => 'meditation',
                'sub' => 'evening',
                'lang' => 'sa',
                'dur' => 720,
                'plays' => 34500,
                'audio' => $audioUrls['om'],
                'thumb' => 'images/art/vedic-meditation.jpg',
                'lyrics' => "ॐ शान्तिः शान्तिः शान्तिः॥",
            ],
        ];

        $createdTracks = [];
        foreach ($tracksData as $i => $t) {
            $album = $albums[$t['album']] ?? AudioAlbum::first();
            $cat = $categories[$t['cat']] ?? $categories->first();
            $artist = $artists[$t['artist']] ?? null;
            $createdTracks[$t['slug']] = AudioTrack::updateOrCreate(
                ['slug' => $t['slug']],
                [
                    'album_id' => $album?->id,
                    'category_id' => $cat?->id,
                    'deity_slug' => $t['deity'],
                    'sub_type' => $t['sub'],
                    'title' => $t['title'],
                    'description' => 'પવિત્ર ભક્તિ અને આધ્યાત્મિક શાંતિ આપનારું મધુર ભજન.',
                    'audio_url' => $t['audio'],
                    'thumbnail' => $t['thumb'],
                    'duration_seconds' => $t['dur'],
                    'artist_narrator' => $artist?->name,
                    'artist_id' => $artist?->id,
                    'lyrics' => $t['lyrics'],
                    'language' => $t['lang'],
                    'is_premium' => false,
                    'display_order' => 10 + $i,
                    'plays_count' => $t['plays'],
                    'status' => 'published',
                ]
            );
        }

        // 4. Enrich Video Series & Episodes (Music Videos, Darshan, Kirtan, Mantra Videos)
        $sampleVideos = [
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4',
        ];

        $extraSeries = [
            [
                'slug' => 'divya-bhajan-music-videos',
                'title' => 'દિવ્ય ભજન & મહાઆરતી વિડિયો સંગ્રહ',
                'description' => 'મંદિરોની સંધ્યા આરતી, કીર્તન અને મંત્ર વિડિયોઝ ઉચ્ચ ગુણવત્તામાં.',
                'thumbnail' => 'images/art/ram-ayodhya.jpg',
                'banner' => 'images/art/ram-ayodhya.jpg',
                'cat' => 'bhajan-kirtan',
                'artist' => 'anup-jalota',
                'deity' => 'shiv',
                'sub_type' => 'music_video',
                'episodes' => [
                    ['num' => 1, 'title' => 'કાશી વિશ્વનાથ ગંગા આરતી — પૂર્ણ દર્શન', 'sub' => 'live_recording', 'deity' => 'shiv', 'dur' => 920],
                    ['num' => 2, 'title' => 'સાળંગપુર હનુમાનજી શનિવાર શૃંગાર & આરતી', 'sub' => 'darshan', 'deity' => 'hanuman', 'dur' => 780],
                    ['num' => 3, 'title' => 'વૃંદાવન સંકીર્તન — હરે કૃષ્ણ મહામંત્ર', 'sub' => 'kirtan', 'deity' => 'krishna', 'dur' => 1040],
                    ['num' => 4, 'title' => 'દિવાળી & શરદ પૂર્ણિમા મહોત્સવ સ્પેશિયલ', 'sub' => 'festival', 'deity' => 'mataji', 'dur' => 1180],
                ],
            ],
        ];

        foreach ($extraSeries as $es) {
            $cat = $categories[$es['cat']] ?? $categories->first();
            $artist = $artists[$es['artist']] ?? null;
            $series = Series::updateOrCreate(
                ['slug' => $es['slug']],
                [
                    'title' => $es['title'],
                    'description' => $es['description'],
                    'thumbnail' => $es['thumbnail'],
                    'banner' => $es['banner'],
                    'category_id' => $cat?->id,
                    'deity_slug' => $es['deity'],
                    'available_languages' => ['gu', 'hi', 'sa'],
                    'artist_narrator' => $artist?->name,
                    'artist_id' => $artist?->id,
                    'total_episodes' => count($es['episodes']),
                    'content_type' => 'video',
                    'sub_type' => $es['sub_type'],
                    'is_premium' => false,
                    'status' => 'published',
                    'is_featured' => true,
                    'published_at' => now(),
                ]
            );

            foreach ($es['episodes'] as $idx => $ep) {
                Episode::updateOrCreate(
                    ['series_id' => $series->id, 'episode_number' => $ep['num']],
                    [
                        'title' => $ep['title'],
                        'slug' => Str::slug($ep['title']) ?: ($es['slug'] . '-ep-' . $ep['num']),
                        'description' => 'ભક્તિમય દર્શન અને કીર્તનનો પાવન અનુભવ.',
                        'thumbnail' => $es['thumbnail'],
                        'video_url' => $sampleVideos[$idx % count($sampleVideos)],
                        'video_source_type' => 'external',
                        'duration_seconds' => $ep['dur'],
                        'language' => 'gu',
                        'deity_slug' => $ep['deity'],
                        'sub_type' => $ep['sub'],
                        'is_premium' => false,
                        'status' => 'published',
                        'display_order' => $ep['num'],
                        'views_count' => 3500 + ($idx * 1250),
                    ]
                );
            }
        }

        // 5. Curated Editorial Playlists
        $allTracks = AudioTrack::where('status', 'published')->get();
        $playlistsData = [
            [
                'slug' => 'pratah-suprabhat-aarti',
                'title' => 'પ્રાતઃ સુપ્રભાત આરતી સંગ્રહ',
                'description' => 'સૂર્યોદય સાથે દિવસની મંગળ શરૂઆત માટે સવારની પવિત્ર આરતીઓ અને વંદના.',
                'cover_image' => 'images/art/aarti-thali.jpg',
                'deity_slug' => 'ganesh',
                'mood_tag' => 'morning',
                'filter' => fn ($t) => in_array($t->sub_type, ['aarti', 'morning'], true),
            ],
            [
                'slug' => 'sandhya-bhakti-and-aarti',
                'title' => 'સંધ્યા આરતી & સાંજનું ભક્તિ સંગીત',
                'description' => 'સાંજના સમયે ઘર અને મંદિરમાં શાંતિમય વાતાવરણ માટેની આરતીઓ.',
                'cover_image' => 'images/art/ram-ayodhya.jpg',
                'deity_slug' => 'vishnu',
                'mood_tag' => 'evening',
                'filter' => fn ($t) => in_array($t->sub_type, ['aarti', 'evening', 'stotra'], true),
            ],
            [
                'slug' => 'krishna-vrindavan-melodies',
                'title' => 'વૃંદાવન કૃષ્ણ ભજન યાત્રા',
                'description' => 'શ્રી કૃષ્ણ, ગોવિંદ અને વૈષ્ણવ જનના અમર પદો.',
                'cover_image' => 'images/art/krishna-flute.jpg',
                'deity_slug' => 'krishna',
                'mood_tag' => 'devotion',
                'filter' => fn ($t) => $t->deity_slug === 'krishna' || $t->sub_type === 'bhajan',
            ],
            [
                'slug' => 'om-meditation-peace',
                'title' => 'શાંતિ & યોગ ધ્યાન મંત્રો',
                'description' => 'ઊંડા ધ્યાન, પ્રાણાયામ અને માનસિક શાંતિ માટે ૧૦૮ વૈદિક મંત્રો.',
                'cover_image' => 'images/art/vedic-meditation.jpg',
                'deity_slug' => 'meditation',
                'mood_tag' => 'meditation',
                'filter' => fn ($t) => in_array($t->sub_type, ['mantra', 'meditation'], true),
            ],
        ];

        foreach ($playlistsData as $i => $plData) {
            $playlist = Playlist::updateOrCreate(
                ['slug' => $plData['slug']],
                [
                    'user_id' => null,
                    'title' => $plData['title'],
                    'description' => $plData['description'],
                    'cover_image' => $plData['cover_image'],
                    'deity_slug' => $plData['deity_slug'],
                    'mood_tag' => $plData['mood_tag'],
                    'is_public' => true,
                    'is_editorial' => true,
                    'is_featured' => true,
                    'display_order' => $i + 1,
                ]
            );

            if ($playlist->tracks()->count() === 0) {
                $matched = $allTracks->filter($plData['filter'])->take(6)->values();
                if ($matched->isEmpty()) {
                    $matched = $allTracks->take(4)->values();
                }
                foreach ($matched as $pos => $track) {
                    $playlist->tracks()->syncWithoutDetaching([$track->id => ['position' => $pos + 1]]);
                }
            }
        }

        // 6. Seed Real Temple Aarti Schedules (is_live = false when no active stream URL)
        $temples = [
            [
                'slug' => 'somnath-jyotirlinga',
                'temple_name' => 'શ્રી સોમનાથ જ્યોતિર્લિંગ',
                'title' => 'પ્રભાત મહાપૂજા & સંધ્યા શૃંગાર આરતી',
                'location' => 'પ્રભાસ પાટણ, ગુજરાત',
                'deity_slug' => 'shiv',
                'description' => 'પ્રથમ આદિ જ્યોતિર્લિંગ શ્રી સોમનાથ મહાદેવના દૈનિક ત્રિકાળ આરતી અને શૃંગાર દર્શનનું સમયપત્રક.',
                'thumbnail' => 'images/art/shiv-kailash.jpg',
                'aarti_time' => '07:00 AM • 12:00 PM • 07:00 PM',
                'schedule_label' => 'દૈનિક ત્રિકાળ આરતી',
                'next_aarti_at' => now()->setTime(19, 0)->isPast() ? now()->addDay()->setTime(7, 0) : now()->setTime(19, 0),
                'display_order' => 1,
            ],
            [
                'slug' => 'ayodhya-ram-mandir',
                'temple_name' => 'શ્રી રામ જન્મભૂમિ મંદિર',
                'title' => 'શ્રી રામલલ્લા મંગળા & શયન આરતી',
                'location' => 'અયોધ્યા ધામ, ઉત્તર પ્રદેશ',
                'deity_slug' => 'ram',
                'description' => 'અયોધ્યા ધામમાં બિરાજમાન શ્રી રામલલ્લાની દૈનિક આરતી અને શૃંગાર દર્શન.',
                'thumbnail' => 'images/art/ram-ayodhya.jpg',
                'aarti_time' => '06:30 AM • 12:00 PM • 07:30 PM',
                'schedule_label' => 'દૈનિક મંગળા & સંધ્યા આરતી',
                'next_aarti_at' => now()->setTime(19, 30)->isPast() ? now()->addDay()->setTime(6, 30) : now()->setTime(19, 30),
                'display_order' => 2,
            ],
            [
                'slug' => 'dwarkadhish-jagat-mandir',
                'temple_name' => 'દ્વારકાધીશ જગત મંદિર',
                'title' => 'શ્રીજીના સુવર્ણ શૃંગાર & ભોગ આરતી',
                'location' => 'દ્વારકા, ગુજરાત',
                'deity_slug' => 'krishna',
                'description' => 'મોક્ષપુરી દ્વારકાના રાજાધિરાજ ભગવાન દ્વારકાધીશના દૈનિક દર્શન અને આરતી ક્રમ.',
                'thumbnail' => 'images/art/krishna-flute.jpg',
                'aarti_time' => '06:30 AM • 10:30 AM • 07:30 PM',
                'schedule_label' => 'મંગળા & સંધ્યા આરતી',
                'next_aarti_at' => now()->setTime(19, 30)->isPast() ? now()->addDay()->setTime(6, 30) : now()->setTime(19, 30),
                'display_order' => 3,
            ],
            [
                'slug' => 'salangpur-hanumanji',
                'temple_name' => 'સાળંગપુર કષ્ટભંજન હનુમાનજી',
                'title' => 'દિવ્ય રત્નજડિત શૃંગાર & આરતી',
                'location' => 'સાળંગપુર, ગુજરાત',
                'deity_slug' => 'hanuman',
                'description' => 'શ્રી કષ્ટભંજન દેવના પ્રાતઃ શૃંગાર દર્શન અને સાયં આરતી.',
                'thumbnail' => 'images/art/ram-ayodhya.jpg',
                'aarti_time' => '05:30 AM • 11:15 AM • 07:00 PM',
                'schedule_label' => 'મંગળા & શયન આરતી',
                'next_aarti_at' => now()->setTime(19, 0)->isPast() ? now()->addDay()->setTime(5, 30) : now()->setTime(19, 0),
                'display_order' => 4,
            ],
            [
                'slug' => 'kashi-vishwanath-dham',
                'temple_name' => 'શ્રી કાશી વિશ્વનાથ ધામ',
                'title' => 'ગંગા તટ મહાઆરતી & સપ્તર્ષિ આરતી',
                'location' => 'વારાણસી, ઉત્તર પ્રદેશ',
                'deity_slug' => 'shiv',
                'description' => 'કાશી વિશ્વનાથ મંદિરની મંગળા, સપ્તર્ષિ અને શયન આરતી.',
                'thumbnail' => 'images/art/aarti-thali.jpg',
                'aarti_time' => '03:00 AM • 07:00 PM • 10:30 PM',
                'schedule_label' => 'સપ્તર્ષિ & શયન આરતી',
                'next_aarti_at' => now()->setTime(19, 0)->isPast() ? now()->addDay()->setTime(3, 0) : now()->setTime(19, 0),
                'display_order' => 5,
            ],
            [
                'slug' => 'mahakaleshwar-ujjain',
                'temple_name' => 'ઉજ્જૈન મહાકાલેશ્વર જ્યોતિર્લિંગ',
                'title' => 'પ્રભાત દિવ્ય ભસ્મ આરતી દર્શન',
                'location' => 'ઉજ્જૈન, મધ્ય પ્રદેશ',
                'deity_slug' => 'shiv',
                'description' => 'વિશ્વ પ્રસિદ્ધ દક્ષિણામુખી જ્યોતિર્લિંગ મહાકાલેશ્વરની પ્રાતઃ ભસ્મ આરતી.',
                'thumbnail' => 'images/art/shiv-kailash.jpg',
                'aarti_time' => '04:00 AM • 07:00 PM',
                'schedule_label' => 'ભસ્મ આરતી & સંધ્યા આરતી',
                'next_aarti_at' => now()->setTime(19, 0)->isPast() ? now()->addDay()->setTime(4, 0) : now()->setTime(19, 0),
                'display_order' => 6,
            ],
        ];

        foreach ($temples as $temple) {
            LiveStream::updateOrCreate(
                ['slug' => $temple['slug']],
                array_merge($temple, [
                    'stream_url' => null,
                    'stream_type' => 'scheduled',
                    'is_live' => false,
                    'viewers_count' => 0,
                    'is_active' => true,
                ])
            );
        }
    }
}
