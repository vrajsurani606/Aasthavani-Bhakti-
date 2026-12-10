<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Episode;
use App\Models\HomeSection;
use App\Models\HomeSectionItem;
use App\Models\Plan;
use App\Models\Season;
use App\Models\Series;
use App\Models\SupportedLanguage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin and Test Devotee
        $admin = User::firstOrCreate(
            ['phone' => '9876543210'],
            [
                'name' => 'Swami Mahant (Super Admin)',
                'phone_country_code' => '+91',
                'email' => 'admin@bhaktistream.com',
                'password' => Hash::make('Admin@123456'),
                'gender' => 'male',
                'country' => 'IN',
                'language_preference' => 'hi',
                'role' => 'super_admin',
                'avatar' => 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=200&auto=format&fit=crop&q=80',
                'is_active' => true,
            ]
        );

        $testUser = User::firstOrCreate(
            ['phone' => '9123456780'],
            [
                'name' => 'Bhakti Premi (Devotee)',
                'phone_country_code' => '+91',
                'email' => 'devotee@bhaktistream.com',
                'password' => Hash::make('User@123456'),
                'gender' => 'female',
                'country' => 'IN',
                'language_preference' => 'gu',
                'role' => 'user',
                'is_active' => true,
            ]
        );

        // 2. Languages
        $languages = [
            ['code' => 'hi', 'name' => 'Hindi', 'native_name' => 'हिन्दी', 'is_default' => true, 'display_order' => 1],
            ['code' => 'gu', 'name' => 'Gujarati', 'native_name' => 'ગુજરાતી', 'is_default' => false, 'display_order' => 2],
            ['code' => 'sa', 'name' => 'Sanskrit', 'native_name' => 'संस्कृतम्', 'is_default' => false, 'display_order' => 3],
            ['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_default' => false, 'display_order' => 4],
        ];
        foreach ($languages as $lang) {
            SupportedLanguage::firstOrCreate(['code' => $lang['code']], $lang);
        }

        // 3. Categories
        $categoriesData = [
            [
                'name' => 'Bhajan & Kirtan',
                'slug' => 'bhajan-kirtan',
                'description' => 'Soulful and divine bhajans in praise of God',
                'thumbnail' => 'https://images.unsplash.com/photo-1609137144813-7d9921338f24?w=600&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1609137144813-7d9921338f24?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 1,
            ],
            [
                'name' => 'Aarti & Stotram',
                'slug' => 'aarti-stotram',
                'description' => 'Sacred morning and evening aartis and powerful stotrams',
                'thumbnail' => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=600&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 2,
            ],
            [
                'name' => 'Shreemad Bhagavad Gita',
                'slug' => 'bhagavad-gita',
                'description' => 'Chapter-wise nectar and discourse of the Holy Bhagavad Gita',
                'thumbnail' => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=600&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 3,
            ],
            [
                'name' => 'Ram Katha & Ramayan',
                'slug' => 'ram-katha',
                'description' => 'Inspiring life of Maryada Purushottam Shri Ram',
                'thumbnail' => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=600&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 4,
            ],
            [
                'name' => 'Shiv Mahima & Jyotirlinga',
                'slug' => 'shiv-mahima',
                'description' => 'Om Namah Shivaya - Sacred Shiv Kathas and Jyotirlinga Darshan',
                'thumbnail' => 'https://images.unsplash.com/photo-1545063914-a1a6eb821c88?w=600&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1545063914-a1a6eb821c88?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 5,
            ],
            [
                'name' => 'Hanuman Chalisa & Bhakti',
                'slug' => 'hanuman-bhakti',
                'description' => 'Sankatmochan Hanuman path, Sundarkand, and Chalisa',
                'thumbnail' => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=600&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 6,
            ],
            [
                'name' => 'Meditation & Mantras',
                'slug' => 'meditation-mantras',
                'description' => 'Gayatri mantra, Mahamrityunjaya, and Vedic wellness sounds',
                'thumbnail' => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=600&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 7,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::firstOrCreate(['slug' => $cat['slug']], $cat);
        }

        // Add Category Translations
        $catTranslations = [
            'bhajan-kirtan' => ['hi' => 'भजन और कीर्तन', 'gu' => 'ભજન અને કીર્તન'],
            'aarti-stotram' => ['hi' => 'आरती और स्तोत्र', 'gu' => 'આરતી અને સ્તોત્ર'],
            'bhagavad-gita' => ['hi' => 'श्रीमद् भगवद्गीता', 'gu' => 'શ્રીમદ્ ભગવદ્ગીતા'],
            'ram-katha' => ['hi' => 'श्री राम कथा', 'gu' => 'શ્રી રામ કથા'],
            'shiv-mahima' => ['hi' => 'शिव महिमा एवं दर्शन', 'gu' => 'શિવ મહિમા અને દર્શન'],
            'hanuman-bhakti' => ['hi' => 'हनुमान भक्ति एवं सुंदरकाण्ड', 'gu' => 'હનુમાન ભક્તિ'],
            'meditation-mantras' => ['hi' => 'वैदिक ध्यान एवं शांति मंत्र', 'gu' => 'ધ્યાન અને શાંતિ મંત્ર'],
        ];

        foreach ($catTranslations as $slug => $translations) {
            if (isset($categories[$slug])) {
                foreach ($translations as $code => $name) {
                    $categories[$slug]->translations()->updateOrCreate(
                        ['language_code' => $code],
                        ['name' => $name, 'description' => $categories[$slug]->description]
                    );
                }
            }
        }

        // 4. Unified Single VIP Plan (₹5 for 1-Day Trial, then ₹599/month)
        Plan::whereNotIn('slug', ['bhakti-vip'])->update(['is_active' => false]);

        $vipPlan = Plan::updateOrCreate(
            ['slug' => 'bhakti-vip'],
            [
                'name' => 'Bhakti VIP Membership',
                'razorpay_plan_id' => env('RAZORPAY_VIP_PLAN_ID'),
                'description' => 'Ad-free 4K Katha series, unlimited Bhajans, Aartis, Vedic Mantras & Live Temple Darshan across devices.',
                'price' => 599.00,
                'trial_price' => 5.00,
                'currency' => 'INR',
                'billing_interval' => 'monthly',
                'duration_days' => 30,
                'trial_duration_days' => 1,
                'has_audio_access' => true,
                'has_video_access' => true,
                'has_download' => true,
                'max_devices' => 4,
                'is_active' => true,
                'display_order' => 1,
                'badge' => '₹5 Trial',
            ]
        );

        // Give Test Devotee an active trial
        if ($vipPlan && !$testUser->subscriptions()->exists()) {
            $testUser->subscriptions()->create([
                'plan_id' => $vipPlan->id,
                'status' => 'trial',
                'trial_ends_at' => now()->addDay(),
                'starts_at' => now(),
                'ends_at' => now()->addDay(),
                'auto_renew' => true,
            ]);
        }

        // 5. Video Series and Episodes
        $sampleVideos = [
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4',
        ];

        // Series 1: Bhagavad Gita
        $series1 = Series::firstOrCreate(
            ['slug' => 'bhagavad-gita-amritvani'],
            [
                'title' => 'श्रीमद् भगवद्गीता अमृतवाणी - जीवन का सार',
                'description' => 'कुरुक्षेत्र के पावन रणक्षेत्र में योगेश्वर श्री कृष्ण द्वारा अर्जुन को दिया गया दिव्य ज्ञान।',
                'thumbnail' => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=800&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=1600&auto=format&fit=crop&q=85',
                'category_id' => $categories['bhagavad-gita']->id,
                'available_languages' => ['hi', 'gu', 'sa', 'en'],
                'artist_narrator' => 'स्वामी चिन्मयानंद जी महाराज',
                'total_episodes' => 5,
                'content_type' => 'video',
                'is_premium' => false, // Free series for user acquisition
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now(),
            ]
        );

        $season1 = Season::firstOrCreate(
            ['series_id' => $series1->id, 'season_number' => 1],
            ['title' => 'अध्याय १ से ५ - कर्मयोग एवं निष्काम भक्ति', 'description' => 'प्रथम पांच अध्यायों का गूढ़ रहस्य']
        );

        $episodesSeries1 = [
            ['num' => 1, 'title' => 'प्रथम अध्याय: अर्जुन विषाद योग - द्वंद्व और मोह', 'duration' => 1420, 'premium' => false],
            ['num' => 2, 'title' => 'द्वितीय अध्याय: सांख्य योग - आत्मा की अमरता', 'duration' => 1650, 'premium' => false],
            ['num' => 3, 'title' => 'तृतीय अध्याय: कर्मयोग - कर्म ही पूजा है', 'duration' => 1890, 'premium' => false],
            ['num' => 4, 'title' => 'चतुर्थ अध्याय: ज्ञान कर्म संन्यास योग - अवतार रहस्य', 'duration' => 1750, 'premium' => true],
            ['num' => 5, 'title' => 'पंचम अध्याय: संन्यास योग - आंतरिक शांति', 'duration' => 2100, 'premium' => true],
        ];

        foreach ($episodesSeries1 as $idx => $ep) {
            Episode::firstOrCreate(
                ['series_id' => $series1->id, 'episode_number' => $ep['num']],
                [
                    'season_id' => $season1->id,
                    'title' => $ep['title'],
                    'slug' => Str::slug($ep['title']),
                    'description' => 'परम पावन श्रीमद् भगवद्गीता के इस अंक में जानें जीवन की कठिनाइयों से उबरने का मार्ग।',
                    'thumbnail' => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=800&auto=format&fit=crop&q=85',
                    'video_url' => $sampleVideos[$idx % count($sampleVideos)],
                    'video_source_type' => 'external',
                    'duration_seconds' => $ep['duration'],
                    'language' => 'hi',
                    'is_premium' => $ep['premium'],
                    'status' => 'published',
                    'display_order' => $ep['num'],
                    'views_count' => rand(1500, 9500),
                ]
            );
        }

        // Series 2: Ram Katha
        $series2 = Series::firstOrCreate(
            ['slug' => 'sampurna-shri-ram-katha'],
            [
                'title' => 'सम्पूर्ण श्री राम कथा - मर्यादा पुरुषोत्तम चरित्र',
                'description' => 'भगवान श्री राम के आदर्श जीवन, त्याग, धर्म और भक्ति से ओत-प्रोत संगीतमय कथा।',
                'thumbnail' => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=800&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=1600&auto=format&fit=crop&q=85',
                'category_id' => $categories['ram-katha']->id,
                'available_languages' => ['hi', 'gu'],
                'artist_narrator' => 'पूज्य प्रेमभूषण जी महाराज',
                'total_episodes' => 4,
                'content_type' => 'video',
                'is_premium' => true, // Premium Series
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now(),
            ]
        );

        $episodesSeries2 = [
            ['num' => 1, 'title' => 'बालकाण्ड: श्रीराम प्राकट्य महोत्सव एवं बाललीला', 'duration' => 2450, 'premium' => false], // 1st episode free teaser
            ['num' => 2, 'title' => 'अयोध्याकाण्ड: पितृ आज्ञा पालन एवं वन गमन', 'duration' => 2800, 'premium' => true],
            ['num' => 3, 'title' => 'अरण्यकाण्ड: शबरी उद्धार एवं भक्ति तत्व', 'duration' => 2600, 'premium' => true],
            ['num' => 4, 'title' => 'किष्किन्धा व लंकाकाण्ड: सेतु निर्माण एवं विजय', 'duration' => 3200, 'premium' => true],
        ];

        foreach ($episodesSeries2 as $idx => $ep) {
            Episode::firstOrCreate(
                ['series_id' => $series2->id, 'episode_number' => $ep['num']],
                [
                    'title' => $ep['title'],
                    'slug' => Str::slug($ep['title']),
                    'description' => 'श्री राम कथा के पावन प्रसंग से अपने जीवन को पावन और धर्ममय बनाएं।',
                    'thumbnail' => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=800&auto=format&fit=crop&q=85',
                    'video_url' => $sampleVideos[($idx + 1) % count($sampleVideos)],
                    'video_source_type' => 'external',
                    'duration_seconds' => $ep['duration'],
                    'language' => 'hi',
                    'is_premium' => $ep['premium'],
                    'status' => 'published',
                    'display_order' => $ep['num'],
                    'views_count' => rand(2000, 12000),
                ]
            );
        }

        // 6. Audio Albums and Tracks
        $sampleAudios = [
            'https://ia800201.us.archive.org/12/items/OmChantingMeditation_201610/Om%20Chanting%20Meditation.mp3',
            'https://ia800705.us.archive.org/24/items/GayatriMantra108TimesByAnuradhaPaudwal/Gayatri%20Mantra%20108%20times%20by%20Anuradha%20Paudwal.mp3',
            'https://ia800301.us.archive.org/15/items/MahaMrityunjayaMantra108Times_201610/Maha%20Mrityunjaya%20Mantra%20108%20Times.mp3',
            'https://ia800501.us.archive.org/11/items/HanumanChalisa_201610/Hanuman%20Chalisa.mp3',
        ];

        $album1 = AudioAlbum::firstOrCreate(
            ['slug' => 'pratah-divya-aartiyan'],
            [
                'title' => 'प्रातःकालीन दिव्य आरतियां (Morning Sacred Aartis)',
                'description' => 'दिन की शुरुआत करें इन अति मनभावन और पवित्र आरतियों के साथ।',
                'thumbnail' => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=800&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=1600&auto=format&fit=crop&q=85',
                'artist_narrator' => 'अनुराधा पौडवाल एवं पं. जसराज',
                'category_id' => $categories['aarti-stotram']->id,
                'language' => 'hi',
                'is_premium' => false,
                'is_featured' => true,
                'status' => 'published',
            ]
        );

        $tracks1 = [
            ['title' => 'जय गणेश देवा - सुखकर्ता दुखहर्ता आरती', 'artist' => 'अनुराधा पौડવાલ', 'duration' => 380, 'premium' => false],
            ['title' => 'श्री हनुमान चालीसा - संकटमोचन हनुमान', 'artist' => 'हरिहरन', 'duration' => 590, 'premium' => false],
            ['title' => 'ॐ जय जगदीश हरे - संध्या आरती', 'artist' => 'सुरेश वाडेकर', 'duration' => 450, 'premium' => false],
            ['title' => 'कर्पूरगौरं करुणावतारं - महादेव स्तुति', 'artist' => 'शंकर महादेवन', 'duration' => 320, 'premium' => true],
        ];

        foreach ($tracks1 as $idx => $t) {
            AudioTrack::firstOrCreate(
                ['slug' => Str::slug($t['title'])],
                [
                    'album_id' => $album1->id,
                    'category_id' => $categories['aarti-stotram']->id,
                    'title' => $t['title'],
                    'description' => 'दिव्य और ऊर्जावान भक्ति का संचार करने वाली प्रार्थना।',
                    'audio_url' => $sampleAudios[$idx % count($sampleAudios)],
                    'thumbnail' => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=800&auto=format&fit=crop&q=85',
                    'duration_seconds' => $t['duration'],
                    'artist_narrator' => $t['artist'],
                    'language' => 'hi',
                    'is_premium' => $t['premium'],
                    'display_order' => $idx + 1,
                    'plays_count' => rand(5000, 35000),
                    'status' => 'published',
                ]
            );
        }

        $album2 = AudioAlbum::firstOrCreate(
            ['slug' => 'vedic-peace-mantras'],
            [
                'title' => 'शांतिदायक महामृत्युंजय एवं गायत्री मंत्र',
                'description' => '१०८ बार पावन वैदिक मंत्रोच्चारण जो मानसिक शांति और आरोग्य प्रदान करता है।',
                'thumbnail' => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800&auto=format&fit=crop&q=85',
                'banner' => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=1600&auto=format&fit=crop&q=85',
                'artist_narrator' => 'ऋषिकेश वेद पाठी विद्वान',
                'category_id' => $categories['meditation-mantras']->id,
                'language' => 'sa',
                'is_premium' => true,
                'is_featured' => true,
                'status' => 'published',
            ]
        );

        $tracks2 = [
            ['title' => 'ॐ भूर्भुवः स्वः - गायत्री मंत्र (108 आवर्तन)', 'artist' => 'वेद ध्वनि आश्रम', 'duration' => 1240, 'premium' => false],
            ['title' => 'महामृत्युंजय मंत्र - त्र्यम्बकं यजामहे (संजीवनी जाप)', 'artist' => 'पं. विद्याधर', 'duration' => 1450, 'premium' => true],
            ['title' => 'ॐ नमः शिवाय - अखंड शिव ध्यान धुन', 'artist' => 'कैलाश ध्यान मंडल', 'duration' => 1800, 'premium' => true],
        ];

        foreach ($tracks2 as $idx => $t) {
            AudioTrack::firstOrCreate(
                ['slug' => Str::slug($t['title'])],
                [
                    'album_id' => $album2->id,
                    'category_id' => $categories['meditation-mantras']->id,
                    'title' => $t['title'],
                    'description' => 'आध्यात्मिक ऊर्जा एवं मानसिक शांति हेतु नियमित श्रवण करें।',
                    'audio_url' => $sampleAudios[($idx + 1) % count($sampleAudios)],
                    'thumbnail' => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800&auto=format&fit=crop&q=85',
                    'duration_seconds' => $t['duration'],
                    'artist_narrator' => $t['artist'],
                    'language' => 'sa',
                    'is_premium' => $t['premium'],
                    'display_order' => $idx + 1,
                    'plays_count' => rand(8000, 48000),
                    'status' => 'published',
                ]
            );
        }

        // 7. Home Screen Sections
        $sections = [
            ['key' => 'hero_banners', 'title' => 'Featured Darshan & Series', 'type' => 'banner_carousel', 'order' => 1],
            ['key' => 'trending_kathas', 'title' => 'Trending Spiritual Videos', 'type' => 'trending_videos', 'order' => 2],
            ['key' => 'divine_audio', 'title' => 'Popular Morning Bhajans & Aartis', 'type' => 'popular_bhajans', 'order' => 3],
            ['key' => 'sacred_categories', 'title' => 'Explore By Category', 'type' => 'category_grid', 'order' => 4],
        ];

        foreach ($sections as $s) {
            HomeSection::firstOrCreate(
                ['section_key' => $s['key']],
                [
                    'title' => $s['title'],
                    'section_type' => $s['type'],
                    'display_order' => $s['order'],
                    'is_active' => true,
                ]
            );
        }

        // 8. CMS Pages
        $pages = [
            [
                'slug' => 'about-us',
                'title' => 'About Bhakti Devotional Platform',
                'content' => 'Bhakti Stream is a sacred digital sanctuary dedicated to bringing the timeless spiritual heritage of Sanatan Dharma into every home. With high-definition video kathas, soul-cleansing bhajans, and Vedic mantras, we connect millions of devotees worldwide to the supreme divinity.',
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'content' => 'We treat your personal information with absolute respect and sanctity. We do not sell or monetize personal data. OTP-verified mobile numbers are utilized strictly for account access and subscription maintenance under AES-256 data security.',
            ],
            [
                'slug' => 'terms-conditions',
                'title' => 'Terms of Service',
                'content' => 'All sacred media provided on Bhakti Stream is intended for private spiritual devotion and study. Unauthorized commercial broadcast, ripping, or circumvention of digital rights is strictly prohibited.',
            ],
            [
                'slug' => 'faq',
                'title' => 'Frequently Asked Questions',
                'content' => 'Q: Can I use Bhakti Stream on multiple devices? Yes, depending on your plan you can connect up to 4 devices simultaneously. Q: How does the free trial work? Your 7-day trial gives instant full access with zero commitment.',
            ],
        ];

        foreach ($pages as $p) {
            CmsPage::firstOrCreate(['slug' => $p['slug']], $p);
        }

        // 9. App Settings
        $settings = [
            ['key' => 'platform_name', 'value' => 'Bhakti Devotional Streaming', 'group' => 'general'],
            ['key' => 'contact_email', 'value' => 'support@bhaktistream.com', 'group' => 'general'],
            ['key' => 'support_phone', 'value' => '+91 1800 123 4567', 'group' => 'general'],
            ['key' => 'stream_expiry_minutes', 'value' => '30', 'group' => 'security'],
            ['key' => 'maintenance_mode', 'value' => '0', 'group' => 'general'],
            ['key' => 'razorpay_active', 'value' => '1', 'group' => 'payment'],
        ];

        foreach ($settings as $st) {
            AppSetting::firstOrCreate(['key' => $st['key']], $st);
        }

        $this->call(BhaktiCatalogEnrichmentSeeder::class);
    }
}
