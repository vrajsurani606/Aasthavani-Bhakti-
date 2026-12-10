class ApiConstants {
  static const String baseUrl = "http://10.0.2.2:8000/api/v1"; // Android emulator localhost alias
  
  // Auth endpoints
  static const String sendOtp = "/auth/send-otp";
  static const String verifyOtp = "/auth/verify-otp";
  static const String logout = "/auth/logout";
  static const String deleteAccount = "/auth/delete-account";
  
  // Content endpoints
  static const String home = "/home";
  static const String categories = "/categories";
  static const String series = "/series";
  static const String audio = "/audio";
  static const String search = "/search";
  static const String streamUrl = "/stream";
  
  // Subscription endpoints
  static const String plans = "/plans";
  static const String subscriptionCurrent = "/subscriptions/current";
  static const String startTrial = "/subscriptions/trial";
  static const String checkout = "/subscriptions/checkout";
  static const String verifyPayment = "/subscriptions/verify-payment";

  // Playback endpoints
  static const String playbackProgress = "/playback/progress";
  static const String continueWatching = "/playback/continue-watching";
  static const String continueListening = "/playback/continue-listening";
  static const String history = "/playback/history";
  static const String favorites = "/favorites";
  static const String toggleFavorite = "/favorites/toggle";

  // Profile & CMS
  static const String profile = "/profile";
  static const String cms = "/cms";
}
