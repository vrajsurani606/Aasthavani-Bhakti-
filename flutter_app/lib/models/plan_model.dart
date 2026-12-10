class PlanModel {
  final int id;
  final String name;
  final String slug;
  final String description;
  final double price;
  final double trialPrice;
  final String currency;
  final String billingInterval;
  final int durationDays;
  final int trialDurationDays;
  final String? badge;

  PlanModel({
    required this.id,
    required this.name,
    required this.slug,
    required this.description,
    required this.price,
    required this.trialPrice,
    required this.currency,
    required this.billingInterval,
    required this.durationDays,
    required this.trialDurationDays,
    this.badge,
  });

  factory PlanModel.fromJson(Map<String, dynamic> json) {
    return PlanModel(
      id: json['id'],
      name: json['name'],
      slug: json['slug'],
      description: json['description'] ?? '',
      price: double.tryParse(json['price'].toString()) ?? 599.0,
      trialPrice: double.tryParse((json['trial_price'] ?? 5).toString()) ?? 5.0,
      currency: json['currency'] ?? 'INR',
      billingInterval: json['billing_interval'] ?? 'monthly',
      durationDays: json['duration_days'] ?? 30,
      trialDurationDays: json['trial_duration_days'] ?? 1,
      badge: json['badge'],
    );
  }
}
