import 'dart:async';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../../core/constants/api_constants.dart';
import '../../core/services/api_service.dart';
import '../../models/content_model.dart';
import '../../providers/audio_provider.dart';
import '../../providers/auth_provider.dart';
import '../auth/otp_login_screen.dart';
import '../player/video_player_screen.dart';
import '../pricing/pricing_screen.dart';
import '../series/series_detail_screen.dart';

class HomeScreen extends StatefulWidget {
  final Function(int)? onTabChange;
  const HomeScreen({Key? key, this.onTabChange}) : super(key: key);

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final ApiService _apiService = ApiService();
  bool _isLoading = true;

  List<SeriesModel> _banners = [];
  List<CategoryModel> _categories = [];
  List<EpisodeModel> _trendingVideos = [];
  List<AudioTrackModel> _popularAudio = [];
  List<DarshanGalleryModel> _darshanGallery = [];
  List<ArtistModel> _topArtists = [];
  List<LiveTickerModel> _liveTickers = [];

  final PageController _heroPageController = PageController();
  int _currentHeroPage = 0;
  Timer? _heroTimer;

  @override
  void initState() {
    super.initState();
    _fetchHomeData();
  }

  @override
  void dispose() {
    _heroTimer?.cancel();
    _heroPageController.dispose();
    super.dispose();
  }

  Future<void> _fetchHomeData() async {
    try {
      final res = await _apiService.client.get(ApiConstants.home);
      if (res.data['success'] == true) {
        final data = res.data['data'];
        setState(() {
          _banners = (data['banners'] as List? ?? []).map((i) => SeriesModel.fromJson(i)).toList();
          _categories = (data['categories'] as List? ?? []).map((i) => CategoryModel.fromJson(i)).toList();
          _trendingVideos = (data['trending_videos'] as List? ?? []).map((i) => EpisodeModel.fromJson(i)).toList();
          _popularAudio = (data['popular_audio'] as List? ?? []).map((i) => AudioTrackModel.fromJson(i)).toList();
          _darshanGallery = (data['darshan_gallery'] as List? ?? []).map((i) => DarshanGalleryModel.fromJson(i)).toList();
          _topArtists = (data['top_artists'] as List? ?? []).map((i) => ArtistModel.fromJson(i)).toList();
          _liveTickers = (data['live_tickers'] as List? ?? []).map((i) => LiveTickerModel.fromJson(i)).toList();
          _isLoading = false;
        });

        _startHeroAutoScroll();
      }
    } catch (e) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _startHeroAutoScroll() {
    _heroTimer?.cancel();
    if (_banners.length > 1) {
      _heroTimer = Timer.periodic(const Duration(seconds: 5), (timer) {
        if (_heroPageController.hasClients) {
          int nextPage = (_currentHeroPage + 1) % _banners.length;
          _heroPageController.animateToPage(
            nextPage,
            duration: const Duration(milliseconds: 700),
            curve: Curves.easeInOutCubic,
          );
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = Provider.of<AuthProvider>(context);
    final audio = Provider.of<AudioProvider>(context);

    return Scaffold(
      backgroundColor: const Color(0xFF06070B),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0B0D14).withOpacity(0.95),
        elevation: 0,
        titleSpacing: 16,
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
              decoration: BoxDecoration(
                gradient: const LinearGradient(colors: [Color(0xFFF59E0B), Color(0xFFEA580C)]),
                borderRadius: BorderRadius.circular(10),
                boxShadow: [
                  BoxShadow(color: const Color(0xFFF59E0B).withOpacity(0.4), blurRadius: 10),
                ],
              ),
              child: const Text('ॐ', style: TextStyle(color: Color(0xFF0E0800), fontWeight: FontWeight.w900, fontSize: 18)),
            ),
            const SizedBox(width: 10),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'BHAKTI STREAM',
                  style: GoogleFonts.cinzel(fontWeight: FontWeight.w900, fontSize: 16, color: Colors.white, letterSpacing: 0.5),
                ),
                Text(
                  'દિવ્ય સત્સંગ & લાઈવ દર્શન',
                  style: TextStyle(fontSize: 10, color: const Color(0xFFF59E0B).withOpacity(0.9), fontWeight: FontWeight.w600),
                ),
              ],
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.search, color: Colors.white70),
            tooltip: 'શોધો',
            onPressed: () {
              if (widget.onTabChange != null) {
                widget.onTabChange!(1); // Switch to Explore
              }
            },
          ),
          if (!auth.isAuthenticated)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: TextButton.icon(
                style: TextButton.styleFrom(
                  backgroundColor: const Color(0xFFF59E0B).withOpacity(0.15),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20), side: const BorderSide(color: Color(0xFFF59E0B), width: 0.8)),
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                ),
                icon: const Icon(Icons.person, color: Color(0xFFF59E0B), size: 16),
                label: const Text("લૉગિન", style: TextStyle(color: Color(0xFFF59E0B), fontWeight: FontWeight.bold, fontSize: 12)),
                onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const OtpLoginScreen())),
              ),
            )
          else
            Padding(
              padding: const EdgeInsets.only(right: 14),
              child: InkWell(
                onTap: () {
                  if (widget.onTabChange != null) widget.onTabChange!(4); // Switch to Profile
                },
                child: CircleAvatar(
                  radius: 16,
                  backgroundColor: const Color(0xFFF59E0B),
                  child: Text(
                    auth.currentUser?.name.isNotEmpty == true ? auth.currentUser!.name.substring(0, 1).toUpperCase() : 'ભ',
                    style: const TextStyle(color: Color(0xFF0E0800), fontWeight: FontWeight.bold, fontSize: 14),
                  ),
                ),
              ),
            ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Color(0xFFF59E0B)))
          : RefreshIndicator(
              color: const Color(0xFFF59E0B),
              backgroundColor: const Color(0xFF10131F),
              onRefresh: _fetchHomeData,
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.only(bottom: 120),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // 1. Divine Live Temples Ticker
                    if (_liveTickers.isNotEmpty) _buildLiveDarshanTicker(),

                    // 2. Cinematic Hero Carousel
                    if (_banners.isNotEmpty) _buildHeroBannerCarousel(),

                    // 3. Sacred Deity Categories
                    if (_categories.isNotEmpty) _buildSacredCategoriesSection(),

                    // 4. VidMate-style 16:9 Trending Videos
                    if (_trendingVideos.isNotEmpty) _buildTrendingVideosSection(),

                    // 5. JioSaavn Top Devotional Artists / Singers
                    if (_topArtists.isNotEmpty) _buildTopArtistsSection(),

                    // 6. Gaana Soulful Bhajans Playlist
                    if (_popularAudio.isNotEmpty) _buildSoulfulBhajansSection(audio),

                    // 7. Sacred Temple Photo Gallery with Lightbox
                    if (_darshanGallery.isNotEmpty) _buildPhotoGallerySection(),

                    // 8. 7-Day Free Trial VIP Banner
                    _buildVipTrialBanner(),
                  ],
                ),
              ),
            ),
    );
  }

  // ===========================================================================
  // 1. Continuous Live Darshan Ticker
  // ===========================================================================
  Widget _buildLiveDarshanTicker() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
      decoration: BoxDecoration(
        color: const Color(0xFF10131F),
        border: Border(bottom: BorderSide(color: const Color(0xFFF59E0B).withOpacity(0.2))),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [Color(0xFFF59E0B), Color(0xFFEA580C)]),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Row(
              children: [
                Container(
                  width: 6,
                  height: 6,
                  decoration: const BoxDecoration(color: Color(0xFFEF4444), shape: BoxShape.circle),
                ),
                const SizedBox(width: 5),
                const Text('લાઈવ દર્શન', style: TextStyle(color: Color(0xFF0E0800), fontWeight: FontWeight.w900, fontSize: 10)),
              ],
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: SizedBox(
              height: 22,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                physics: const BouncingScrollPhysics(),
                itemCount: _liveTickers.length,
                separatorBuilder: (_, __) => const Padding(
                  padding: EdgeInsets.symmetric(horizontal: 12),
                  child: Text('•', style: TextStyle(color: Color(0xFFF59E0B))),
                ),
                itemBuilder: (ctx, idx) {
                  final t = _liveTickers[idx];
                  return Row(
                    children: [
                      const Icon(Icons.temple_hindu_outlined, color: Color(0xFFF59E0B), size: 14),
                      const SizedBox(width: 6),
                      Text(t.title, style: const TextStyle(color: Color(0xFFE2E8F0), fontSize: 12, fontWeight: FontWeight.w500)),
                    ],
                  );
                },
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ===========================================================================
  // 2. Cinematic Hero Carousel Banner
  // ===========================================================================
  Widget _buildHeroBannerCarousel() {
    return Column(
      children: [
        SizedBox(
          height: 240,
          child: PageView.builder(
            controller: _heroPageController,
            itemCount: _banners.length,
            onPageChanged: (idx) => setState(() => _currentHeroPage = idx),
            itemBuilder: (ctx, idx) {
              final b = _banners[idx];
              return InkWell(
                onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => SeriesDetailScreen(seriesId: b.id))),
                child: Container(
                  margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFFF59E0B).withOpacity(0.35)),
                    boxShadow: [
                      BoxShadow(color: Colors.black.withOpacity(0.6), blurRadius: 20, offset: const Offset(0, 8)),
                    ],
                  ),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(20),
                    child: Stack(
                      fit: StackFit.expand,
                      children: [
                        CachedNetworkImage(
                          imageUrl: b.banner?.isNotEmpty == true ? b.banner! : b.thumbnail,
                          fit: BoxFit.cover,
                          placeholder: (_, __) => Container(color: const Color(0xFF10131F)),
                          errorWidget: (_, __, ___) => Container(color: const Color(0xFF10131F)),
                        ),
                        Container(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                              colors: [
                                Colors.transparent,
                                const Color(0xFF06070B).withOpacity(0.55),
                                const Color(0xFF06070B).withOpacity(0.95),
                              ],
                            ),
                          ),
                        ),
                        Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.end,
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFF59E0B).withOpacity(0.2),
                                      borderRadius: BorderRadius.circular(6),
                                      border: Border.all(color: const Color(0xFFF59E0B), width: 0.6),
                                    ),
                                    child: const Text('4K ULTRA HD', style: TextStyle(color: Color(0xFFF59E0B), fontSize: 9, fontWeight: FontWeight.w900)),
                                  ),
                                  const SizedBox(width: 8),
                                  if (b.isPremium)
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                      decoration: BoxDecoration(
                                        gradient: const LinearGradient(colors: [Color(0xFFF59E0B), Color(0xFFEA580C)]),
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: const Text('VIP EXCLUSIVE', style: TextStyle(color: Color(0xFF0E0800), fontSize: 9, fontWeight: FontWeight.w900)),
                                    ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              Text(
                                b.title,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: GoogleFonts.cinzel(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.white),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                b.description,
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontSize: 11, color: Color(0xFFCBD5E1), height: 1.3),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              );
            },
          ),
        ),
        if (_banners.length > 1)
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: List.generate(_banners.length, (idx) {
              bool isSelected = idx == _currentHeroPage;
              return AnimatedContainer(
                duration: const Duration(milliseconds: 300),
                margin: const EdgeInsets.symmetric(horizontal: 3),
                width: isSelected ? 22 : 6,
                height: 6,
                decoration: BoxDecoration(
                  gradient: isSelected ? const LinearGradient(colors: [Color(0xFFF59E0B), Color(0xFFEA580C)]) : null,
                  color: isSelected ? null : Colors.white24,
                  borderRadius: BorderRadius.circular(4),
                ),
              );
            }),
          ),
      ],
    );
  }

  // ===========================================================================
  // 3. Sacred Deity Categories
  // ===========================================================================
  Widget _buildSacredCategoriesSection() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildSectionHeader('પાવન ભક્તિ શ્રેણીઓ', 'બધું જુઓ', () {
          if (widget.onTabChange != null) widget.onTabChange!(1);
        }),
        SizedBox(
          height: 125,
          child: ListView.builder(
            scrollDirection: Axis.horizontal,
            physics: const BouncingScrollPhysics(),
            padding: const EdgeInsets.symmetric(horizontal: 14),
            itemCount: _categories.length,
            itemBuilder: (ctx, idx) {
              final cat = _categories[idx];
              return InkWell(
                onTap: () {
                  if (widget.onTabChange != null) widget.onTabChange!(1);
                },
                child: Container(
                  width: 85,
                  margin: const EdgeInsets.symmetric(horizontal: 6),
                  child: Column(
                    children: [
                      Container(
                        width: 68,
                        height: 68,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          border: Border.all(color: const Color(0xFFF59E0B), width: 1.8),
                          boxShadow: [
                            BoxShadow(color: const Color(0xFFF59E0B).withOpacity(0.3), blurRadius: 10),
                          ],
                        ),
                        child: ClipOval(
                          child: CachedNetworkImage(
                            imageUrl: cat.thumbnail ?? '',
                            fit: BoxFit.cover,
                            placeholder: (_, __) => Container(color: const Color(0xFF10131F)),
                            errorWidget: (_, __, ___) => const Icon(Icons.temple_hindu, color: Color(0xFFF59E0B)),
                          ),
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        cat.name,
                        textAlign: TextAlign.center,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Colors.white, height: 1.2),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  // ===========================================================================
  // 4. VidMate Style 16:9 Trending Videos
  // ===========================================================================
  Widget _buildTrendingVideosSection() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildSectionHeader('ટ્રેન્ડિંગ કથા & વિડિયો દર્શન', 'બધું જુઓ', () {
          if (widget.onTabChange != null) widget.onTabChange!(1);
        }),
        SizedBox(
          height: 220,
          child: ListView.builder(
            scrollDirection: Axis.horizontal,
            physics: const BouncingScrollPhysics(),
            padding: const EdgeInsets.symmetric(horizontal: 14),
            itemCount: _trendingVideos.length,
            itemBuilder: (ctx, idx) {
              final ep = _trendingVideos[idx];
              return InkWell(
                onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => VideoPlayerScreen(episode: ep))),
                child: Container(
                  width: 250,
                  margin: const EdgeInsets.symmetric(horizontal: 6),
                  decoration: BoxDecoration(
                    color: const Color(0xFF10131F),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: Colors.white.withOpacity(0.08)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Stack(
                        children: [
                          ClipRRect(
                            borderRadius: const BorderRadius.vertical(top: Radius.circular(16)),
                            child: AspectRatio(
                              aspectRatio: 16 / 9,
                              child: CachedNetworkImage(
                                imageUrl: ep.thumbnail,
                                fit: BoxFit.cover,
                                placeholder: (_, __) => Container(color: const Color(0xFF1A1F30)),
                                errorWidget: (_, __, ___) => Container(color: const Color(0xFF1A1F30)),
                              ),
                            ),
                          ),
                          Positioned(
                            top: 8,
                            left: 8,
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                              decoration: BoxDecoration(
                                color: ep.isPremium ? const Color(0xFFF59E0B) : const Color(0xFF10B981),
                                borderRadius: BorderRadius.circular(5),
                              ),
                              child: Text(
                                ep.isPremium ? 'VIP' : 'નિઃશુલ્ક',
                                style: TextStyle(
                                  color: ep.isPremium ? const Color(0xFF0E0800) : Colors.white,
                                  fontSize: 9,
                                  fontWeight: FontWeight.w900,
                                ),
                              ),
                            ),
                          ),
                          Positioned(
                            bottom: 6,
                            right: 6,
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                              decoration: BoxDecoration(
                                color: Colors.black.withOpacity(0.85),
                                borderRadius: BorderRadius.circular(4),
                              ),
                              child: Text(
                                '${(ep.durationSeconds ~/ 60)}:${(ep.durationSeconds % 60).toString().padLeft(2, '0')}',
                                style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold),
                              ),
                            ),
                          ),
                          Positioned.fill(
                            child: Center(
                              child: Container(
                                width: 38,
                                height: 38,
                                decoration: BoxDecoration(
                                  shape: BoxShape.circle,
                                  gradient: const LinearGradient(colors: [Color(0xFFF59E0B), Color(0xFFEA580C)]),
                                  boxShadow: [
                                    BoxShadow(color: const Color(0xFFF59E0B).withOpacity(0.6), blurRadius: 12),
                                  ],
                                ),
                                child: const Icon(Icons.play_arrow, color: Color(0xFF0E0800), size: 22),
                              ),
                            ),
                          ),
                        ],
                      ),
                      Padding(
                        padding: const EdgeInsets.all(10),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              ep.title,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              '${ep.durationSeconds ~/ 60} મિનિટ • પાવન કથા દર્શન',
                              style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 11),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  // ===========================================================================
  // 5. JioSaavn Top Devotional Artists / Singers
  // ===========================================================================
  Widget _buildTopArtistsSection() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildSectionHeader('લોકપ્રિય ભક્તિ સાધકો', 'બધું જુઓ', () {
          if (widget.onTabChange != null) widget.onTabChange!(2);
        }),
        SizedBox(
          height: 140,
          child: ListView.builder(
            scrollDirection: Axis.horizontal,
            physics: const BouncingScrollPhysics(),
            padding: const EdgeInsets.symmetric(horizontal: 14),
            itemCount: _topArtists.length,
            itemBuilder: (ctx, idx) {
              final art = _topArtists[idx];
              return Container(
                width: 100,
                margin: const EdgeInsets.symmetric(horizontal: 6),
                child: Column(
                  children: [
                    Container(
                      width: 72,
                      height: 72,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        border: Border.all(color: const Color(0xFFF59E0B), width: 1.5),
                        boxShadow: [
                          BoxShadow(color: const Color(0xFFF59E0B).withOpacity(0.25), blurRadius: 8),
                        ],
                      ),
                      child: ClipOval(
                        child: CachedNetworkImage(
                          imageUrl: art.image,
                          fit: BoxFit.cover,
                          placeholder: (_, __) => Container(color: const Color(0xFF10131F)),
                          errorWidget: (_, __, ___) => const Icon(Icons.person, color: Color(0xFFF59E0B)),
                        ),
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      art.name,
                      textAlign: TextAlign.center,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.bold),
                    ),
                    Text(
                      art.tracksCount,
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: Color(0xFFF59E0B), fontSize: 10),
                    ),
                  ],
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  // ===========================================================================
  // 6. Gaana Soulful Bhajans Section
  // ===========================================================================
  Widget _buildSoulfulBhajansSection(AudioProvider audio) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildSectionHeader('પ્રાતઃકાલીન ભજન & સ્તુતિ', 'બધું જુઓ', () {
          if (widget.onTabChange != null) widget.onTabChange!(2);
        }),
        ListView.separated(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          padding: const EdgeInsets.symmetric(horizontal: 16),
          itemCount: _popularAudio.length > 5 ? 5 : _popularAudio.length,
          separatorBuilder: (_, __) => const SizedBox(height: 8),
          itemBuilder: (ctx, idx) {
            final track = _popularAudio[idx];
            bool isCurrent = audio.currentTrack?.id == track.id;

            return InkWell(
              onTap: () => audio.playTrack(track),
              child: Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: isCurrent ? const Color(0xFF1A1F35) : const Color(0xFF10131F),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: isCurrent ? const Color(0xFFF59E0B) : Colors.white.withOpacity(0.06),
                  ),
                ),
                child: Row(
                  children: [
                    Text(
                      '${idx + 1}',
                      style: TextStyle(
                        color: isCurrent ? const Color(0xFFF59E0B) : const Color(0xFF64748B),
                        fontWeight: FontWeight.bold,
                        fontSize: 14,
                      ),
                    ),
                    const SizedBox(width: 12),
                    ClipRRect(
                      borderRadius: BorderRadius.circular(10),
                      child: CachedNetworkImage(
                        imageUrl: track.thumbnail,
                        width: 46,
                        height: 46,
                        fit: BoxFit.cover,
                        placeholder: (_, __) => Container(color: const Color(0xFF1A1F30)),
                        errorWidget: (_, __, ___) => const Icon(Icons.music_note, color: Color(0xFFF59E0B)),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            track.title,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              color: isCurrent ? const Color(0xFFF59E0B) : Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 13,
                            ),
                          ),
                          const SizedBox(height: 3),
                          Text(
                            '${track.artistNarrator} • ${track.durationSeconds ~/ 60} મિનિટ',
                            style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 11),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      icon: Icon(
                        isCurrent && audio.isPlaying ? Icons.pause_circle_filled : Icons.play_circle_filled,
                        color: const Color(0xFFF59E0B),
                        size: 32,
                      ),
                      onPressed: () => audio.playTrack(track),
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      ],
    );
  }

  // ===========================================================================
  // 7. Sacred Temple Photo Gallery with Interactive Lightbox
  // ===========================================================================
  Widget _buildPhotoGallerySection() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildSectionHeader('દિવ્ય દર્શન ગેલેરી (HD)', 'પૂર્ણ દર્શન', () {}),
        SizedBox(
          height: 180,
          child: ListView.builder(
            scrollDirection: Axis.horizontal,
            physics: const BouncingScrollPhysics(),
            padding: const EdgeInsets.symmetric(horizontal: 14),
            itemCount: _darshanGallery.length,
            itemBuilder: (ctx, idx) {
              final g = _darshanGallery[idx];
              return InkWell(
                onTap: () => _openPhotoLightbox(idx),
                child: Container(
                  width: 200,
                  margin: const EdgeInsets.symmetric(horizontal: 6),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFF59E0B).withOpacity(0.3)),
                  ),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(16),
                    child: Stack(
                      fit: StackFit.expand,
                      children: [
                        CachedNetworkImage(
                          imageUrl: g.image,
                          fit: BoxFit.cover,
                          placeholder: (_, __) => Container(color: const Color(0xFF10131F)),
                          errorWidget: (_, __, ___) => Container(color: const Color(0xFF10131F)),
                        ),
                        Container(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                              colors: [Colors.transparent, Colors.black.withOpacity(0.85)],
                            ),
                          ),
                        ),
                        Positioned(
                          top: 8,
                          right: 8,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                              color: Colors.black.withOpacity(0.7),
                              borderRadius: BorderRadius.circular(4),
                              border: Border.all(color: const Color(0xFFF59E0B), width: 0.5),
                            ),
                            child: Text(g.tag, style: const TextStyle(color: Color(0xFFF59E0B), fontSize: 9, fontWeight: FontWeight.bold)),
                          ),
                        ),
                        Padding(
                          padding: const EdgeInsets.all(10),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.end,
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                g.temple,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12),
                              ),
                              Text(
                                g.location,
                                style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 10),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  void _openPhotoLightbox(int initialIndex) {
    showDialog(
      context: context,
      barrierColor: Colors.black.withOpacity(0.92),
      builder: (ctx) {
        int currentIndex = initialIndex;
        return StatefulBuilder(
          builder: (ctx, setModalState) {
            final item = _darshanGallery[currentIndex];
            return Dialog(
              backgroundColor: Colors.transparent,
              insetPadding: const EdgeInsets.all(12),
              child: Stack(
                children: [
                  Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(16),
                          child: CachedNetworkImage(
                            imageUrl: item.image,
                            fit: BoxFit.contain,
                            height: 380,
                          ),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          item.temple,
                          style: GoogleFonts.cinzel(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold),
                        ),
                        Text(
                          '${item.darshan} • ${item.location}',
                          style: const TextStyle(color: Color(0xFFF59E0B), fontSize: 12),
                        ),
                        const SizedBox(height: 14),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            IconButton(
                              icon: const Icon(Icons.chevron_left, color: Colors.white, size: 30),
                              onPressed: () {
                                setModalState(() {
                                  currentIndex = (currentIndex - 1 + _darshanGallery.length) % _darshanGallery.length;
                                });
                              },
                            ),
                            Text(
                              '${currentIndex + 1} / ${_darshanGallery.length}',
                              style: const TextStyle(color: Colors.white70, fontSize: 12),
                            ),
                            IconButton(
                              icon: const Icon(Icons.chevron_right, color: Colors.white, size: 30),
                              onPressed: () {
                                setModalState(() {
                                  currentIndex = (currentIndex + 1) % _darshanGallery.length;
                                });
                              },
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  Positioned(
                    top: 10,
                    right: 10,
                    child: IconButton(
                      icon: const Icon(Icons.close, color: Colors.white, size: 28),
                      onPressed: () => Navigator.pop(ctx),
                    ),
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  // ===========================================================================
  // 8. 7-Day Free Trial VIP Banner
  // ===========================================================================
  Widget _buildVipTrialBanner() {
    return Container(
      margin: const EdgeInsets.all(16),
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(22),
        gradient: LinearGradient(
          colors: [
            const Color(0xFFF59E0B).withOpacity(0.18),
            const Color(0xFF141828),
          ],
        ),
        border: Border.all(color: const Color(0xFFF59E0B).withOpacity(0.5)),
        boxShadow: [
          BoxShadow(color: const Color(0xFFF59E0B).withOpacity(0.15), blurRadius: 20),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(6),
                decoration: const BoxDecoration(
                  gradient: LinearGradient(colors: [Color(0xFFF59E0B), Color(0xFFEA580C)]),
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.workspace_premium, color: Color(0xFF0E0800), size: 18),
              ),
              const SizedBox(width: 8),
              const Text('૭-દિવસ સંપૂર્ણ નિઃશુલ્ક પાવન દર્શન', style: TextStyle(color: Color(0xFFF59E0B), fontWeight: FontWeight.bold, fontSize: 12)),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            'અખંડ ભક્તિનો અનુભવ કરો કોઈ પણ જાહેરાત વગર',
            style: GoogleFonts.cinzel(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 6),
          const Text(
            'તમામ સંપૂર્ણ કથાઓ, ગીતા પ્રવચન અને દુર્લભ જ્યોતિર્લિંગ દર્શન ૭ દિવસ સુધી મફત માણો.',
            style: TextStyle(color: Color(0xFFCBD5E1), fontSize: 12, height: 1.4),
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFF59E0B),
                foregroundColor: const Color(0xFF0E0800),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
              icon: const Icon(Icons.stars, size: 18),
              label: const Text('VIP સભ્યપદ મેળવો', style: TextStyle(fontWeight: FontWeight.w900, fontSize: 14)),
              onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const PricingScreen())),
            ),
          ),
        ],
      ),
    );
  }

  // Section Header Helper
  Widget _buildSectionHeader(String title, String actionText, VoidCallback onAction) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.between,
        children: [
          Text(
            title,
            style: GoogleFonts.cinzel(fontSize: 15, fontWeight: FontWeight.w800, color: Colors.white),
          ),
          InkWell(
            onTap: onAction,
            child: Row(
              children: [
                Text(actionText, style: const TextStyle(color: Color(0xFFF59E0B), fontSize: 12, fontWeight: FontWeight.bold)),
                const SizedBox(width: 4),
                const Icon(Icons.arrow_forward_ios, color: Color(0xFFF59E0B), size: 11),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
