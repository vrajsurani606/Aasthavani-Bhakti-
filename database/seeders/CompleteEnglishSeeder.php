<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Artist;
use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Episode;
use App\Models\HomeSection;
use App\Models\LiveStream;
use App\Models\Plan;
use App\Models\Playlist;
use App\Models\Season;
use App\Models\Series;
use App\Models\SupportedLanguage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompleteEnglishSeeder extends Seeder
{
    /**
     * Complete English Database Seeder for Bhakti (Aasthavani) Platform.
     * Covers: Users, Languages, Categories, Artists, Plan, Series, Episodes,
     *         Audio Albums, Tracks, Playlists, Live Streams, Home Sections,
     *         CMS Pages, and App Settings — all content in English.
     */
    public function run(): void
    {
        $this->seedUsers();
        $this->seedLanguages();
        $categories = $this->seedCategories();
        $artists = $this->seedArtists();
        $plan = $this->seedPlan($categories);
        $this->seedVideoSeries($categories, $artists);
        $albums = $this->seedAudioAlbums($categories, $artists);
        $this->seedAudioTracks($categories, $artists, $albums);
        $this->seedPlaylists();
        $this->seedLiveStreams();
        $this->seedHomeSections();
        $this->seedCmsPages();
        $this->seedAppSettings();
    }

    // =========================================================================
    // 1. USERS
    // =========================================================================
    protected function seedUsers(): void
    {
        // F-09 FIX: Temporary password — must be changed before production use.
        User::firstOrCreate(
            ['phone' => '9876543210'],
            [
                'name'                => 'Platform Admin',
                'phone_country_code'  => '+91',
                'email'               => 'admin@bhaktistream.com',
                'password'            => Hash::make('CHANGE_ME_IMMEDIATELY_' . Str::random(12)),
                'gender'              => 'male',
                'country'             => 'IN',
                'language_preference' => 'en',
                'role'                => 'super_admin',
                'is_active'           => true,
            ]
        );

        User::firstOrCreate(
            ['phone' => '9123456780'],
            [
                'name' => 'John Smith (Test Devotee)',
                'phone_country_code' => '+91',
                'email' => 'user@bhaktistream.com',
                'password' => Hash::make('User@123456'),
                'gender' => 'male',
                'country' => 'IN',
                'language_preference' => 'en',
                'role' => 'user',
                'is_active' => true,
            ]
        );
    }

    // =========================================================================
    // 2. SUPPORTED LANGUAGES
    // =========================================================================
    protected function seedLanguages(): void
    {
        $rows = [
            ['code' => 'en', 'name' => 'English',   'native_name' => 'English',    'is_default' => true,  'display_order' => 1],
            ['code' => 'hi', 'name' => 'Hindi',     'native_name' => 'हिन्दी',    'is_default' => false, 'display_order' => 2],
            ['code' => 'gu', 'name' => 'Gujarati',  'native_name' => 'ગુજરાતી',   'is_default' => false, 'display_order' => 3],
            ['code' => 'sa', 'name' => 'Sanskrit',  'native_name' => 'संस्कृतम्', 'is_default' => false, 'display_order' => 4],
        ];
        foreach ($rows as $row) {
            SupportedLanguage::firstOrCreate(['code' => $row['code']], $row);
        }
    }

    // =========================================================================
    // 3. CATEGORIES
    // =========================================================================
    protected function seedCategories(): array
    {
        $rows = [
            [
                'name'        => 'Bhajans & Devotional Songs',
                'slug'        => 'bhajan-kirtan',
                'description' => 'Soulful devotional songs and hymns in praise of the Divine',
                'thumbnail'   => 'https://images.unsplash.com/photo-1609137144813-7d9921338f24?w=600&auto=format&fit=crop&q=85',
                'banner'      => 'https://images.unsplash.com/photo-1609137144813-7d9921338f24?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 1,
            ],
            [
                'name'        => 'Sacred Prayers & Hymns',
                'slug'        => 'aarti-stotram',
                'description' => 'Traditional morning and evening prayers, aartis, and powerful Sanskrit hymns',
                'thumbnail'   => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=600&auto=format&fit=crop&q=85',
                'banner'      => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 2,
            ],
            [
                'name'        => 'Bhagavad Gita Wisdom',
                'slug'        => 'bhagavad-gita',
                'description' => "Divine teachings from the sacred Bhagavad Gita — life's eternal philosophy",
                'thumbnail'   => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=600&auto=format&fit=crop&q=85',
                'banner'      => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 3,
            ],
            [
                'name'        => 'Ramayana & Lord Rama',
                'slug'        => 'ram-katha',
                'description' => 'Epic tales of Lord Rama — symbol of righteousness, duty, and dharma',
                'thumbnail'   => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=600&auto=format&fit=crop&q=85',
                'banner'      => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 4,
            ],
            [
                'name'        => 'Lord Shiva & Sacred Temples',
                'slug'        => 'shiv-mahima',
                'description' => 'Meditations on Lord Shiva and darshan of the 12 sacred Jyotirlingas',
                'thumbnail'   => 'https://images.unsplash.com/photo-1545063914-a1a6eb821c88?w=600&auto=format&fit=crop&q=85',
                'banner'      => 'https://images.unsplash.com/photo-1545063914-a1a6eb821c88?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 5,
            ],
            [
                'name'        => 'Hanuman Devotion & Power',
                'slug'        => 'hanuman-bhakti',
                'description' => 'Hanuman Chalisa, Sundarkand, and songs dedicated to Lord Hanuman',
                'thumbnail'   => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=600&auto=format&fit=crop&q=85',
                'banner'      => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 6,
            ],
            [
                'name'        => 'Meditation & Vedic Mantras',
                'slug'        => 'meditation-mantras',
                'description' => 'Gayatri Mantra, Mahamrityunjaya, Om chanting, and ancient Vedic wisdom',
                'thumbnail'   => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=600&auto=format&fit=crop&q=85',
                'banner'      => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=1600&auto=format&fit=crop&q=85',
                'display_order' => 7,
            ],
        ];

        $map = [];
        foreach ($rows as $row) {
            $map[$row['slug']] = Category::firstOrCreate(['slug' => $row['slug']], $row);
        }
        return $map;
    }

    // =========================================================================
    // 4. ARTISTS
    // =========================================================================
    protected function seedArtists(): array
    {
        $rows = [
            [
                'slug'            => 'anup-jalota',
                'name'            => 'Anup Jalota',
                'title'           => 'Emperor of Bhajans — Padma Shri',
                'bio'             => 'Renowned Indian devotional singer known as the Bhajan Samrat. His soulful renditions of Krishna and Ram bhajans have touched millions of hearts worldwide.',
                'avatar'          => 'images/art/artist-male.jpg',
                'cover_image'     => 'images/art/krishna-flute.jpg',
                'primary_deity'   => 'krishna',
                'language'        => 'en',
                'followers_count' => 148500,
                'is_featured'     => true,
                'display_order'   => 1,
            ],
            [
                'slug'            => 'anuradha-paudwal',
                'name'            => 'Anuradha Paudwal',
                'title'           => 'Divine Voice of Devotion',
                'bio'             => 'Legendary playback and devotional singer known for her divine aartis and bhajans. Her voice brings peace and divine grace to millions of devotees.',
                'avatar'          => 'images/art/artist-female.jpg',
                'cover_image'     => 'images/art/aarti-thali.jpg',
                'primary_deity'   => 'mataji',
                'language'        => 'en',
                'followers_count' => 192400,
                'is_featured'     => true,
                'display_order'   => 2,
            ],
            [
                'slug'            => 'hariharan',
                'name'            => 'Hariharan',
                'title'           => 'Classical Bhakti Master',
                'bio'             => 'Acclaimed playback singer celebrated for his powerful Hanuman Chalisa rendition. Blends classical training with deep devotional emotion.',
                'avatar'          => 'images/art/ram-ayodhya.jpg',
                'cover_image'     => 'images/art/ram-ayodhya.jpg',
                'primary_deity'   => 'hanuman',
                'language'        => 'en',
                'followers_count' => 176300,
                'is_featured'     => true,
                'display_order'   => 3,
            ],
            [
                'slug'            => 'lata-mangeshkar',
                'name'            => 'Lata Mangeshkar',
                'title'           => 'Nightingale of India — Bharat Ratna',
                'bio'             => 'The most legendary voice of India. Her devotional songs and Ram bhajans are considered immortal treasures of Indian spiritual music.',
                'avatar'          => 'images/art/artist-female.jpg',
                'cover_image'     => 'images/art/ram-ayodhya.jpg',
                'primary_deity'   => 'ram',
                'language'        => 'en',
                'followers_count' => 245000,
                'is_featured'     => true,
                'display_order'   => 4,
            ],
            [
                'slug'            => 'shankar-mahadevan',
                'name'            => 'Shankar Mahadevan',
                'title'           => 'Shiva Tandava Specialist',
                'bio'             => 'Versatile singer known for his powerful Shiva stotras and Ganesh prayers. His energy infuses divine vibrations into every devotional composition.',
                'avatar'          => 'images/art/shiv-kailash.jpg',
                'cover_image'     => 'images/art/shiv-kailash.jpg',
                'primary_deity'   => 'shiv',
                'language'        => 'en',
                'followers_count' => 164200,
                'is_featured'     => true,
                'display_order'   => 5,
            ],
            [
                'slug'            => 'suresh-wadkar',
                'name'            => 'Suresh Wadkar',
                'title'           => 'Evening Aarti Maestro',
                'bio'             => 'Renowned classical and devotional singer celebrated for serene evening aartis and Vishnu bhajans that bring deep spiritual calm.',
                'avatar'          => 'images/art/aarti-thali.jpg',
                'cover_image'     => 'images/art/aarti-thali.jpg',
                'primary_deity'   => 'vishnu',
                'language'        => 'en',
                'followers_count' => 112800,
                'is_featured'     => false,
                'display_order'   => 6,
            ],
        ];

        $map = [];
        foreach ($rows as $row) {
            $map[$row['slug']] = Artist::updateOrCreate(['slug' => $row['slug']], $row);
        }
        return $map;
    }

    // =========================================================================
    // 5. VIP SUBSCRIPTION PLAN
    // =========================================================================
    protected function seedPlan(array $categories): \App\Models\Plan
    {
        Plan::where('slug', '!=', 'bhakti-vip')->update(['is_active' => false]);

        $plan = Plan::updateOrCreate(
            ['slug' => 'bhakti-vip'],
            [
                'name'                => 'Bhakti Stream VIP Membership',
                'razorpay_plan_id'    => config('services.razorpay.vip_plan_id'),
                'description'         => '1-Day VIP Trial for just ₹5, then ₹599/month. Enjoy unlimited 4K spiritual videos, bhajans, aartis, meditations, and live temple darshan on up to 4 devices.',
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

        // Give the test user an active trial subscription
        $testUser = User::where('phone', '9123456780')->first();
        if ($testUser && !$testUser->subscriptions()->exists()) {
            $testUser->subscriptions()->create([
                'plan_id'       => $plan->id,
                'status'        => 'trial',
                'trial_ends_at' => now()->addDay(),
                'starts_at'     => now(),
                'ends_at'       => now()->addDay(),
                'auto_renew'    => true,
            ]);
        }

        return $plan;
    }

    // =========================================================================
    // 6. VIDEO SERIES & EPISODES
    // =========================================================================
    protected function seedVideoSeries(array $categories, array $artists): void
    {
        $videos = [
            'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
            'https://www.w3schools.com/html/mov_bbb.mp4',
            'https://media.w3.org/2010/05/sintel/trailer.mp4',
        ];

        $seriesList = [
            // ----- SERIES 1: Bhagavad Gita -----
            [
                'meta' => [
                    'slug'               => 'bhagavad-gita-wisdom-series',
                    'title'              => 'Bhagavad Gita — Life\'s Eternal Wisdom',
                    'description'        => 'The sacred dialogue between Lord Krishna and Arjuna on the battlefield of Kurukshetra. Discover timeless wisdom on duty, righteousness, and the path to self-realisation.',
                    'thumbnail'          => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=800&auto=format&fit=crop&q=85',
                    'banner'             => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=1600&auto=format&fit=crop&q=85',
                    'category_slug'      => 'bhagavad-gita',
                    'available_languages'=> ['en', 'hi', 'gu', 'sa'],
                    'artist_narrator'    => 'Swami Chinmayananda',
                    'artist_key'         => null,
                    'deity_slug'         => 'krishna',
                    'sub_type'           => 'discourse',
                    'total_episodes'     => 5,
                    'is_premium'         => false,
                    'is_featured'        => true,
                ],
                'season' => [
                    'number' => 1,
                    'title'  => 'Chapters 1–5: Foundation of Karma Yoga',
                    'desc'   => 'The opening chapters — understanding duty, selfless action, and the immortal soul',
                ],
                'episodes' => [
                    [
                        'num' => 1, 'premium' => false, 'duration' => 1420,
                        'title' => 'Chapter 1: Arjuna\'s Dilemma — Confusion on the Battlefield',
                        'desc'  => 'On the battlefield of Kurukshetra, Arjuna faces moral confusion and seeks divine guidance from Lord Krishna.',
                    ],
                    [
                        'num' => 2, 'premium' => false, 'duration' => 1650,
                        'title' => 'Chapter 2: Sankhya Yoga — The Immortality of the Soul',
                        'desc'  => 'Krishna reveals the eternal nature of the soul (Atman) and the concept of steady wisdom (Sthitaprajna).',
                    ],
                    [
                        'num' => 3, 'premium' => false, 'duration' => 1890,
                        'title' => 'Chapter 3: Karma Yoga — Selfless Action as Worship',
                        'desc'  => 'The profound truth that action without attachment to results is the highest form of divine worship.',
                    ],
                    [
                        'num' => 4, 'premium' => true, 'duration' => 1750,
                        'title' => 'Chapter 4: Jnana Yoga — Mystery of Divine Incarnations',
                        'desc'  => 'Krishna explains the mystery of divine avatars and the importance of wisdom combined with action.',
                    ],
                    [
                        'num' => 5, 'premium' => true, 'duration' => 2100,
                        'title' => 'Chapter 5: Sannyasa Yoga — The Path to Inner Peace',
                        'desc'  => 'Renunciation of ego and attachment leads to lasting inner peace and union with the Supreme.',
                    ],
                ],
            ],

            // ----- SERIES 2: Ramayana -----
            [
                'meta' => [
                    'slug'               => 'ramayana-the-epic-of-rama',
                    'title'              => 'Ramayana — The Epic of Lord Rama',
                    'description'        => 'The timeless story of Lord Rama — embodiment of dharma, righteousness, and devotion. Experience the divine journey from Ayodhya to Lanka.',
                    'thumbnail'          => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=800&auto=format&fit=crop&q=85',
                    'banner'             => 'https://images.unsplash.com/photo-1583089892943-e02e5b017b6a?w=1600&auto=format&fit=crop&q=85',
                    'category_slug'      => 'ram-katha',
                    'available_languages'=> ['en', 'hi', 'gu'],
                    'artist_narrator'    => 'Pujya Prembhushan Ji Maharaj',
                    'artist_key'         => 'lata-mangeshkar',
                    'deity_slug'         => 'ram',
                    'sub_type'           => 'katha',
                    'total_episodes'     => 4,
                    'is_premium'         => true,
                    'is_featured'        => true,
                ],
                'season' => null,
                'episodes' => [
                    [
                        'num' => 1, 'premium' => false, 'duration' => 2450,
                        'title' => 'Bala Kanda — Birth of Lord Rama and Childhood Leelas',
                        'desc'  => 'The divine birth of Lord Rama in Ayodhya and his childhood pastimes that reveal his divine nature.',
                    ],
                    [
                        'num' => 2, 'premium' => true, 'duration' => 2800,
                        'title' => 'Ayodhya Kanda — The Great Sacrifice and Forest Exile',
                        'desc'  => 'Rama accepts 14 years of exile to honour his father\'s vow — the ultimate example of duty and sacrifice.',
                    ],
                    [
                        'num' => 3, 'premium' => true, 'duration' => 2600,
                        'title' => 'Aranya Kanda — Forest Life and the Story of Shabari',
                        'desc'  => 'Life in the forest, the devotion of Shabari, and the abduction of Sita by Ravana.',
                    ],
                    [
                        'num' => 4, 'premium' => true, 'duration' => 3200,
                        'title' => 'Lanka Kanda — Victory of Righteousness Over Evil',
                        'desc'  => 'Construction of the Ram Setu bridge, the epic battle, and the triumphant return to Ayodhya.',
                    ],
                ],
            ],

            // ----- SERIES 3: Shiva Mysteries -----
            [
                'meta' => [
                    'slug'               => 'mysteries-of-lord-shiva',
                    'title'              => 'Mysteries of Lord Shiva — The Divine Transformer',
                    'description'        => 'Explore the profound mysteries of Lord Shiva — destroyer, transformer, and the Supreme consciousness. Journey through sacred Jyotirlingas and powerful Shiva philosophies.',
                    'thumbnail'          => 'https://images.unsplash.com/photo-1545063914-a1a6eb821c88?w=800&auto=format&fit=crop&q=85',
                    'banner'             => 'https://images.unsplash.com/photo-1545063914-a1a6eb821c88?w=1600&auto=format&fit=crop&q=85',
                    'category_slug'      => 'shiv-mahima',
                    'available_languages'=> ['en', 'hi', 'sa'],
                    'artist_narrator'    => 'Shankar Mahadevan',
                    'artist_key'         => 'shankar-mahadevan',
                    'deity_slug'         => 'shiv',
                    'sub_type'           => 'discourse',
                    'total_episodes'     => 3,
                    'is_premium'         => false,
                    'is_featured'        => true,
                ],
                'season' => null,
                'episodes' => [
                    [
                        'num' => 1, 'premium' => false, 'duration' => 1850,
                        'title' => 'The Twelve Sacred Jyotirlingas — Pillars of Divine Light',
                        'desc'  => 'Visit the 12 most sacred Shiva temples across India, from Somnath in Gujarat to Kashi Vishwanath in Varanasi.',
                    ],
                    [
                        'num' => 2, 'premium' => false, 'duration' => 1650,
                        'title' => 'Shiva Tandava — The Cosmic Dance of Creation and Dissolution',
                        'desc'  => 'Understanding the profound symbolism of Shiva\'s cosmic dance representing the cycle of creation, preservation, and destruction.',
                    ],
                    [
                        'num' => 3, 'premium' => true, 'duration' => 1920,
                        'title' => 'Om Namah Shivaya — The Five-Syllable Gateway to Liberation',
                        'desc'  => 'The power, meaning, and practice of the sacred Panchakshari mantra — the fastest path to Shiva consciousness.',
                    ],
                ],
            ],

            // ----- SERIES 4: Hanuman Power -----
            [
                'meta' => [
                    'slug'               => 'hanuman-the-devoted-warrior',
                    'title'              => 'Hanuman — The Devoted Warrior of Lord Rama',
                    'description'        => 'The incredible story of Lord Hanuman — the perfect blend of strength, devotion, and selfless service. Includes Hanuman Chalisa, Sundarkand, and divine leelas.',
                    'thumbnail'          => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=800&auto=format&fit=crop&q=85',
                    'banner'             => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=1600&auto=format&fit=crop&q=85',
                    'category_slug'      => 'hanuman-bhakti',
                    'available_languages'=> ['en', 'hi'],
                    'artist_narrator'    => 'Hariharan',
                    'artist_key'         => 'hariharan',
                    'deity_slug'         => 'hanuman',
                    'sub_type'           => 'katha',
                    'total_episodes'     => 3,
                    'is_premium'         => false,
                    'is_featured'        => true,
                ],
                'season' => null,
                'episodes' => [
                    [
                        'num' => 1, 'premium' => false, 'duration' => 1540,
                        'title' => 'Birth of Hanuman — Divine Child of Wind God',
                        'desc'  => 'The miraculous birth of Hanuman, his childhood adventures, and how he received blessings from all the gods.',
                    ],
                    [
                        'num' => 2, 'premium' => false, 'duration' => 2200,
                        'title' => 'Sundarkand — Hanuman\'s Leap to Lanka',
                        'desc'  => 'The heroic leap across the ocean to Lanka, meeting Mother Sita, and setting Lanka ablaze — Hanuman\'s greatest adventure.',
                    ],
                    [
                        'num' => 3, 'premium' => true, 'duration' => 1760,
                        'title' => 'Hanuman Chalisa — 40 Verses of Divine Power',
                        'desc'  => 'A deep explanation of each verse of the Hanuman Chalisa and the miraculous power it carries for devotees.',
                    ],
                ],
            ],
        ];

        foreach ($seriesList as $sd) {
            $m = $sd['meta'];
            $series = Series::firstOrCreate(
                ['slug' => $m['slug']],
                [
                    'title'               => $m['title'],
                    'description'         => $m['description'],
                    'thumbnail'           => $m['thumbnail'],
                    'banner'              => $m['banner'],
                    'category_id'         => $categories[$m['category_slug']]->id ?? null,
                    'available_languages' => $m['available_languages'],
                    'artist_narrator'     => $m['artist_narrator'],
                    'artist_id'           => $m['artist_key'] ? ($artists[$m['artist_key']]->id ?? null) : null,
                    'deity_slug'          => $m['deity_slug'],
                    'sub_type'            => $m['sub_type'],
                    'total_episodes'      => $m['total_episodes'],
                    'content_type'        => 'video',
                    'is_premium'          => $m['is_premium'],
                    'status'              => 'published',
                    'is_featured'         => $m['is_featured'],
                    'published_at'        => now(),
                ]
            );

            $seasonId = null;
            if ($sd['season']) {
                $season = Season::firstOrCreate(
                    ['series_id' => $series->id, 'season_number' => $sd['season']['number']],
                    ['title' => $sd['season']['title'], 'description' => $sd['season']['desc']]
                );
                $seasonId = $season->id;
            }

            foreach ($sd['episodes'] as $idx => $ep) {
                Episode::firstOrCreate(
                    ['series_id' => $series->id, 'episode_number' => $ep['num']],
                    [
                        'season_id'          => $seasonId,
                        'title'              => $ep['title'],
                        'slug'               => Str::slug($ep['title']),
                        'description'        => $ep['desc'],
                        'thumbnail'          => $m['thumbnail'],
                        'video_url'          => $videos[$idx % count($videos)],
                        'video_source_type'  => 'external',
                        'duration_seconds'   => $ep['duration'],
                        'language'           => 'en',
                        'deity_slug'         => $m['deity_slug'],
                        'sub_type'           => $m['sub_type'],
                        'is_premium'         => $ep['premium'],
                        'status'             => 'published',
                        'display_order'      => $ep['num'],
                        'views_count'        => rand(2500, 14000),
                    ]
                );
            }
        }
    }

    // =========================================================================
    // 7. AUDIO ALBUMS
    // =========================================================================
    protected function seedAudioAlbums(array $categories, array $artists): array
    {
        $rows = [
            [
                'slug'            => 'morning-sacred-prayers',
                'title'           => 'Morning Sacred Prayers & Aartis',
                'description'     => 'Start your day with divine blessings. Powerful morning prayers, aartis, and devotional hymns to bring peace and positivity.',
                'thumbnail'       => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=800&auto=format&fit=crop&q=85',
                'banner'          => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=1600&auto=format&fit=crop&q=85',
                'artist_key'      => 'anuradha-paudwal',
                'narrator_name'   => 'Anuradha Paudwal & Pt. Jasraj',
                'category_slug'   => 'aarti-stotram',
                'deity_slug'      => 'ganesh',
                'language'        => 'en',
                'release_year'    => 2025,
                'is_premium'      => false,
                'is_featured'     => true,
            ],
            [
                'slug'            => 'vedic-meditation-mantras',
                'title'           => 'Vedic Meditation & Sacred Mantras',
                'description'     => '108 repetitions of powerful Vedic mantras for peace, healing, and spiritual awakening. Perfect for meditation and yoga.',
                'thumbnail'       => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800&auto=format&fit=crop&q=85',
                'banner'          => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=1600&auto=format&fit=crop&q=85',
                'artist_key'      => null,
                'narrator_name'   => 'Vedic Scholars & Pandits',
                'category_slug'   => 'meditation-mantras',
                'deity_slug'      => 'meditation',
                'language'        => 'sa',
                'release_year'    => 2025,
                'is_premium'      => true,
                'is_featured'     => true,
            ],
            [
                'slug'            => 'krishna-divine-melodies',
                'title'           => 'Krishna — Divine Melodies of Love',
                'description'     => 'Enchanting devotional songs dedicated to Lord Krishna. Experience the divine love of Vrindavan through timeless bhajans and kirtans.',
                'thumbnail'       => 'images/art/krishna-flute.jpg',
                'banner'          => 'images/art/krishna-flute.jpg',
                'artist_key'      => 'anup-jalota',
                'narrator_name'   => 'Anup Jalota',
                'category_slug'   => 'bhajan-kirtan',
                'deity_slug'      => 'krishna',
                'language'        => 'en',
                'release_year'    => 2025,
                'is_premium'      => false,
                'is_featured'     => true,
            ],
            [
                'slug'            => 'shiva-stotras-and-hymns',
                'title'           => 'Shiva — Stotras, Tandava & Sacred Hymns',
                'description'     => 'Powerful Shiva stotras, the Shiva Tandava Stotram, and devotional hymns for Lord Mahadev. Invoking the divine grace of the Lord of Kailash.',
                'thumbnail'       => 'images/art/shiv-kailash.jpg',
                'banner'          => 'images/art/shiv-kailash.jpg',
                'artist_key'      => 'shankar-mahadevan',
                'narrator_name'   => 'Shankar Mahadevan',
                'category_slug'   => 'shiv-mahima',
                'deity_slug'      => 'shiv',
                'language'        => 'en',
                'release_year'    => 2025,
                'is_premium'      => false,
                'is_featured'     => true,
            ],
            [
                'slug'            => 'hanuman-chalisa-and-devotion',
                'title'           => 'Hanuman Chalisa & Devotional Hymns',
                'description'     => 'Complete Hanuman Chalisa, Sankat Mochan hymns, and devotional songs for the mighty warrior devotee of Lord Rama.',
                'thumbnail'       => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=800&auto=format&fit=crop&q=85',
                'banner'          => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=1600&auto=format&fit=crop&q=85',
                'artist_key'      => 'hariharan',
                'narrator_name'   => 'Hariharan',
                'category_slug'   => 'hanuman-bhakti',
                'deity_slug'      => 'hanuman',
                'language'        => 'en',
                'release_year'    => 2024,
                'is_premium'      => false,
                'is_featured'     => true,
            ],
        ];

        $map = [];
        foreach ($rows as $row) {
            $map[$row['slug']] = AudioAlbum::firstOrCreate(
                ['slug' => $row['slug']],
                [
                    'title'           => $row['title'],
                    'description'     => $row['description'],
                    'thumbnail'       => $row['thumbnail'],
                    'banner'          => $row['banner'],
                    'artist_narrator' => $row['narrator_name'],
                    'artist_id'       => $row['artist_key'] ? ($artists[$row['artist_key']]->id ?? null) : null,
                    'category_id'     => $categories[$row['category_slug']]->id ?? null,
                    'deity_slug'      => $row['deity_slug'],
                    'language'        => $row['language'],
                    'release_year'    => $row['release_year'],
                    'is_premium'      => $row['is_premium'],
                    'is_featured'     => $row['is_featured'],
                    'status'          => 'published',
                ]
            );
        }
        return $map;
    }

    // =========================================================================
    // 8. AUDIO TRACKS
    // =========================================================================
    protected function seedAudioTracks(array $categories, array $artists, array $albums): void
    {
        $audio = [
            'om'      => 'audio/om-meditation.wav',
            'gayatri' => 'audio/gayatri-tanpura.wav',
            'maha'    => 'audio/morning-aarti-bells.wav',
            'hanuman' => 'audio/hanuman-chalisa-chime.wav',
        ];

        $rows = [
            // ----- Morning Sacred Prayers -----
            [
                'slug'    => 'jai-ganesh-deva-aarti',
                'title'   => 'Jai Ganesh Deva — Remover of All Obstacles',
                'album'   => 'morning-sacred-prayers',
                'cat'     => 'aarti-stotram',
                'artist'  => 'anuradha-paudwal',
                'deity'   => 'ganesh',
                'sub'     => 'aarti',
                'lang'    => 'en',
                'dur'     => 380,
                'plays'   => 48200,
                'premium' => false,
                'url'     => $audio['gayatri'],
                'thumb'   => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=800&auto=format&fit=crop&q=85',
                'lyrics'  => "Jai Ganesh, Jai Ganesh, Jai Ganesh Deva\nMata Jaki Parvati, Pita Mahadeva\n\nSukhkarta Dukhaharta, Varta Vighnachi\nNurvi Purvari Prem Krupa Jayachi\n\nO Lord Ganesha, remover of all obstacles,\nSon of Parvati and Lord Shiva — dispeller of sorrow.",
            ],
            [
                'slug'    => 'hanuman-chalisa-destroyer-of-sorrows',
                'title'   => 'Hanuman Chalisa — Destroyer of All Sorrows',
                'album'   => 'morning-sacred-prayers',
                'cat'     => 'hanuman-bhakti',
                'artist'  => 'hariharan',
                'deity'   => 'hanuman',
                'sub'     => 'chalisa',
                'lang'    => 'en',
                'dur'     => 590,
                'plays'   => 76400,
                'premium' => false,
                'url'     => $audio['hanuman'],
                'thumb'   => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=800&auto=format&fit=crop&q=85',
                'lyrics'  => "Shri Guru Charan Saroj Raj, Nij Man Mukur Sudhaari\nBarnau Raghubar Bimal Jasu, Jo Dayak Phal Chari\n\nI clean the mirror of my mind with the dust of my Guru's lotus feet,\nand sing the pure glory of Raghuvar who grants the four fruits of life.",
            ],
            [
                'slug'    => 'om-jai-jagdish-hare-universal-prayer',
                'title'   => 'Om Jai Jagdish Hare — Universal Evening Prayer',
                'album'   => 'morning-sacred-prayers',
                'cat'     => 'aarti-stotram',
                'artist'  => 'suresh-wadkar',
                'deity'   => 'vishnu',
                'sub'     => 'aarti',
                'lang'    => 'en',
                'dur'     => 450,
                'plays'   => 54300,
                'premium' => false,
                'url'     => $audio['om'],
                'thumb'   => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=800&auto=format&fit=crop&q=85',
                'lyrics'  => "Om Jai Jagdish Hare, Swami Jai Jagdish Hare\nBhakt Jano Ke Sankat, Das Jano Ke Sankat, Kshan Mein Dur Kare\n\nGlory to the Lord of the Universe,\nwho removes all sorrows of devotees in an instant.",
            ],
            [
                'slug'    => 'karpur-gauram-shiva-stotra',
                'title'   => 'Karpur Gauram — Sacred Hymn to Lord Shiva',
                'album'   => 'morning-sacred-prayers',
                'cat'     => 'shiv-mahima',
                'artist'  => 'shankar-mahadevan',
                'deity'   => 'shiv',
                'sub'     => 'stotra',
                'lang'    => 'sa',
                'dur'     => 320,
                'plays'   => 38100,
                'premium' => true,
                'url'     => $audio['maha'],
                'thumb'   => 'images/art/shiv-kailash.jpg',
                'lyrics'  => "Karpur Gauram Karunavataram\nSansarsaram Bhujagendra Haram\nSada Vasantam Hridayaravinde\nBhavam Bhavani Sahitam Namami\n\nI bow to Lord Shiva — white as camphor, the ocean of compassion,\nthe essence of this world, wearing the serpent king as a garland.",
            ],

            // ----- Vedic Meditation Mantras -----
            [
                'slug'    => 'gayatri-mantra-108-chants',
                'title'   => 'Gayatri Mantra — 108 Sacred Chants for Enlightenment',
                'album'   => 'vedic-meditation-mantras',
                'cat'     => 'meditation-mantras',
                'artist'  => null,
                'deity'   => 'meditation',
                'sub'     => 'mantra',
                'lang'    => 'sa',
                'dur'     => 1240,
                'plays'   => 65200,
                'premium' => false,
                'url'     => $audio['gayatri'],
                'thumb'   => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800&auto=format&fit=crop&q=85',
                'lyrics'  => "Om Bhur Bhuvaḥ Swaḥ\nTat Savitur Vareṇyaṃ\nBhargo Devasya Dhīmahi\nDhiyo Yo Naḥ Prachodayāt\n\nWe meditate on the glory of the Creator who has created the Universe;\nwho is worthy of worship; who is the embodiment of knowledge; who is the remover of all sins and ignorance.\nMay He enlighten our intellect.",
            ],
            [
                'slug'    => 'mahamrityunjaya-mantra-victory-over-death',
                'title'   => 'Mahamrityunjaya Mantra — Victory Over Death',
                'album'   => 'vedic-meditation-mantras',
                'cat'     => 'meditation-mantras',
                'artist'  => null,
                'deity'   => 'shiv',
                'sub'     => 'mantra',
                'lang'    => 'sa',
                'dur'     => 1450,
                'plays'   => 48700,
                'premium' => true,
                'url'     => $audio['maha'],
                'thumb'   => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800&auto=format&fit=crop&q=85',
                'lyrics'  => "Om Tryambakam Yajamahe\nSugandhim Pushtivardhanam\nUrvarukamiva Bandhanan\nMrityor Mukshiya Maamritat\n\nWe worship the three-eyed Lord Shiva who nourishes all beings.\nMay He liberate us from the bondage of death and grant us immortality.",
            ],
            [
                'slug'    => 'om-namah-shivaya-peace-meditation',
                'title'   => 'Om Namah Shivaya — Infinite Peace Meditation',
                'album'   => 'vedic-meditation-mantras',
                'cat'     => 'meditation-mantras',
                'artist'  => null,
                'deity'   => 'shiv',
                'sub'     => 'meditation',
                'lang'    => 'sa',
                'dur'     => 1800,
                'plays'   => 71500,
                'premium' => true,
                'url'     => $audio['om'],
                'thumb'   => 'images/art/shiv-kailash.jpg',
                'lyrics'  => "Om Namah Shivaya\n\nI bow to Lord Shiva — the auspicious one, the transformer, the ultimate reality.\nNa (Earth) • Ma (Water) • Shi (Fire) • Va (Air) • Ya (Space).\nAll five elements surrender at the feet of Shiva.",
            ],
            [
                'slug'    => 'om-chanting-universal-sound',
                'title'   => 'Om Chanting — The Universal Sound of Creation',
                'album'   => 'vedic-meditation-mantras',
                'cat'     => 'meditation-mantras',
                'artist'  => null,
                'deity'   => 'meditation',
                'sub'     => 'meditation',
                'lang'    => 'sa',
                'dur'     => 720,
                'plays'   => 89300,
                'premium' => false,
                'url'     => $audio['om'],
                'thumb'   => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800&auto=format&fit=crop&q=85',
                'lyrics'  => "Om (ॐ)\n\nThe primordial sound — the vibration of the universe.\nBefore creation, there was only Om. All mantras begin and end with Om.\nChanting Om for 10 minutes reduces stress and brings mental clarity.",
            ],

            // ----- Krishna Divine Melodies -----
            [
                'slug'    => 'achyutam-keshavam-krishna-names',
                'title'   => 'Achyutam Keshavam — 108 Names of Lord Krishna',
                'album'   => 'krishna-divine-melodies',
                'cat'     => 'bhajan-kirtan',
                'artist'  => 'anup-jalota',
                'deity'   => 'krishna',
                'sub'     => 'bhajan',
                'lang'    => 'en',
                'dur'     => 342,
                'plays'   => 48200,
                'premium' => false,
                'url'     => $audio['om'],
                'thumb'   => 'images/art/krishna-flute.jpg',
                'lyrics'  => "Achyutam Keshavam Krishna Damodaram\nRama Narayanam Janaki Vallabham\n\nO Infallible One (Achyuta), O One with beautiful hair (Keshava),\nO Krishna, the one bound by Yashoda's love (Damodara),\nO Rama — beloved of Janaki (Sita).",
            ],
            [
                'slug'    => 'hare-krishna-mahamantra-divine-chant',
                'title'   => 'Hare Krishna Mahamantra — The Great Chant for Liberation',
                'album'   => 'krishna-divine-melodies',
                'cat'     => 'bhajan-kirtan',
                'artist'  => 'anup-jalota',
                'deity'   => 'krishna',
                'sub'     => 'kirtan',
                'lang'    => 'en',
                'dur'     => 480,
                'plays'   => 93100,
                'premium' => false,
                'url'     => $audio['gayatri'],
                'thumb'   => 'images/art/krishna-flute.jpg',
                'lyrics'  => "Hare Krishna Hare Krishna, Krishna Krishna Hare Hare\nHare Rama Hare Rama, Rama Rama Hare Hare\n\nThe Mahamantra — the great chant for the deliverance of all living entities.\nChanting these 16 words purifies the mind and brings the soul closer to the divine.",
            ],
            [
                'slug'    => 'shri-ramchandra-kripalu-bhajan',
                'title'   => 'Shri Ramachandra Kripalu — Devotional Hymn to Lord Rama',
                'album'   => 'krishna-divine-melodies',
                'cat'     => 'ram-katha',
                'artist'  => 'lata-mangeshkar',
                'deity'   => 'ram',
                'sub'     => 'bhajan',
                'lang'    => 'en',
                'dur'     => 365,
                'plays'   => 39400,
                'premium' => false,
                'url'     => $audio['gayatri'],
                'thumb'   => 'images/art/ram-ayodhya.jpg',
                'lyrics'  => "Shri Ramachandra Kripalu Bhajuman Haran Bhavbhay Darunam\nNav Kanj Lochan Kanj Mukh Kar Kanj Pad Kanjaarunam\n\nI worship merciful Lord Rama who removes the terrible fear of this world.\nHis eyes, face, hands, and feet are all beautiful like lotus flowers.",
            ],

            // ----- Shiva Stotras & Hymns -----
            [
                'slug'    => 'shiva-tandava-stotram-jatavi',
                'title'   => 'Shiva Tandava Stotram — The Cosmic Dance Hymn',
                'album'   => 'shiva-stotras-and-hymns',
                'cat'     => 'shiv-mahima',
                'artist'  => 'shankar-mahadevan',
                'deity'   => 'shiv',
                'sub'     => 'stotra',
                'lang'    => 'sa',
                'dur'     => 495,
                'plays'   => 56100,
                'premium' => false,
                'url'     => $audio['maha'],
                'thumb'   => 'images/art/shiv-kailash.jpg',
                'lyrics'  => "Jatatavigalajjala Pravahapavitasthale\nGalevalambya Lambitam Bhujangatungamalikam\nDamadd Damadd Damaddamanninadavaddamarvayam\nChakara Chandatandavam Tanotu Nah Shivah Shivam\n\nFrom the forest of matted hair flows the holy Ganges, purifying Shiva's throat,\naround which hangs a long garland of serpents — Shiva dances the cosmic Tandava.",
            ],
            [
                'slug'    => 'shiv-chalisa-forty-praises',
                'title'   => 'Shiv Chalisa — Forty Praises of Lord Shiva',
                'album'   => 'shiva-stotras-and-hymns',
                'cat'     => 'shiv-mahima',
                'artist'  => 'shankar-mahadevan',
                'deity'   => 'shiv',
                'sub'     => 'chalisa',
                'lang'    => 'en',
                'dur'     => 540,
                'plays'   => 44300,
                'premium' => false,
                'url'     => $audio['om'],
                'thumb'   => 'images/art/shiv-kailash.jpg',
                'lyrics'  => "Jai Ganesh Girija Suvan, Mangal Mul Sujan\nKahata Ayodhya Das, Tum Rakhahu Jan Ki Laj\n\nDoha: Jay Shiv Onkara Swami Jay Shiv Onkara\nBrahma Vishnu Sadashiv Ardhangi Dhara\n\nGlory to Lord Shiva — the eternal Om, worshipped by Brahma, Vishnu, and all creation.",
            ],

            // ----- Hanuman Chalisa & Devotion -----
            [
                'slug'    => 'sankat-mochan-hanuman-ashtaka',
                'title'   => 'Sankat Mochan Hanuman Ashtaka — 8 Verses of Liberation',
                'album'   => 'hanuman-chalisa-and-devotion',
                'cat'     => 'hanuman-bhakti',
                'artist'  => 'hariharan',
                'deity'   => 'hanuman',
                'sub'     => 'stotra',
                'lang'    => 'en',
                'dur'     => 388,
                'plays'   => 44200,
                'premium' => false,
                'url'     => $audio['hanuman'],
                'thumb'   => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=800&auto=format&fit=crop&q=85',
                'lyrics'  => "Bal Samay Ravi Bhakshi Liyo Tab, Teenhun Lok Bhayo Andhiyaro\nKo Nahin Jaanat Hai Jag Mein Kapi, Sankatmochan Naam Tiharo\n\nAs a child you swallowed the sun, casting darkness across all three worlds.\nWho in this world does not know you, O Monkey God, whose name means Remover of Sorrows?",
            ],
            [
                'slug'    => 'bajrang-baan-powerful-hymn',
                'title'   => 'Bajrang Baan — The Powerful Arrow of Hanuman',
                'album'   => 'hanuman-chalisa-and-devotion',
                'cat'     => 'hanuman-bhakti',
                'artist'  => 'hariharan',
                'deity'   => 'hanuman',
                'sub'     => 'stotra',
                'lang'    => 'en',
                'dur'     => 420,
                'plays'   => 38800,
                'premium' => false,
                'url'     => $audio['hanuman'],
                'thumb'   => 'https://images.unsplash.com/photo-1599839575945-a9e5af0c3fa5?w=800&auto=format&fit=crop&q=85',
                'lyrics'  => "Nishchay Prem Pratit Te, Vinay Karai Sanman\nTehi Ke Karaj Sakala Shubha, Siddha Kare Hanuman\n\nWith full faith and heartfelt devotion, Lord Hanuman accomplishes all auspicious tasks of the devotee.",
            ],
        ];

        foreach ($rows as $idx => $t) {
            $artist = $t['artist'] ? ($artists[$t['artist']] ?? null) : null;
            $album  = $albums[$t['album']] ?? null;

            AudioTrack::firstOrCreate(
                ['slug' => $t['slug']],
                [
                    'album_id'        => $album?->id,
                    'category_id'     => $categories[$t['cat']]->id ?? null,
                    'deity_slug'      => $t['deity'],
                    'sub_type'        => $t['sub'],
                    'title'           => $t['title'],
                    'description'     => 'Sacred devotional composition that fills the heart with divine peace, strength, and spiritual grace.',
                    'audio_url'       => $t['url'],
                    'thumbnail'       => $t['thumb'],
                    'duration_seconds'=> $t['dur'],
                    'artist_narrator' => $artist?->name ?? 'Vedic Scholars',
                    'artist_id'       => $artist?->id,
                    'lyrics'          => $t['lyrics'],
                    'language'        => $t['lang'],
                    'is_premium'      => $t['premium'],
                    'display_order'   => $idx + 1,
                    'plays_count'     => $t['plays'],
                    'status'          => 'published',
                ]
            );
        }
    }

    // =========================================================================
    // 9. EDITORIAL PLAYLISTS
    // =========================================================================
    protected function seedPlaylists(): void
    {
        $rows = [
            [
                'slug'        => 'morning-rise-with-god',
                'title'       => 'Morning Rise With God',
                'description' => 'Start every day with divine grace. A curated collection of uplifting morning prayers, aartis, and devotional hymns.',
                'cover'       => 'https://images.unsplash.com/photo-1600100397608-f010f4439c36?w=800&auto=format&fit=crop&q=85',
                'deity'       => 'ganesh',
                'mood'        => 'morning',
                'sub_types'   => ['aarti', 'morning'],
                'order'       => 1,
            ],
            [
                'slug'        => 'evening-peace-and-reflection',
                'title'       => 'Evening Peace & Reflection',
                'description' => 'Wind down your evening with soothing prayers, hymns, and devotional melodies that bring calm and clarity.',
                'cover'       => 'images/art/aarti-thali.jpg',
                'deity'       => 'vishnu',
                'mood'        => 'evening',
                'sub_types'   => ['aarti', 'evening', 'stotra'],
                'order'       => 2,
            ],
            [
                'slug'        => 'deep-meditation-sounds',
                'title'       => 'Deep Meditation & Mantra Healing',
                'description' => 'Ancient Vedic mantras and meditation sounds for deep relaxation, healing, and spiritual awakening.',
                'cover'       => 'https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=800&auto=format&fit=crop&q=85',
                'deity'       => 'meditation',
                'mood'        => 'meditation',
                'sub_types'   => ['mantra', 'meditation'],
                'order'       => 3,
            ],
            [
                'slug'        => 'krishna-love-and-devotion',
                'title'       => 'Krishna — Love & Eternal Devotion',
                'description' => 'Dive into the divine love of Krishna. Bhajans, kirtans, and timeless songs from Vrindavan.',
                'cover'       => 'images/art/krishna-flute.jpg',
                'deity'       => 'krishna',
                'mood'        => 'devotion',
                'sub_types'   => ['bhajan', 'kirtan'],
                'order'       => 4,
            ],
            [
                'slug'        => 'power-of-lord-shiva',
                'title'       => 'Power of Lord Shiva',
                'description' => 'Invoke the mighty grace of Lord Shiva with these powerful stotras, chalisa, and Tandava compositions.',
                'cover'       => 'images/art/shiv-kailash.jpg',
                'deity'       => 'shiv',
                'mood'        => 'power',
                'sub_types'   => ['stotra', 'chalisa'],
                'order'       => 5,
            ],
        ];

        $allTracks = AudioTrack::where('status', 'published')->get();

        foreach ($rows as $plData) {
            $playlist = Playlist::updateOrCreate(
                ['slug' => $plData['slug']],
                [
                    'user_id'       => null,
                    'title'         => $plData['title'],
                    'description'   => $plData['description'],
                    'cover_image'   => $plData['cover'],
                    'deity_slug'    => $plData['deity'],
                    'mood_tag'      => $plData['mood'],
                    'is_public'     => true,
                    'is_editorial'  => true,
                    'is_featured'   => true,
                    'display_order' => $plData['order'],
                ]
            );

            if ($playlist->tracks()->count() === 0) {
                $subTypes = $plData['sub_types'];
                $matched = $allTracks
                    ->filter(fn ($t) => in_array($t->sub_type, $subTypes, true))
                    ->take(6)
                    ->values();

                if ($matched->isEmpty()) {
                    $matched = $allTracks->take(4)->values();
                }

                foreach ($matched as $pos => $track) {
                    $playlist->tracks()->syncWithoutDetaching([
                        $track->id => ['position' => $pos + 1],
                    ]);
                }
            }
        }
    }

    // =========================================================================
    // 10. LIVE STREAMS (TEMPLE SCHEDULES)
    // =========================================================================
    protected function seedLiveStreams(): void
    {
        $temples = [
            [
                'slug'           => 'somnath-jyotirlinga',
                'temple_name'    => 'Shri Somnath Jyotirlinga Temple',
                'title'          => 'Morning Mahapuja & Evening Shringar Aarti',
                'location'       => 'Prabhas Patan, Saurashtra, Gujarat',
                'deity_slug'     => 'shiv',
                'description'    => 'The first and most sacred of the 12 Jyotirlingas — daily Trikalin aarti schedule from Somnath temple.',
                'thumbnail'      => 'images/art/shiv-kailash.jpg',
                'aarti_time'     => '7:00 AM • 12:00 PM • 7:00 PM',
                'schedule_label' => 'Daily Trikalin Aarti',
                'next_aarti_at'  => now()->setTime(19, 0)->isPast() ? now()->addDay()->setTime(7, 0) : now()->setTime(19, 0),
                'display_order'  => 1,
            ],
            [
                'slug'           => 'ayodhya-ram-mandir',
                'temple_name'    => 'Shri Ram Janmabhoomi Mandir',
                'title'          => 'Mangala Aarti & Evening Bhog Darshan',
                'location'       => 'Ayodhya Dham, Uttar Pradesh',
                'deity_slug'     => 'ram',
                'description'    => 'Daily aarti schedule from the sacred Ram Janmabhoomi — birthplace of Lord Rama in Ayodhya.',
                'thumbnail'      => 'images/art/ram-ayodhya.jpg',
                'aarti_time'     => '6:30 AM • 12:00 PM • 7:30 PM',
                'schedule_label' => 'Morning & Evening Aarti',
                'next_aarti_at'  => now()->setTime(19, 30)->isPast() ? now()->addDay()->setTime(6, 30) : now()->setTime(19, 30),
                'display_order'  => 2,
            ],
            [
                'slug'           => 'dwarkadhish-jagat-mandir',
                'temple_name'    => 'Dwarkadhish Jagat Mandir',
                'title'          => 'Golden Shringar & Bhog Aarti of Dwarkadhish',
                'location'       => 'Dwarka, Gujarat',
                'deity_slug'     => 'krishna',
                'description'    => 'Daily darshan and aarti schedule from the ancient Jagat Mandir in Dwarka — the city of Lord Krishna.',
                'thumbnail'      => 'images/art/krishna-flute.jpg',
                'aarti_time'     => '6:30 AM • 10:30 AM • 7:30 PM',
                'schedule_label' => 'Morning & Sandhya Aarti',
                'next_aarti_at'  => now()->setTime(19, 30)->isPast() ? now()->addDay()->setTime(6, 30) : now()->setTime(19, 30),
                'display_order'  => 3,
            ],
            [
                'slug'           => 'salangpur-hanumanji',
                'temple_name'    => 'Salangpur Kashtabhanjan Hanumanji',
                'title'          => 'Divine Jewelled Shringar & Morning Aarti',
                'location'       => 'Salangpur, Botad District, Gujarat',
                'deity_slug'     => 'hanuman',
                'description'    => 'Morning shringar darshan and evening aarti schedule from the miraculous Kashtabhanjan Hanuman temple.',
                'thumbnail'      => 'images/art/ram-ayodhya.jpg',
                'aarti_time'     => '5:30 AM • 11:15 AM • 7:00 PM',
                'schedule_label' => 'Mangala & Shayana Aarti',
                'next_aarti_at'  => now()->setTime(19, 0)->isPast() ? now()->addDay()->setTime(5, 30) : now()->setTime(19, 0),
                'display_order'  => 4,
            ],
            [
                'slug'           => 'kashi-vishwanath-dham',
                'temple_name'    => 'Shri Kashi Vishwanath Temple',
                'title'          => 'Ganga Aarti & Saptarishi Aarti — Varanasi',
                'location'       => 'Varanasi, Uttar Pradesh',
                'deity_slug'     => 'shiv',
                'description'    => 'The grand Ganga Aarti on the Dashashwamedh Ghat and the sacred Kashi Vishwanath aarti — most divine event in India.',
                'thumbnail'      => 'images/art/aarti-thali.jpg',
                'aarti_time'     => '3:00 AM • 7:00 PM • 10:30 PM',
                'schedule_label' => 'Saptarishi & Shayana Aarti',
                'next_aarti_at'  => now()->setTime(19, 0)->isPast() ? now()->addDay()->setTime(3, 0) : now()->setTime(19, 0),
                'display_order'  => 5,
            ],
            [
                'slug'           => 'mahakaleshwar-ujjain',
                'temple_name'    => 'Mahakaleshwar Jyotirlinga — Ujjain',
                'title'          => 'Bhasma Aarti — The Sacred Ash Ceremony',
                'location'       => 'Ujjain, Madhya Pradesh',
                'deity_slug'     => 'shiv',
                'description'    => 'The world-famous Bhasma Aarti at Mahakaleshwar — the only Jyotirlinga that is south-facing (Dakshinamukhi).',
                'thumbnail'      => 'images/art/shiv-kailash.jpg',
                'aarti_time'     => '4:00 AM • 7:00 PM',
                'schedule_label' => 'Bhasma Aarti & Evening Aarti',
                'next_aarti_at'  => now()->setTime(19, 0)->isPast() ? now()->addDay()->setTime(4, 0) : now()->setTime(19, 0),
                'display_order'  => 6,
            ],
        ];

        foreach ($temples as $t) {
            LiveStream::updateOrCreate(
                ['slug' => $t['slug']],
                array_merge($t, [
                    'stream_url'     => null,
                    'stream_type'    => 'scheduled',
                    'is_live'        => false,
                    'viewers_count'  => 0,
                    'is_active'      => true,
                ])
            );
        }
    }

    // =========================================================================
    // 11. HOME SECTIONS
    // =========================================================================
    protected function seedHomeSections(): void
    {
        $rows = [
            ['key' => 'hero_banners',      'title' => 'Featured Darshan & Spiritual Series', 'type' => 'banner_carousel',  'order' => 1],
            ['key' => 'trending_kathas',   'title' => 'Trending Spiritual Videos',            'type' => 'trending_videos',  'order' => 2],
            ['key' => 'divine_audio',      'title' => 'Popular Bhajans & Morning Prayers',    'type' => 'popular_bhajans',  'order' => 3],
            ['key' => 'sacred_categories', 'title' => 'Explore by Spiritual Category',         'type' => 'category_grid',    'order' => 4],
            ['key' => 'live_darshan',      'title' => 'Live Temple Darshan Schedule',          'type' => 'live_streams',     'order' => 5],
            ['key' => 'top_artists',       'title' => 'Featured Devotional Artists',           'type' => 'artist_grid',      'order' => 6],
        ];

        foreach ($rows as $s) {
            HomeSection::firstOrCreate(
                ['section_key' => $s['key']],
                [
                    'title'          => $s['title'],
                    'section_type'   => $s['type'],
                    'display_order'  => $s['order'],
                    'is_active'      => true,
                ]
            );
        }
    }

    // =========================================================================
    // 12. CMS PAGES (LEGAL / POLICY)
    // =========================================================================
    protected function seedCmsPages(): void
    {
        $legalCtrl = app(\App\Http\Controllers\Client\LegalController::class);

        $pages = [
            [
                'slug'         => 'about-us',
                'title'        => 'About Bhakti Stream (PARTH INFOTECH)',
                'content'      => method_exists($legalCtrl, 'defaultAboutUs') ? $legalCtrl->defaultAboutUs() : '<p>Bhakti Stream is a devotional streaming platform operated by PARTH INFOTECH (GSTIN: 24CTYPJ4058C1ZH), dedicated to spreading spiritual content to devotees worldwide.</p>',
                'is_published' => true,
            ],
            [
                'slug'         => 'privacy-policy',
                'title'        => 'Privacy Policy',
                'content'      => method_exists($legalCtrl, 'defaultPrivacyPolicy') ? $legalCtrl->defaultPrivacyPolicy() : '<p>We collect and process your personal data to provide our subscription streaming service. Your data is never sold to third parties.</p>',
                'is_published' => true,
            ],
            [
                'slug'         => 'terms-conditions',
                'title'        => 'Terms & Conditions',
                'content'      => method_exists($legalCtrl, 'defaultUserAgreement') ? $legalCtrl->defaultUserAgreement() : '<p>By using Bhakti Stream, you agree to our terms of service. The platform provides personal, non-commercial access to devotional content.</p>',
                'is_published' => true,
            ],
            [
                'slug'         => 'refund-policy',
                'title'        => 'Refund Policy',
                'content'      => method_exists($legalCtrl, 'defaultRefundPolicy') ? $legalCtrl->defaultRefundPolicy() : '<p>Refund requests must be submitted within 7 days of payment. The ₹5 trial charge is non-refundable once VIP access is activated.</p>',
                'is_published' => true,
            ],
            [
                'slug'         => 'cancellation-policy',
                'title'        => 'Cancellation Policy',
                'content'      => method_exists($legalCtrl, 'defaultCancellationPolicy') ? $legalCtrl->defaultCancellationPolicy() : '<p>You may cancel your VIP subscription at any time from your profile page. Cancellation stops future auto-renewals immediately.</p>',
                'is_published' => true,
            ],
            [
                'slug'         => 'delivery-policy',
                'title'        => 'Digital Service Delivery Policy',
                'content'      => method_exists($legalCtrl, 'defaultDeliveryPolicy') ? $legalCtrl->defaultDeliveryPolicy() : '<p>VIP access is activated instantly upon successful payment confirmation. All content is delivered digitally via streaming.</p>',
                'is_published' => true,
            ],
            [
                'slug'         => 'subscription-terms',
                'title'        => 'Subscription & AutoPay Mandate Terms',
                'content'      => method_exists($legalCtrl, 'defaultSubscriptionTerms') ? $legalCtrl->defaultSubscriptionTerms() : '<p>The VIP plan is a recurring subscription at ₹599/month. The ₹5 trial lasts 1 day, after which ₹599 is charged monthly unless cancelled.</p>',
                'is_published' => true,
            ],
            [
                'slug'         => 'grievance-redressal',
                'title'        => 'Grievance Redressal & Contact Details',
                'content'      => method_exists($legalCtrl, 'defaultGrievanceRedressal') ? $legalCtrl->defaultGrievanceRedressal() : '<p>For complaints, contact support@bhaktistream.com. Grievances are resolved within 7 working days.</p>',
                'is_published' => true,
            ],
            [
                'slug'         => 'faq',
                'title'        => 'Frequently Asked Questions',
                'content'      => '<p><strong>Q: How does the VIP trial work?</strong><br>Eligible new users get full access for 1 day at just ₹5. After the trial, ₹599/month is charged automatically unless you cancel from your profile.</p><p><strong>Q: How many devices can I use?</strong><br>Up to 4 household devices simultaneously on a single VIP subscription.</p><p><strong>Q: Who operates Bhakti Stream?</strong><br>PARTH INFOTECH (GSTIN: 24CTYPJ4058C1ZH), First Floor, Shop No 3G & 3F, M H Desai Complex, Deodar Road, Deodar, District Vav Tharad, Gujarat — 385330, India.</p><p><strong>Q: How do I cancel?</strong><br>Go to Profile → Subscription → Cancel Plan. Cancellation takes effect at the end of the current billing cycle.</p>',
                'is_published' => true,
            ],
        ];

        foreach ($pages as $p) {
            CmsPage::updateOrCreate(['slug' => $p['slug']], $p);
        }
    }

    // =========================================================================
    // 13. APP SETTINGS
    // =========================================================================
    protected function seedAppSettings(): void
    {
        $rows = [
            // General
            ['key' => 'platform_name',      'value' => 'Bhakti Stream — PARTH INFOTECH',               'group' => 'general'],
            ['key' => 'app_name',           'value' => 'Bhakti Stream',                                  'group' => 'general'],
            ['key' => 'contact_email',      'value' => 'support@bhaktistream.com',                       'group' => 'general'],
            ['key' => 'support_email',      'value' => 'support@bhaktistream.com',                       'group' => 'general'],
            ['key' => 'support_phone',      'value' => '+91 97240 85965',                                'group' => 'general'],
            ['key' => 'support_hours',      'value' => '10:00 AM – 7:00 PM IST (Monday – Saturday)',     'group' => 'general'],
            ['key' => 'business_name',      'value' => 'PARTH INFOTECH',                                 'group' => 'general'],
            ['key' => 'business_gstin',     'value' => '24CTYPJ4058C1ZH',                                'group' => 'general'],
            ['key' => 'business_address',   'value' => 'First Floor, Shop No 3G & 3F, M H Desai Complex, Deodar Road, Deodar, District: Vav Tharad, Gujarat — 385330', 'group' => 'general'],

            // Security
            ['key' => 'stream_expiry_minutes', 'value' => '30',  'group' => 'security'],
            ['key' => 'otp_expiry_minutes',    'value' => '5',   'group' => 'security'],
            ['key' => 'otp_max_attempts',      'value' => '3',   'group' => 'security'],

            // Payment
            ['key' => 'razorpay_active',       'value' => '1',   'group' => 'payment'],
            ['key' => 'payment_currency',      'value' => 'INR', 'group' => 'payment'],

            // SEO
            ['key' => 'seo_default_description', 'value' => 'Bhakti Stream — India\'s premium devotional streaming platform. Watch spiritual videos, listen to bhajans, aartis, and mantras. Live temple darshan.', 'group' => 'seo'],
            ['key' => 'seo_default_keywords',    'value' => 'bhajans, aartis, devotional songs, spiritual videos, hanuman chalisa, bhagavad gita, ramayana, temple darshan, india', 'group' => 'seo'],

            // Maintenance
            ['key' => 'maintenance_mode', 'value' => '0', 'group' => 'general'],
        ];

        foreach ($rows as $st) {
            AppSetting::firstOrCreate(['key' => $st['key']], $st);
        }
    }
}
