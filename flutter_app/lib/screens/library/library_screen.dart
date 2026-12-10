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

class LibraryScreen extends StatefulWidget {
  const LibraryScreen({Key? key}) : super(key: key);

  @override
  State<LibraryScreen> createState() => _LibraryScreenState();
}

class _LibraryScreenState extends State<LibraryScreen> with SingleTickerProviderStateMixin {
  final ApiService _apiService = ApiService();
  late TabController _tabController;

  bool _isLoading = true;
  List<dynamic> _continueWatching = [];
  List<dynamic> _continueListening = [];
  List<dynamic> _favorites = [];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this);
    _fetchLibraryData();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _fetchLibraryData() async {
    final auth = Provider.of<AuthProvider>(context, listen: false);
    if (!auth.isAuthenticated) {
      setState(() => _isLoading = false);
      return;
    }

    try {
      final cwRes = await _apiService.client.get(ApiConstants.continueWatching);
      final clRes = await _apiService.client.get(ApiConstants.continueListening);
      final favRes = await _apiService.client.get(ApiConstants.favorites);

      if (mounted) {
        setState(() {
          if (cwRes.data['success'] == true) {
            _continueWatching = cwRes.data['data'] as List? ?? [];
          }
          if (clRes.data['success'] == true) {
            _continueListening = clRes.data['data'] as List? ?? [];
          }
          if (favRes.data['success'] == true) {
            _favorites = favRes.data['data'] as List? ?? [];
          }
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = Provider.of<AuthProvider>(context);
    final audio = Provider.of<AudioProvider>(context);

    if (!auth.isAuthenticated) {
      return Scaffold(
        backgroundColor: const Color(0xFF06070B),
        appBar: AppBar(
          backgroundColor: const Color(0xFF0B0D14),
          elevation: 0,
          title: Text('મારી લાઇબ્રેરી', style: GoogleFonts.cinzel(fontWeight: FontWeight.bold, fontSize: 18, color: Colors.white)),
        ),
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(28),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF59E0B).withOpacity(0.12),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(Icons.bookmark_border, color: Color(0xFFF59E0B), size: 48),
                ),
                const SizedBox(height: 20),
                Text(
                  'તમારા મનપસંદ ભજનો સાચવો',
                  style: GoogleFonts.cinzel(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.white),
                ),
                const SizedBox(height: 8),
                const Text(
                  'તમારી પસંદીદા કથાઓ, ભજન પ્લેલિસ્ટ અને શ્રવણ ઇતિહાસ જોવા માટે લૉગિન કરો.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Color(0xFF94A3B8), fontSize: 13, height: 1.4),
                ),
                const SizedBox(height: 24),
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFF59E0B),
                    foregroundColor: const Color(0xFF0E0800),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
                  ),
                  icon: const Icon(Icons.login),
                  label: const Text('લૉગિન કરો', style: TextStyle(fontWeight: FontWeight.bold)),
                  onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const OtpLoginScreen())),
                ),
              ],
            ),
          ),
        ),
      );
    }

    return Scaffold(
      backgroundColor: const Color(0xFF06070B),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0B0D14),
        elevation: 0,
        title: Text('મારી લાઇબ્રેરી', style: GoogleFonts.cinzel(fontWeight: FontWeight.bold, fontSize: 18, color: Colors.white)),
        bottom: TabBar(
          controller: _tabController,
          indicatorColor: const Color(0xFFF59E0B),
          indicatorWeight: 3,
          labelColor: const Color(0xFFF59E0B),
          unselectedLabelColor: const Color(0xFF94A3B8),
          labelStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
          tabs: const [
            Tab(text: 'કથા દર્શન'),
            Tab(text: 'ભજન શ્રવણ'),
            Tab(text: 'મનપસંદ'),
          ],
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Color(0xFFF59E0B)))
          : TabBarView(
              controller: _tabController,
              children: [
                // Continue Watching
                _buildContinueWatchingTab(),

                // Continue Listening
                _buildContinueListeningTab(audio),

                // Favorites
                _buildFavoritesTab(audio),
              ],
            ),
    );
  }

  Widget _buildContinueWatchingTab() {
    if (_continueWatching.isEmpty) {
      return _buildEmptyState('હાલ કોઈ કથા પ્રગતિમાં નથી', Icons.play_circle_outline);
    }

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _continueWatching.length,
      itemBuilder: (ctx, idx) {
        final item = _continueWatching[idx];
        final epData = item['episode'];
        if (epData == null) return const SizedBox();
        final ep = EpisodeModel.fromJson(epData);

        return Container(
          margin: const EdgeInsets.only(bottom: 12),
          decoration: BoxDecoration(
            color: const Color(0xFF10131F),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.white.withOpacity(0.06)),
          ),
          child: ListTile(
            contentPadding: const EdgeInsets.all(10),
            leading: ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: CachedNetworkImage(
                imageUrl: ep.thumbnail,
                width: 70,
                height: 50,
                fit: BoxFit.cover,
                placeholder: (_, __) => Container(color: const Color(0xFF1A1F30)),
              ),
            ),
            title: Text(ep.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
            subtitle: Text('${ep.durationSeconds ~/ 60} મિનિટ', style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 11)),
            trailing: const Icon(Icons.play_circle_fill, color: Color(0xFFF59E0B), size: 32),
            onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => VideoPlayerScreen(episode: ep))),
          ),
        );
      },
    );
  }

  Widget _buildContinueListeningTab(AudioProvider audio) {
    if (_continueListening.isEmpty) {
      return _buildEmptyState('હાલ કોઈ ભજન પ્રગતિમાં નથી', Icons.headphones_outlined);
    }

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _continueListening.length,
      itemBuilder: (ctx, idx) {
        final item = _continueListening[idx];
        final trkData = item['audio_track'];
        if (trkData == null) return const SizedBox();
        final trk = AudioTrackModel.fromJson(trkData);

        return Container(
          margin: const EdgeInsets.only(bottom: 12),
          decoration: BoxDecoration(
            color: const Color(0xFF10131F),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.white.withOpacity(0.06)),
          ),
          child: ListTile(
            contentPadding: const EdgeInsets.all(10),
            leading: ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: CachedNetworkImage(
                imageUrl: trk.thumbnail,
                width: 50,
                height: 50,
                fit: BoxFit.cover,
              ),
            ),
            title: Text(trk.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
            subtitle: Text(trk.artistNarrator, style: const TextStyle(color: Color(0xFFF59E0B), fontSize: 11)),
            trailing: const Icon(Icons.play_circle_fill, color: Color(0xFFF59E0B), size: 32),
            onTap: () => audio.playTrack(trk),
          ),
        );
      },
    );
  }

  Widget _buildFavoritesTab(AudioProvider audio) {
    if (_favorites.isEmpty) {
      return _buildEmptyState('તમે હજુ કોઈ મનપસંદ સામગ્રી જોડી નથી', Icons.favorite_border);
    }

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _favorites.length,
      itemBuilder: (ctx, idx) {
        final item = _favorites[idx];
        final title = item['favoritable']?['title'] ?? 'ભક્તિ સંગ્રહ';
        final thumb = item['favoritable']?['thumbnail'] ?? '';

        return Container(
          margin: const EdgeInsets.only(bottom: 12),
          decoration: BoxDecoration(
            color: const Color(0xFF10131F),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.white.withOpacity(0.06)),
          ),
          child: ListTile(
            contentPadding: const EdgeInsets.all(10),
            leading: ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: CachedNetworkImage(imageUrl: thumb, width: 50, height: 50, fit: BoxFit.cover),
            ),
            title: Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
            trailing: const Icon(Icons.favorite, color: Color(0xFFEF4444)),
          ),
        );
      },
    );
  }

  Widget _buildEmptyState(String message, IconData icon) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(icon, size: 48, color: Colors.white.withOpacity(0.25)),
          const SizedBox(height: 12),
          Text(message, style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 13)),
        ],
      ),
    );
  }
}

