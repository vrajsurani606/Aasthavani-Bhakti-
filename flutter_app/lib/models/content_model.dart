class CategoryModel {
  final int id;
  final String name;
  final String slug;
  final String? thumbnail;

  CategoryModel({required this.id, required this.name, required this.slug, this.thumbnail});

  factory CategoryModel.fromJson(Map<String, dynamic> json) {
    return CategoryModel(
      id: json['id'],
      name: json['name'],
      slug: json['slug'],
      thumbnail: json['thumbnail'],
    );
  }
}

class SeriesModel {
  final int id;
  final String title;
  final String description;
  final String thumbnail;
  final String? banner;
  final String artistNarrator;
  final int totalEpisodes;
  final bool isPremium;

  SeriesModel({
    required this.id,
    required this.title,
    required this.description,
    required this.thumbnail,
    this.banner,
    required this.artistNarrator,
    required this.totalEpisodes,
    required this.isPremium,
  });

  factory SeriesModel.fromJson(Map<String, dynamic> json) {
    return SeriesModel(
      id: json['id'],
      title: json['title'],
      description: json['description'] ?? '',
      thumbnail: json['thumbnail'] ?? '',
      banner: json['banner'],
      artistNarrator: json['artist_narrator'] ?? '',
      totalEpisodes: json['total_episodes'] ?? 0,
      isPremium: json['is_premium'] ?? false,
    );
  }
}

class EpisodeModel {
  final int id;
  final int seriesId;
  final int episodeNumber;
  final String title;
  final String description;
  final String thumbnail;
  final String videoUrl;
  final int durationSeconds;
  final bool isPremium;

  EpisodeModel({
    required this.id,
    required this.seriesId,
    required this.episodeNumber,
    required this.title,
    required this.description,
    required this.thumbnail,
    required this.videoUrl,
    required this.durationSeconds,
    required this.isPremium,
  });

  factory EpisodeModel.fromJson(Map<String, dynamic> json) {
    return EpisodeModel(
      id: json['id'],
      seriesId: json['series_id'],
      episodeNumber: json['episode_number'],
      title: json['title'],
      description: json['description'] ?? '',
      thumbnail: json['thumbnail'] ?? '',
      videoUrl: json['video_url'] ?? '',
      durationSeconds: json['duration_seconds'] ?? 0,
      isPremium: json['is_premium'] ?? false,
    );
  }
}

class AudioTrackModel {
  final int id;
  final String title;
  final String audioUrl;
  final String thumbnail;
  final String artistNarrator;
  final int durationSeconds;
  final bool isPremium;

  AudioTrackModel({
    required this.id,
    required this.title,
    required this.audioUrl,
    required this.thumbnail,
    required this.artistNarrator,
    required this.durationSeconds,
    required this.isPremium,
  });

  factory AudioTrackModel.fromJson(Map<String, dynamic> json) {
    return AudioTrackModel(
      id: json['id'],
      title: json['title'],
      audioUrl: json['audio_url'] ?? '',
      thumbnail: json['thumbnail'] ?? '',
      artistNarrator: json['artist_narrator'] ?? '',
      durationSeconds: json['duration_seconds'] ?? 0,
      isPremium: json['is_premium'] ?? false,
    );
  }
}

class DarshanGalleryModel {
  final int id;
  final String temple;
  final String location;
  final String darshan;
  final String image;
  final String tag;

  DarshanGalleryModel({
    required this.id,
    required this.temple,
    required this.location,
    required this.darshan,
    required this.image,
    required this.tag,
  });

  factory DarshanGalleryModel.fromJson(Map<String, dynamic> json) {
    return DarshanGalleryModel(
      id: json['id'] ?? 0,
      temple: json['temple'] ?? '',
      location: json['location'] ?? '',
      darshan: json['darshan'] ?? '',
      image: json['image'] ?? '',
      tag: json['tag'] ?? '',
    );
  }
}

class ArtistModel {
  final String name;
  final String title;
  final String tracksCount;
  final String image;

  ArtistModel({
    required this.name,
    required this.title,
    required this.tracksCount,
    required this.image,
  });

  factory ArtistModel.fromJson(Map<String, dynamic> json) {
    return ArtistModel(
      name: json['name'] ?? '',
      title: json['title'] ?? '',
      tracksCount: json['tracks_count'] ?? '',
      image: json['image'] ?? '',
    );
  }
}

class LiveTickerModel {
  final String title;
  final String location;

  LiveTickerModel({required this.title, required this.location});

  factory LiveTickerModel.fromJson(Map<String, dynamic> json) {
    return LiveTickerModel(
      title: json['title'] ?? '',
      location: json['location'] ?? '',
    );
  }
}

class AudioAlbumModel {
  final int id;
  final String title;
  final String? description;
  final String thumbnail;
  final String artistNarrator;
  final List<AudioTrackModel> tracks;

  AudioAlbumModel({
    required this.id,
    required this.title,
    this.description,
    required this.thumbnail,
    required this.artistNarrator,
    required this.tracks,
  });

  factory AudioAlbumModel.fromJson(Map<String, dynamic> json) {
    var rawTracks = json['tracks'] as List? ?? [];
    return AudioAlbumModel(
      id: json['id'],
      title: json['title'] ?? '',
      description: json['description'],
      thumbnail: json['thumbnail'] ?? '',
      artistNarrator: json['artist_narrator'] ?? '',
      tracks: rawTracks.map((t) => AudioTrackModel.fromJson(t)).toList(),
    );
  }
}

