import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../../core/constants/api_constants.dart';
import '../../core/services/api_service.dart';
import '../../providers/auth_provider.dart';
import '../auth/otp_login_screen.dart';
import '../pricing/pricing_screen.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({Key? key}) : super(key: key);

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  final ApiService _apiService = ApiService();
  String _selectedLang = 'gu';

  @override
  Widget build(BuildContext context) {
    final auth = Provider.of<AuthProvider>(context);
    final user = auth.currentUser;

    return Scaffold(
      backgroundColor: const Color(0xFF06070B),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0B0D14),
        elevation: 0,
        title: Text('પ્રોફાઇલ & સેટિંગ્સ', style: GoogleFonts.cinzel(fontWeight: FontWeight.bold, fontSize: 18, color: Colors.white)),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        physics: const BouncingScrollPhysics(),
        child: Column(
          children: [
            // User Header Profile Card
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: const Color(0xFF10131F),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: Colors.white.withOpacity(0.08)),
              ),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 30,
                    backgroundColor: const Color(0xFFF59E0B),
                    child: Text(
                      user?.name.isNotEmpty == true ? user!.name.substring(0, 1).toUpperCase() : 'ભ',
                      style: const TextStyle(color: Color(0xFF0E0800), fontWeight: FontWeight.bold, fontSize: 24),
                    ),
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          auth.isAuthenticated ? (user?.name ?? 'ભક્તજન') : 'અતિથિ ભક્ત',
                          style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 16),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          auth.isAuthenticated ? '+91 ${user?.phone}' : 'સુરક્ષિત સત્ર માટે લૉગિન કરો',
                          style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                  if (!auth.isAuthenticated)
                    ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFFF59E0B),
                        foregroundColor: const Color(0xFF0E0800),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                      ),
                      onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const OtpLoginScreen())),
                      child: const Text('લૉગિન', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                    ),
                ],
              ),
            ),

            const SizedBox(height: 16),

            // VIP Membership Banner
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFF281805), Color(0xFF10131F)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(18),
                border: Border.all(color: const Color(0xFFF59E0B).withOpacity(0.4)),
              ),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: const BoxDecoration(
                      gradient: LinearGradient(colors: [Color(0xFFF59E0B), Color(0xFFEA580C)]),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.workspace_premium, color: Color(0xFF0E0800), size: 22),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          user?.hasActiveSubscription == true ? 'VIP સભ્યપદ સક્રિય છે' : 'VIP પ્રીમિયમ સભ્યપદ',
                          style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          user?.hasActiveSubscription == true ? 'તમામ ૪K કથાઓ અનલૉક છે' : '૭-દિવસ ફ્રી ટ્રાયલ મેળવો',
                          style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 11),
                        ),
                      ],
                    ),
                  ),
                  OutlinedButton(
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFFF59E0B)),
                      foregroundColor: const Color(0xFFF59E0B),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    ),
                    onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const PricingScreen())),
                    child: const Text('પ્લાન જુઓ', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 20),

            // Settings Tile Group
            _buildSettingsTile(
              icon: Icons.language,
              title: 'ભાષા પસંદ કરો (Language)',
              subtitle: _selectedLang == 'gu' ? 'ગુજરાતી' : (_selectedLang == 'hi' ? 'हिन्दी' : 'English'),
              onTap: _showLanguageModal,
            ),
            _buildSettingsTile(
              icon: Icons.policy_outlined,
              title: 'ગોપનીયતા નીતિ (Privacy Policy)',
              onTap: () => _openLegalModal('privacy-policy', 'ગોપનીયતા નીતિ'),
            ),
            _buildSettingsTile(
              icon: Icons.description_outlined,
              title: 'નિયમો અને શરતો (Terms & Conditions)',
              onTap: () => _openLegalModal('terms-conditions', 'નિયમો અને શરતો'),
            ),
            _buildSettingsTile(
              icon: Icons.currency_rupee,
              title: 'રિફંડ અને રદ્દીકરણ નીતિ (Refund Policy)',
              onTap: () => _openLegalModal('refund-policy', 'રિફંડ નીતિ'),
            ),
            _buildSettingsTile(
              icon: Icons.headset_mic_outlined,
              title: 'સહાયતા & હેલ્પલાઇન (Support)',
              subtitle: 'support@bhaktistream.com',
              onTap: () {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('સપોર્ટ હેલ્પલાઇન: +91 9876543210 (10 AM - 7 PM)')),
                );
              },
            ),

            if (auth.isAuthenticated) ...[
              const SizedBox(height: 20),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    side: const BorderSide(color: Color(0xFFEF4444)),
                    foregroundColor: const Color(0xFFEF4444),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                  icon: const Icon(Icons.logout, size: 18),
                  label: const Text('લૉગઆઉટ કરો', style: TextStyle(fontWeight: FontWeight.bold)),
                  onPressed: () async {
                    await auth.logout();
                    if (mounted) setState(() {});
                  },
                ),
              ),
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                child: TextButton.icon(
                  style: TextButton.styleFrom(
                    foregroundColor: const Color(0xFFF87171),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                  icon: const Icon(Icons.delete_forever_outlined, size: 18),
                  label: const Text('એકાઉન્ટ કાયમ માટે ડિલીટ કરો (Delete Account)', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                  onPressed: () => _confirmDeleteAccount(auth),
                ),
              ),
            ],

            const SizedBox(height: 40),
            Text(
              'Bhakti Stream • વર્ઝન 1.0.0 (Build 2026)',
              style: TextStyle(color: Colors.white.withOpacity(0.3), fontSize: 11),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSettingsTile({
    required IconData icon,
    required String title,
    String? subtitle,
    required VoidCallback onTap,
  }) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: const Color(0xFF10131F),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withOpacity(0.06)),
      ),
      child: ListTile(
        leading: Icon(icon, color: const Color(0xFFF59E0B), size: 22),
        title: Text(title, style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w600)),
        subtitle: subtitle != null ? Text(subtitle, style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 11)) : null,
        trailing: const Icon(Icons.chevron_right, color: Color(0xFF64748B), size: 20),
        onTap: onTap,
      ),
    );
  }

  void _showLanguageModal() {
    showModalBottomSheet(
      context: context,
      backgroundColor: const Color(0xFF10131F),
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) {
        return Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text('ભાષા પસંદ કરો', style: GoogleFonts.cinzel(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold)),
              const SizedBox(height: 16),
              ListTile(
                title: const Text('ગુજરાતી', style: TextStyle(color: Colors.white)),
                trailing: _selectedLang == 'gu' ? const Icon(Icons.check, color: Color(0xFFF59E0B)) : null,
                onTap: () {
                  setState(() => _selectedLang = 'gu');
                  Navigator.pop(ctx);
                },
              ),
              ListTile(
                title: const Text('हिन्दी', style: TextStyle(color: Colors.white)),
                trailing: _selectedLang == 'hi' ? const Icon(Icons.check, color: Color(0xFFF59E0B)) : null,
                onTap: () {
                  setState(() => _selectedLang = 'hi');
                  Navigator.pop(ctx);
                },
              ),
              ListTile(
                title: const Text('English', style: TextStyle(color: Colors.white)),
                trailing: _selectedLang == 'en' ? const Icon(Icons.check, color: Color(0xFFF59E0B)) : null,
                onTap: () {
                  setState(() => _selectedLang = 'en');
                  Navigator.pop(ctx);
                },
              ),
            ],
          ),
        );
      },
    );
  }

  void _openLegalModal(String slug, String title) async {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: const Color(0xFF10131F),
        title: Text(title, style: GoogleFonts.cinzel(color: const Color(0xFFF59E0B), fontSize: 16, fontWeight: FontWeight.bold)),
        content: FutureBuilder(
          future: _apiService.client.get('${ApiConstants.cms}/$slug'),
          builder: (ctx, AsyncSnapshot snap) {
            if (snap.connectionState == ConnectionState.waiting) {
              return const SizedBox(height: 120, child: Center(child: CircularProgressIndicator(color: Color(0xFFF59E0B))));
            }
            if (snap.hasError || snap.data?.data['success'] != true) {
              return const Text('માહિતી લોડ કરવામાં ત્રુટિ આવી.', style: TextStyle(color: Colors.white70));
            }
            final content = snap.data.data['data']['content'] ?? '';
            return SizedBox(
              width: double.maxFinite,
              height: 300,
              child: SingleChildScrollView(
                child: Text(content, style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 12, height: 1.5)),
              ),
            );
          },
        ),
        actions: [
          TextButton(
            child: const Text('બંધ કરો', style: TextStyle(color: Color(0xFFF59E0B), fontWeight: FontWeight.bold)),
            onPressed: () => Navigator.pop(ctx),
          ),
        ],
      ),
    );
  }

  void _confirmDeleteAccount(AuthProvider auth) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: const Color(0xFF10131F),
        title: const Text('એકાઉન્ટ કાયમ માટે ડિલીટ કરો?', style: TextStyle(color: Color(0xFFEF4444), fontSize: 16, fontWeight: FontWeight.bold)),
        content: const Text(
          'તમારી પ્રોફાઇલ, ફેવરિટ, પ્લેલિસ્ટ અને સબ્સ્ક્રિપ્શન હંમેશાં માટે દૂર કરવામાં આવશે. શું તમે ખરેખર આગળ વધવા માંગો છો?',
          style: TextStyle(color: Color(0xFFCBD5E1), fontSize: 13, height: 1.5),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('રદ કરો', style: TextStyle(color: Color(0xFF94A3B8))),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFFEF4444), foregroundColor: Colors.white),
            onPressed: () async {
              Navigator.pop(ctx);
              final ok = await auth.deleteAccount();
              if (!mounted) return;
              if (ok) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('તમારું એકાઉન્ટ સફળતાપૂર્વક ડિલીટ કરવામાં આવ્યું છે.')),
                );
                setState(() {});
              } else {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(content: Text(auth.errorMessage ?? 'એકાઉન્ટ ડિલીટ કરવામાં ત્રુટિ આવી.')),
                );
              }
            },
            child: const Text('હા, ડિલીટ કરો', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }
}

