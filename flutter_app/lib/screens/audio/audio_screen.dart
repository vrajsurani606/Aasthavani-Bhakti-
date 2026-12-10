import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../../core/constants/api_constants.dart';
import '../../core/services/api_service.dart';
import '../../models/content_model.dart';
import '../../providers/audio_provider.dart';

class AudioScreen extends StatefulWidget {
  const AudioScreen({Key? key}) : super(key: key);

  @override
  State<AudioScreen> createState() => _AudioScreenState();
}

class _AudioScreenState extends State<AudioScreen> {
  final ApiService _apiService = ApiService();
  bool _isLoading = true;
  List<AudioAlbumModel> _albums = [];
  List<AudioTrackModel> _tracks = [];

  @override
  void initState() {
    super.initState();
    _fetchAudioContent();
  }

  Future<void> _fetchAudioContent() async {
    try {
      final res = await _apiService.client.get(ApiConstants.audio);
      if (res.data['success'] == true) {
        final data = res.data['data'];
        setState(() {
          var rawAlbums = data['albums'] as List? ?? [];
          var rawTracks = data['tracks'] as List? ?? [];
          _albums = rawAlbums.map((a) => AudioAlbumModel.fromJson(a)).toList();
          _tracks = rawTracks.map((t) => AudioTrackModel.fromJson(t)).toList();
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final audio = Provider.of<AudioProvider>(context);

    return Scaffold(
      backgroundColor: const Color(0xFF06070B),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0B0D14),
        elevation: 0,
        title: Text(
          'ભજન, આરતી & સ્તોત્રમ',
          style: GoogleFonts.cinzel(fontWeight: FontWeight.bold, fontSize: 18, color: Colors.white),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Color(0xFFF59E0B)))
          : SingleChildScrollView(
              padding: const EdgeInsets.only(bottom: 120),
              physics: const BouncingScrollPhysics(),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Albums Carousel Section
                  if (_albums.isNotEmpty) ...[
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 16, 16, 10),
                      child: Text(
                        'દિવ્ય સંગ્રહ & આલ્બમ',
                        style: GoogleFonts.cinzel(color: Colors.white, fontSize: 15, fontWeight: FontWeight.bold),
                      ),
                    ),
                    SizedBox(
                      height: 165,
                      child: ListView.builder(
                        scrollDirection: Axis.horizontal,
                        physics: const BouncingScrollPhysics(),
                        padding: const EdgeInsets.symmetric(horizontal: 14),
                        itemCount: _albums.length,
                        itemBuilder: (ctx, idx) {
                          final album = _albums[idx];
                          return Container(
                            width: 140,
                            margin: const EdgeInsets.symmetric(horizontal: 6),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(14),
                                  child: CachedNetworkImage(
                                    imageUrl: album.thumbnail,
                                    width: 140,
                                    height: 110,
                                    fit: BoxFit.cover,
                                    placeholder: (_, __) => Container(color: const Color(0xFF10131F)),
                                    errorWidget: (_, __, ___) => Container(color: const Color(0xFF10131F)),
                                  ),
                                ),
                                const SizedBox(height: 6),
                                Text(
                                  album.title,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12),
                                ),
                                Text(
                                  album.artistNarrator,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(color: Color(0xFFF59E0B), fontSize: 10),
                                ),
                              ],
                            ),
                          );
                        },
                      ),
                    ),
                  ],

                  // Popular Bhajans Numbered Track List
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 20, 16, 10),
                    child: Text(
                      'સર્વશ્રેષ્ઠ ભક્તિ સંગીત (${_tracks.length})',
                      style: GoogleFonts.cinzel(color: Colors.white, fontSize: 15, fontWeight: FontWeight.bold),
                    ),
                  ),

                  ListView.separated(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    itemCount: _tracks.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 8),
                    itemBuilder: (ctx, idx) {
                      final track = _tracks[idx];
                      bool isCurrent = audio.currentTrack?.id == track.id;

                      return InkWell(
                        onTap: () => audio.playTrack(track),
                        child: Container(
                          padding: const EdgeInsets.all(12),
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
                              const SizedBox(width: 14),
                              ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: CachedNetworkImage(
                                  imageUrl: track.thumbnail,
                                  width: 48,
                                  height: 48,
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
                              if (track.isPremium)
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  margin: const EdgeInsets.only(right: 8),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFF59E0B).withOpacity(0.2),
                                    borderRadius: BorderRadius.circular(4),
                                  ),
                                  child: const Text('VIP', style: TextStyle(color: Color(0xFFF59E0B), fontSize: 9, fontWeight: FontWeight.bold)),
                                ),
                              IconButton(
                                icon: Icon(
                                  isCurrent && audio.isPlaying ? Icons.pause_circle_filled : Icons.play_circle_filled,
                                  color: const Color(0xFFF59E0B),
                                  size: 34,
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
              ),
            ),
    );
  }
}

