import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../../core/constants/api_constants.dart';
import '../../core/services/api_service.dart';
import '../../models/plan_model.dart';
import '../../providers/auth_provider.dart';
import '../auth/otp_login_screen.dart';

class PricingScreen extends StatefulWidget {
  const PricingScreen({Key? key}) : super(key: key);

  @override
  State<PricingScreen> createState() => _PricingScreenState();
}

class _PricingScreenState extends State<PricingScreen> {
  final ApiService _apiService = ApiService();
  bool _isLoading = true;
  PlanModel? _vipPlan;
  bool _isProcessing = false;

  @override
  void initState() {
    super.initState();
    _fetchPlans();
  }

  Future<void> _fetchPlans() async {
    try {
      final res = await _apiService.client.get(ApiConstants.plans);
      if (res.data['success'] == true) {
        final data = res.data['data'] as List;
        setState(() {
          _vipPlan = data.isNotEmpty ? PlanModel.fromJson(data.first) : null;
          _isLoading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _startVipCheckout(PlanModel plan) async {
    final auth = Provider.of<AuthProvider>(context, listen: false);
    if (!auth.isAuthenticated) {
      Navigator.push(context, MaterialPageRoute(builder: (_) => const OtpLoginScreen()));
      return;
    }

    setState(() => _isProcessing = true);
    try {
      final res = await _apiService.client.post(ApiConstants.checkout, data: {
        'plan_id': plan.id,
      });

      if (res.data['success'] == true) {
        final orderData = res.data['data'];
        final orderId = orderData['order_id'];
        final subscriptionId = orderData['subscription_id'];
        final paymentId = 'pay_${DateTime.now().millisecondsSinceEpoch}';

        final verifyRes = await _apiService.client.post(ApiConstants.verifyPayment, data: {
          'order_id': orderId,
          'payment_id': paymentId,
          'signature': 'simulated_success_sig',
          if (subscriptionId != null) 'subscription_id': subscriptionId,
        });

        if (verifyRes.data['success'] == true) {
          await auth.checkAuthStatus();
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                backgroundColor: const Color(0xFF10B981),
                content: Text(verifyRes.data['message'] ?? 'અભિનંદન! VIP ટ્રાયલ સક્રિય થઈ ગયો છે.'),
              ),
            );
            Navigator.pop(context);
          }
        }
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: Color(0xFFEF4444), content: Text('પેમેન્ટ પ્રોસેસમાં ત્રુટિ આવી.')),
        );
      }
    } finally {
      if (mounted) setState(() => _isProcessing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final plan = _vipPlan;

    return Scaffold(
      backgroundColor: const Color(0xFF06070B),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0B0D14),
        elevation: 0,
        title: Text('VIP સભ્યપદ', style: GoogleFonts.cinzel(fontWeight: FontWeight.bold, fontSize: 18, color: Colors.white)),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Color(0xFFF59E0B)))
          : plan == null
              ? const Center(child: Text('કોઈ સક્રિય પ્લાન ઉપલબ્ધ નથી.', style: TextStyle(color: Colors.white70)))
              : SingleChildScrollView(
                  padding: const EdgeInsets.all(18),
                  physics: const BouncingScrollPhysics(),
                  child: Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(22),
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Color(0xFF281805), Color(0xFF10131F)],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius: BorderRadius.circular(22),
                      border: Border.all(color: const Color(0xFFF59E0B), width: 1.5),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF59E0B),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            'માત્ર ₹${plan.trialPrice.toInt()} • ${plan.trialDurationDays} દિવસનો VIP ટ્રાયલ',
                            style: const TextStyle(color: Color(0xFF0E0800), fontWeight: FontWeight.bold, fontSize: 11),
                          ),
                        ),
                        const SizedBox(height: 16),
                        Text(
                          plan.name,
                          style: GoogleFonts.cinzel(color: Colors.white, fontSize: 22, fontWeight: FontWeight.bold),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Text(
                              '₹${plan.trialPrice.toInt()}',
                              style: GoogleFonts.cinzel(color: const Color(0xFFF59E0B), fontSize: 38, fontWeight: FontWeight.w900),
                            ),
                            const SizedBox(width: 8),
                            Padding(
                              padding: const EdgeInsets.only(bottom: 6),
                              child: Text(
                                '/ ${plan.trialDurationDays} દિવસ ટ્રાયલ',
                                style: const TextStyle(color: Colors.white70, fontSize: 13, fontWeight: FontWeight.w600),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          'ત્યારબાદ ₹${plan.price.toInt()}/મહિને • ગમે ત્યારે રદ કરી શકાય',
                          style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 12),
                        ),
                        const SizedBox(height: 18),
                        _buildPerkRow('૪K અલ્ટ્રા HD કથા અને અવિરત ભક્તિ સંગીત'),
                        _buildPerkRow('લાઈવ મંદિર આરતી અને દર્શન પ્રસારણ'),
                        _buildPerkRow('કોઈ પણ જાહેરાત વગર શુદ્ધ ભક્તિ અનુભવ'),
                        _buildPerkRow('એકસાથે ૪ ઉપકરણો (Mobile, Tablet, TV) પર ઍક્સેસ'),
                        const SizedBox(height: 20),
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton(
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFFF59E0B),
                              foregroundColor: const Color(0xFF0E0800),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              padding: const EdgeInsets.symmetric(vertical: 14),
                            ),
                            onPressed: _isProcessing ? null : () => _startVipCheckout(plan),
                            child: _isProcessing
                                ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.black, strokeWidth: 2))
                                : Text(
                                    '₹${plan.trialPrice.toInt()} માં ${plan.trialDurationDays} દિવસનો ટ્રાયલ શરૂ કરો',
                                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                                  ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
    );
  }

  Widget _buildPerkRow(String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          const Icon(Icons.check_circle, color: Color(0xFFF59E0B), size: 16),
          const SizedBox(width: 10),
          Expanded(child: Text(text, style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 12))),
        ],
      ),
    );
  }
}
