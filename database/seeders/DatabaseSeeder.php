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
        // F-09 FIX: Admin account seeded with a TEMPORARY password.
        // On first login, super admin MUST change this password immediately.
        // In production: run php artisan tinker and set a strong unique password before launch.
        $admin = User::firstOrCreate(
            ['phone' => '9876543210'],
            [
                'name'                => 'Platform Admin (Super Admin)',
                'phone_country_code'  => '+91',
                'email'               => 'admin@aasthavani.com',
                'password'            => Hash::make('CHANGE_ME_IMMEDIATELY_' . Str::random(12)),
                'gender'              => 'male',
                'country'             => 'IN',
                'language_preference' => 'en',
                'role'                => 'super_admin',
                'is_active'           => true,
            ]
        );

        $testUser = User::firstOrCreate(
            ['phone' => '9123456780'],
            [
                'name' => 'Bhakti Premi (Devotee)',
                'phone_country_code' => '+91',
                'email' => 'devotee@aasthavani.com',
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

        // 4. Unified Single VIP Plan (₹3 for 1-Day Trial, then ₹699 every 3 months / quarterly)
        Plan::whereNotIn('slug', ['bhakti-vip'])->update(['is_active' => false]);

        // F-07 FIX: Single canonical pricing — ₹5 1-day trial → ₹599/month.
        // All other references (LegalController, CompleteEnglishSeeder, API docs) have been updated to match.
        $vipPlan = Plan::updateOrCreate(
            ['slug' => 'bhakti-vip'],
            [
                'name'                => 'Aasthavani VIP Membership',
                'razorpay_plan_id'    => config('services.razorpay.vip_plan_id'),
                'description'         => 'Unlimited ad-free 4K Katha series, Bhajans, Aartis, Vedic Mantras & Live Temple Darshan across up to 4 devices. ₹5 1-Day Trial, then ₹599 every month.',
                'price'               => 599.00,
                'trial_price'         => 5.00,
                'currency'            => 'INR',
                'billing_interval'    => 'monthly',
                'duration_days'       => 30,
                'trial_duration_days' => 1,
                'has_audio_access'    => true,
                'has_video_access'    => true,
                'has_download'        => true,
                'max_devices'         => 4,
                'is_active'           => true,
                'display_order'       => 1,
                'badge'               => '₹5 Trial',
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
            'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
            'https://www.w3schools.com/html/mov_bbb.mp4',
            'https://media.w3.org/2010/05/sintel/trailer.mp4',
        ];

        // Series 1: Bhagavad Gita
        $series1 = Series::firstOrCreate(
            ['slug' => 'bhagavad-gita-amritvani'],
            [
                'title' => 'Shreemad Bhagavad Gita — Sacred Wisdom',
                'description' => 'Timeless spiritual guidance spoken by Lord Krishna to Arjuna on Karma Yoga, devotion, and inner peace.',
                'thumbnail' => 'images/art/krishna-flute.jpg',
                'banner' => 'images/art/krishna-flute.jpg',
                'category_id' => $categories['bhagavad-gita']->id,
                'available_languages' => ['en', 'hi', 'gu', 'sa'],
                'artist_narrator' => 'Swami Chinmayananda',
                'total_episodes' => 3,
                'content_type' => 'video',
                'is_premium' => false,
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now(),
            ]
        );

        $season1 = Season::firstOrCreate(
            ['series_id' => $series1->id, 'season_number' => 1],
            ['title' => 'Chapters 1 to 3 — Karma & Devotion', 'description' => 'Foundational teachings on duty and selfless action']
        );

        $episodesSeries1 = [
            ['num' => 1, 'title' => 'Chapter 1: Arjuna Vishada Yoga — Overcoming Doubt', 'duration' => 30, 'premium' => false],
            ['num' => 2, 'title' => 'Chapter 2: Sankhya Yoga — The Eternal Soul', 'duration' => 10, 'premium' => false],
            ['num' => 3, 'title' => 'Chapter 3: Karma Yoga — Action as Worship', 'duration' => 52, 'premium' => true],
        ];

        foreach ($episodesSeries1 as $idx => $ep) {
            Episode::firstOrCreate(
                ['series_id' => $series1->id, 'episode_number' => $ep['num']],
                [
                    'season_id' => $season1->id,
                    'title' => $ep['title'],
                    'slug' => Str::slug($ep['title']),
                    'description' => 'Explore the sacred verses of the Shreemad Bhagavad Gita for clarity and spiritual strength.',
                    'thumbnail' => 'images/art/krishna-flute.jpg',
                    'video_url' => $sampleVideos[$idx % count($sampleVideos)],
                    'video_source_type' => 'external',
                    'duration_seconds' => $ep['duration'],
                    'language' => 'en',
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
                'title' => 'Complete Shri Ram Katha — Tales of Dharma',
                'description' => 'Devotional narration celebrating the life, virtues, and grace of Lord Shri Rama.',
                'thumbnail' => 'images/art/ram-ayodhya.jpg',
                'banner' => 'images/art/ram-ayodhya.jpg',
                'category_id' => $categories['ram-katha']->id,
                'available_languages' => ['en', 'hi', 'gu'],
                'artist_narrator' => 'Pujya Prembhushan Ji',
                'total_episodes' => 2,
                'content_type' => 'video',
                'is_premium' => true,
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now(),
            ]
        );

        $episodesSeries2 = [
            ['num' => 1, 'title' => 'Balakanda: Sacred Birth of Shri Rama', 'duration' => 10, 'premium' => false],
            ['num' => 2, 'title' => 'Ayodhyakanda: Path of Dharma & Devotion', 'duration' => 52, 'premium' => true],
        ];

        foreach ($episodesSeries2 as $idx => $ep) {
            Episode::firstOrCreate(
                ['series_id' => $series2->id, 'episode_number' => $ep['num']],
                [
                    'title' => $ep['title'],
                    'slug' => Str::slug($ep['title']),
                    'description' => 'Immerse yourself in the sacred chapters of Shri Ram Katha.',
                    'thumbnail' => 'images/art/ram-ayodhya.jpg',
                    'video_url' => $sampleVideos[($idx + 1) % count($sampleVideos)],
                    'video_source_type' => 'external',
                    'duration_seconds' => $ep['duration'],
                    'language' => 'en',
                    'is_premium' => $ep['premium'],
                    'status' => 'published',
                    'display_order' => $ep['num'],
                    'views_count' => rand(2000, 12000),
                ]
            );
        }

        // 6. Audio Albums and Tracks (concise, verified locally-hosted playable audio)
        $sampleAudios = [
            'audio/morning-aarti-bells.wav',
            'audio/hanuman-chalisa-chime.wav',
            'audio/gayatri-tanpura.wav',
            'audio/om-meditation.wav',
        ];

        $album1 = AudioAlbum::firstOrCreate(
            ['slug' => 'pratah-divya-aartiyan'],
            [
                'title' => 'Morning Sacred Aartis',
                'description' => 'Begin your morning with serene temple chimes and uplifting devotional prayers.',
                'thumbnail' => 'images/art/aarti-thali.jpg',
                'banner' => 'images/art/aarti-thali.jpg',
                'artist_narrator' => 'Anuradha Paudwal & Hariharan',
                'category_id' => $categories['aarti-stotram']->id,
                'language' => 'en',
                'is_premium' => false,
                'is_featured' => true,
                'status' => 'published',
            ]
        );

        $tracks1 = [
            ['title' => 'Jai Ganesh Deva — Morning Aarti', 'artist' => 'Anuradha Paudwal', 'sub_type' => 'aarti', 'deity' => 'ganesh', 'duration' => 18, 'premium' => true],
            ['title' => 'Shri Hanuman Chalisa — Temple Chimes', 'artist' => 'Hariharan', 'sub_type' => 'chalisa', 'deity' => 'hanuman', 'duration' => 18, 'premium' => true],
            ['title' => 'Om Jai Jagdish Hare — Evening Aarti', 'artist' => 'Suresh Wadkar', 'sub_type' => 'aarti', 'deity' => 'vishnu', 'duration' => 18, 'premium' => true],
        ];

        foreach ($tracks1 as $idx => $t) {
            AudioTrack::firstOrCreate(
                ['slug' => Str::slug($t['title'])],
                [
                    'album_id' => $album1->id,
                    'category_id' => $categories['aarti-stotram']->id,
                    'title' => $t['title'],
                    'description' => 'Peaceful morning and evening temple devotional audio.',
                    'audio_url' => $sampleAudios[$idx % count($sampleAudios)],
                    'thumbnail' => 'images/art/aarti-thali.jpg',
                    'duration_seconds' => $t['duration'],
                    'artist_narrator' => $t['artist'],
                    'sub_type' => $t['sub_type'],
                    'deity_slug' => $t['deity'],
                    'language' => 'en',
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
                'title' => 'Vedic Peace & Meditation Mantras',
                'description' => 'Calming 432Hz tanpura and Om resonance for deep meditation and daily prayer.',
                'thumbnail' => 'images/art/vedic-meditation.jpg',
                'banner' => 'images/art/vedic-meditation.jpg',
                'artist_narrator' => 'Rishikesh Vedic Ensemble',
                'category_id' => $categories['meditation-mantras']->id,
                'language' => 'en',
                'is_premium' => false,
                'is_featured' => true,
                'status' => 'published',
            ]
        );

        $tracks2 = [
            ['title' => 'Gayatri Mantra — Morning Tanpura Meditation', 'artist' => 'Vedic Ashram', 'sub_type' => 'mantra', 'deity' => 'meditation', 'duration' => 18, 'premium' => true],
            ['title' => 'Om Namah Shivaya — Kailash Dhun', 'artist' => 'Shankar Mahadevan', 'sub_type' => 'bhajan', 'deity' => 'shiv', 'duration' => 18, 'premium' => true],
        ];

        foreach ($tracks2 as $idx => $t) {
            AudioTrack::firstOrCreate(
                ['slug' => Str::slug($t['title'])],
                [
                    'album_id' => $album2->id,
                    'category_id' => $categories['meditation-mantras']->id,
                    'title' => $t['title'],
                    'description' => 'Sacred Vedic meditation drone for mental peace and spiritual focus.',
                    'audio_url' => $sampleAudios[($idx + 2) % count($sampleAudios)],
                    'thumbnail' => $t['deity'] === 'shiv' ? 'images/art/shiv-kailash.jpg' : 'images/art/vedic-meditation.jpg',
                    'duration_seconds' => $t['duration'],
                    'artist_narrator' => $t['artist'],
                    'sub_type' => $t['sub_type'],
                    'deity_slug' => $t['deity'],
                    'language' => 'en',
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

        // 8. CMS Pages (synchronized with LegalController canonical defaults)
        $legalCtrl = app(\App\Http\Controllers\Client\LegalController::class);
        $pages = [
            [
                'slug' => 'about-us',
                'title' => 'About Aasthavani (PARTH INFOTECH)',
                'content' => $legalCtrl->defaultAboutUs(),
                'is_published' => true,
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'content' => $legalCtrl->defaultPrivacyPolicy(),
                'is_published' => true,
            ],
            [
                'slug' => 'terms-conditions',
                'title' => 'Terms & Conditions (User Agreement)',
                'content' => $legalCtrl->defaultUserAgreement(),
                'is_published' => true,
            ],
            [
                'slug' => 'refund-policy',
                'title' => 'Refund Policy',
                'content' => $legalCtrl->defaultRefundPolicy(),
                'is_published' => true,
            ],
            [
                'slug' => 'cancellation-policy',
                'title' => 'Cancellation Policy',
                'content' => $legalCtrl->defaultCancellationPolicy(),
                'is_published' => true,
            ],
            [
                'slug' => 'delivery-policy',
                'title' => 'Digital Service Delivery Policy',
                'content' => $legalCtrl->defaultDeliveryPolicy(),
                'is_published' => true,
            ],
            [
                'slug' => 'subscription-terms',
                'title' => 'Subscription & AutoPay Mandate Terms',
                'content' => $legalCtrl->defaultSubscriptionTerms(),
                'is_published' => true,
            ],
            [
                'slug' => 'grievance-redressal',
                'title' => 'Grievance Redressal & Merchant Details',
                'content' => $legalCtrl->defaultGrievanceRedressal(),
                'is_published' => true,
            ],
            [
                'slug' => 'faq',
                'title' => 'Frequently Asked Questions',
                'content' => '<p><strong>Q: How does the Aasthavani VIP plan work?</strong><br>Eligible new devotees unlock full access for 1 day at ₹3, followed by ₹699 every 3 months (90 days, inclusive of 18% GST). You can cancel anytime from Profile or Pricing.</p><p><strong>Q: Can I stream on multiple devices?</strong><br>Yes, up to 4 household devices are supported simultaneously.</p><p><strong>Q: Who operates Aasthavani?</strong><br>PARTH INFOTECH (GSTIN: 24CTYPJ4058C1ZH), First Floor, Shop No 3G &amp; 3F, M H Desai Complex, Deodar Road, Deodar, District: Vav Tharad, Gujarat - 385330.</p>',
                'is_published' => true,
            ],
        ];

        foreach ($pages as $p) {
            CmsPage::updateOrCreate(['slug' => $p['slug']], $p);
        }

        // 9. App Settings
        $settings = [
            ['key' => 'platform_name', 'value' => 'Aasthavani — PARTH INFOTECH', 'group' => 'general'],
            ['key' => 'app_name', 'value' => 'Aasthavani', 'group' => 'general'],
            ['key' => 'contact_email', 'value' => 'support@aasthavani.com', 'group' => 'general'],
            ['key' => 'support_email', 'value' => 'support@aasthavani.com', 'group' => 'general'],
            ['key' => 'support_phone', 'value' => '+91 97240 85965', 'group' => 'general'],
            ['key' => 'support_hours', 'value' => '10:00 AM – 7:00 PM IST (Monday – Saturday)', 'group' => 'general'],
            ['key' => 'stream_expiry_minutes', 'value' => '30', 'group' => 'security'],
            ['key' => 'maintenance_mode', 'value' => '0', 'group' => 'general'],
            ['key' => 'razorpay_active', 'value' => '1', 'group' => 'payment'],
        ];

        foreach ($settings as $st) {
            AppSetting::firstOrCreate(['key' => $st['key']], $st);
        }
    }
}

// NOTE: To run the full English-only seed, use:
//   php artisan db:seed --class=CompleteEnglishSeeder
