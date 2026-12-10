class UserModel {
  final int id;
  final String name;
  final String phone;
  final String phoneCountryCode;
  final String? email;
  final String? gender;
  final String country;
  final String languagePreference;
  final String role;
  final bool hasActiveSubscription;

  UserModel({
    required this.id,
    required this.name,
    required this.phone,
    required this.phoneCountryCode,
    this.email,
    this.gender,
    required this.country,
    required this.languagePreference,
    required this.role,
    required this.hasActiveSubscription,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'] ?? 0,
      name: json['name'] ?? '',
      phone: json['phone'] ?? '',
      phoneCountryCode: json['phone_country_code'] ?? '+91',
      email: json['email'],
      gender: json['gender'],
      country: json['country'] ?? 'IN',
      languagePreference: json['language_preference'] ?? 'hi',
      role: json['role'] ?? 'user',
      hasActiveSubscription: json['has_active_subscription'] ?? false,
    );
  }
}
