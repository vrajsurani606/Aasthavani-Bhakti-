import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import '../../core/constants/api_constants.dart';
import '../../core/services/api_service.dart';
import '../../models/content_model.dart';
import '../player/video_player_screen.dart';

class SeriesDetailScreen extends StatefulWidget {
  final int seriesId;
  const SeriesDetailScreen({Key? key, required this.seriesId}) : super(key: key);

  @override
  State<SeriesDetailScreen> createState() => _SeriesDetailScreenState();
}

class _SeriesDetailScreenState extends State<SeriesDetailScreen> {
  final ApiService _apiService = ApiService();
  bool _isLoading = true;
  SeriesModel? _series;
  List<EpisodeModel> _episodes = [];

  @override
  void initState() {
    super.initState();
    _fetchSeriesDetail();
  }

  Future<void> _fetchSeriesDetail() async {
    try {
      final res = await _apiService.client.get('${ApiConstants.series}/${widget.seriesId}');
      if (res.data['success'] == true) {
        final data = res.data['data'];
        setState(() {
          _series = SeriesModel.fromJson(data);
          var rawEpisodes = data['episodes'] as List? ?? [];
          _episodes = rawEpisodes.map((e) => EpisodeModel.fromJson(e)).toList();
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Scaffold(
        backgroundColor: Color(0xFF06070B),
        body: Center(child: CircularProgressIndicator(color: Color(0xFFF59E0B))),
      );
    }

    if (_series == null) {
      return Scaffold(
        backgroundColor: const Color(0xFF06070B),
        appBar: AppBar(backgroundColor: Colors.transparent, elevation: 0),
        body: const Center(child: Text('કથા શૃંખલા ઉપલબ્ધ નથી', style: TextStyle(color: Colors.white))),
      );
    }

    return Scaffold(
      backgroundColor: const Color(0xFF06070B),
      body: CustomScrollView(
        slivers: [
          SliverAppBar(
            expandedHeight: 280,
            pinned: true,
            backgroundColor: const Color(0xFF0B0D14),
            leading: IconButton(
              icon: const CircleAvatar(
                backgroundColor: Colors.black54,
                radius: 18,
                child: Icon(Icons.arrow_back, color: Colors.white, size: 20),
              ),
              onPressed: () => Navigator.pop(context),
            ),
            flexibleSpace: FlexibleSpaceBar(
              background: Stack(
                fit: StackFit.expand,
                children: [
                  CachedNetworkImage(
                    imageUrl: _series!.banner?.isNotEmpty == true ? _series!.banner! : _series!.thumbnail,
                    fit: BoxFit.cover,
                    placeholder: (_, __) => Container(color: const Color(0xFF10131F)),
                  ),
                  Container(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                        colors: [
                          Colors.transparent,
                          const Color(0xFF06070B).withOpacity(0.6),
                          const Color(0xFF06070B),
                        ],
                      ),
                    ),
                  ),
                  Positioned(
                    bottom: 16,
                    left: 16,
                    right: 16,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: const Color(0xFFF59E0B).withOpacity(0.25),
                                borderRadius: BorderRadius.circular(6),
                                border: Border.all(color: const Color(0xFFF59E0B), width: 0.6),
                              ),
                              child: const Text('કથા શૃંખલા', style: TextStyle(color: Color(0xFFF59E0B), fontSize: 10, fontWeight: FontWeight.bold)),
                            ),
                            const SizedBox(width: 8),
                            if (_series!.isPremium)
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                decoration: BoxDecoration(
                                  gradient: const LinearGradient(colors: [Color(0xFFF59E0B), Color(0xFFEA580C)]),
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: const Text('VIP EXCLUSIVE', style: TextStyle(color: Color(0xFF0E0800), fontSize: 10, fontWeight: FontWeight.w900)),
                              ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          _series!.title,
                          style: GoogleFonts.cinzel(fontSize: 20, fontWeight: FontWeight.bold, color: Colors.white),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.person, color: Color(0xFFF59E0B), size: 16),
                      const SizedBox(width: 6),
                      Text('વક્તા: ${_series!.artistNarrator.isNotEmpty ? _series!.artistNarrator : 'પૂજ્ય સંતગણ'}', style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 13, fontWeight: FontWeight.w600)),
                      const Spacer(),
                      const Icon(Icons.video_library, color: Color(0xFF94A3B8), size: 16),
                      const SizedBox(width: 6),
                      Text('${_episodes.length} ભાગો', style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 13)),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(
                    _series!.description,
                    style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 13, height: 1.5),
                  ),
                  const SizedBox(height: 24),
                  Text(
                    'તમામ પ્રકરણ / પ્રસંગો (${_episodes.length})',
                    style: GoogleFonts.cinzel(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 12),
                ],
              ),
            ),
          ),
          SliverList(
            delegate: SliverChildBuilderDelegate(
              (ctx, idx) {
                final ep = _episodes[idx];
                return Container(
                  margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
                  decoration: BoxDecoration(
                    color: const Color(0xFF10131F),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: Colors.white.withOpacity(0.06)),
                  ),
                  child: ListTile(
                    contentPadding: const EdgeInsets.all(10),
                    leading: ClipRRect(
                      borderRadius: BorderRadius.circular(10),
                      child: Stack(
                        children: [
                          CachedNetworkImage(
                            imageUrl: ep.thumbnail,
                            width: 72,
                            height: 52,
                            fit: BoxFit.cover,
                            placeholder: (_, __) => Container(color: const Color(0xFF1A1F30)),
                          ),
                          Positioned(
                            bottom: 2,
                            right: 2,
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                              decoration: BoxDecoration(color: Colors.black87, borderRadius: BorderRadius.circular(3)),
                              child: Text('${ep.durationSeconds ~/ 60}m', style: const TextStyle(color: Colors.white, fontSize: 8)),
                            ),
                          ),
                        ],
                      ),
                    ),
                    title: Text(
                      'ભાગ ${ep.episodeNumber}: ${ep.title}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13),
                    ),
                    subtitle: Text(
                      ep.description.isNotEmpty ? ep.description : 'પાવન દર્શન પ્રસંગ',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 11),
                    ),
                    trailing: Container(
                      width: 36,
                      height: 36,
                      decoration: const BoxDecoration(
                        gradient: LinearGradient(colors: [Color(0xFFF59E0B), Color(0xFFEA580C)]),
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(Icons.play_arrow, color: Color(0xFF0E0800), size: 20),
                    ),
                    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => VideoPlayerScreen(episode: ep))),
                  ),
                );
              },
              childCount: _episodes.length,
            ),
          ),
          const SliverToBoxAdapter(child: SizedBox(height: 60)),
        ],
      ),
    );
  }
}

