import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import '../../core/constants/api_constants.dart';
import '../../core/services/api_service.dart';
import '../../models/content_model.dart';
import '../series/series_detail_screen.dart';

class ExploreScreen extends StatefulWidget {
  const ExploreScreen({Key? key}) : super(key: key);

  @override
  State<ExploreScreen> createState() => _ExploreScreenState();
}

class _ExploreScreenState extends State<ExploreScreen> {
  final ApiService _apiService = ApiService();
  final TextEditingController _searchController = TextEditingController();

  bool _isLoading = true;
  List<CategoryModel> _categories = [];
  List<SeriesModel> _seriesList = [];
  int? _selectedCategoryId;
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _fetchInitialData();
  }

  Future<void> _fetchInitialData() async {
    try {
      final catRes = await _apiService.client.get(ApiConstants.categories);
      final seriesRes = await _apiService.client.get(ApiConstants.series);

      if (mounted) {
        setState(() {
          if (catRes.data['success'] == true) {
            _categories = (catRes.data['data'] as List).map((i) => CategoryModel.fromJson(i)).toList();
          }
          if (seriesRes.data['success'] == true) {
            var raw = seriesRes.data['data']['data'] as List? ?? seriesRes.data['data'] as List? ?? [];
            _seriesList = raw.map((i) => SeriesModel.fromJson(i)).toList();
          }
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _filterSeries() async {
    setState(() => _isLoading = true);
    try {
      Map<String, dynamic> params = {};
      if (_selectedCategoryId != null) {
        params['category'] = _selectedCategoryId;
      }
      if (_searchQuery.trim().isNotEmpty) {
        params['q'] = _searchQuery.trim();
      }

      final res = await _apiService.client.get(
        _searchQuery.trim().isNotEmpty ? ApiConstants.search : ApiConstants.series,
        queryParameters: params,
      );

      if (mounted) {
        setState(() {
          if (res.data['success'] == true) {
            var raw = res.data['data'];
            if (raw is Map && raw.containsKey('data')) {
              raw = raw['data'];
            }
            if (raw is Map && raw.containsKey('series')) {
              raw = raw['series'];
            }
            if (raw is List) {
              _seriesList = raw.map((i) => SeriesModel.fromJson(i)).toList();
            }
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
    return Scaffold(
      backgroundColor: const Color(0xFF06070B),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0B0D14),
        elevation: 0,
        title: Text(
          'કથા સંગ્રહ & પ્રવચન',
          style: GoogleFonts.cinzel(fontWeight: FontWeight.bold, fontSize: 18, color: Colors.white),
        ),
      ),
      body: Column(
        children: [
          // Search Input Bar
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: TextField(
              controller: _searchController,
              style: const TextStyle(color: Colors.white, fontSize: 14),
              onSubmitted: (val) {
                _searchQuery = val;
                _filterSeries();
              },
              decoration: InputDecoration(
                hintText: 'કથા, ભજન અથવા સંત શોધો...',
                hintStyle: const TextStyle(color: Color(0xFF64748B), fontSize: 13),
                prefixIcon: const Icon(Icons.search, color: Color(0xFFF59E0B), size: 20),
                suffixIcon: _searchController.text.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.clear, color: Colors.white60, size: 18),
                        onPressed: () {
                          _searchController.clear();
                          _searchQuery = '';
                          _filterSeries();
                        },
                      )
                    : null,
                filled: true,
                fillColor: const Color(0xFF10131F),
                contentPadding: const EdgeInsets.symmetric(vertical: 0, horizontal: 16),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(color: Colors.white.withOpacity(0.08)),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(color: Colors.white.withOpacity(0.08)),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: const BorderSide(color: Color(0xFFF59E0B)),
                ),
              ),
            ),
          ),

          // Category Chips Filter Rail
          if (_categories.isNotEmpty)
            SizedBox(
              height: 42,
              child: ListView.builder(
                scrollDirection: Axis.horizontal,
                physics: const BouncingScrollPhysics(),
                padding: const EdgeInsets.symmetric(horizontal: 14),
                itemCount: _categories.length + 1,
                itemBuilder: (ctx, idx) {
                  if (idx == 0) {
                    bool isSelected = _selectedCategoryId == null;
                    return Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      child: ChoiceChip(
                        label: const Text('બધું'),
                        selected: isSelected,
                        selectedColor: const Color(0xFFF59E0B),
                        backgroundColor: const Color(0xFF10131F),
                        labelStyle: TextStyle(
                          color: isSelected ? const Color(0xFF0E0800) : Colors.white70,
                          fontWeight: FontWeight.bold,
                          fontSize: 12,
                        ),
                        onSelected: (val) {
                          setState(() => _selectedCategoryId = null);
                          _filterSeries();
                        },
                      ),
                    );
                  }

                  final cat = _categories[idx - 1];
                  bool isSelected = _selectedCategoryId == cat.id;
                  return Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 4),
                    child: ChoiceChip(
                      label: Text(cat.name),
                      selected: isSelected,
                      selectedColor: const Color(0xFFF59E0B),
                      backgroundColor: const Color(0xFF10131F),
                      labelStyle: TextStyle(
                        color: isSelected ? const Color(0xFF0E0800) : Colors.white70,
                        fontWeight: FontWeight.bold,
                        fontSize: 12,
                      ),
                      onSelected: (val) {
                        setState(() => _selectedCategoryId = isSelected ? null : cat.id);
                        _filterSeries();
                      },
                    ),
                  );
                },
              ),
            ),

          const SizedBox(height: 10),

          // Series 2-Column Responsive Grid
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator(color: Color(0xFFF59E0B)))
                : _seriesList.isEmpty
                    ? Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(Icons.video_library_outlined, size: 50, color: Colors.white.withOpacity(0.3)),
                            const SizedBox(height: 12),
                            const Text('કોઈ કથા મળી નથી', style: TextStyle(color: Color(0xFF94A3B8), fontSize: 14)),
                          ],
                        ),
                      )
                    : GridView.builder(
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                        physics: const BouncingScrollPhysics(),
                        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                          crossAxisCount: 2,
                          childAspectRatio: 0.72,
                          crossAxisSpacing: 14,
                          mainAxisSpacing: 14,
                        ),
                        itemCount: _seriesList.length,
                        itemBuilder: (ctx, idx) {
                          final s = _seriesList[idx];
                          return InkWell(
                            onTap: () => Navigator.push(
                              context,
                              MaterialPageRoute(builder: (_) => SeriesDetailScreen(seriesId: s.id)),
                            ),
                            child: Container(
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
                                          aspectRatio: 16 / 10,
                                          child: CachedNetworkImage(
                                            imageUrl: s.thumbnail,
                                            fit: BoxFit.cover,
                                            placeholder: (_, __) => Container(color: const Color(0xFF1A1F30)),
                                            errorWidget: (_, __, ___) => Container(color: const Color(0xFF1A1F30)),
                                          ),
                                        ),
                                      ),
                                      Positioned(
                                        top: 6,
                                        right: 6,
                                        child: Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                          decoration: BoxDecoration(
                                            color: s.isPremium ? const Color(0xFFF59E0B) : const Color(0xFF10B981),
                                            borderRadius: BorderRadius.circular(4),
                                          ),
                                          child: Text(
                                            s.isPremium ? 'VIP' : 'નિઃશુલ્ક',
                                            style: TextStyle(
                                              color: s.isPremium ? const Color(0xFF0E0800) : Colors.white,
                                              fontSize: 8,
                                              fontWeight: FontWeight.w900,
                                            ),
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
                                          s.title,
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12),
                                        ),
                                        const SizedBox(height: 4),
                                        Text(
                                          s.artistNarrator.isNotEmpty ? s.artistNarrator : 'પૂજ્ય સંતગણ',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(color: Color(0xFFF59E0B), fontSize: 10),
                                        ),
                                        const SizedBox(height: 4),
                                        Text(
                                          '${s.totalEpisodes} ભાગો',
                                          style: const TextStyle(color: Color(0xFF64748B), fontSize: 10),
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
      ),
    );
  }
}

