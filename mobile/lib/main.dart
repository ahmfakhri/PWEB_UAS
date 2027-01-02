// Titik masuk utama aplikasi Mulungin Mobile (khusus Masyarakat & Pengepul).
// Menghubungkan ApiClient ke state management Provider dan mengarahkan halaman sesuai role.
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'core/api_client.dart';
import 'core/theme.dart';
import 'providers/auth_provider.dart';
import 'providers/collector_provider.dart';
import 'providers/customer_provider.dart';
import 'screens/auth/login_screen.dart';
import 'screens/collector/collector_main_screen.dart';
import 'screens/customer/customer_main_screen.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final apiClient = ApiClient();

  runApp(MulunginApp(apiClient: apiClient));
}

class MulunginApp extends StatelessWidget {
  final ApiClient apiClient;

  const MulunginApp({super.key, required this.apiClient});

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        ChangeNotifierProvider(create: (_) => AuthProvider(apiClient)..init()),
        ChangeNotifierProvider(create: (_) => CustomerProvider(apiClient)),
        ChangeNotifierProvider(create: (_) => CollectorProvider(apiClient)),
      ],
      child: MaterialApp(
        title: 'Mulungin Mobile',
        debugShowCheckedModeBanner: false,
        theme: AppTheme.light,
        home: const _AuthGate(),
      ),
    );
  }
}

/// Gerbang autentikasi: menampilkan splash saat memuat sesi tersimpan,
/// halaman Login jika belum masuk, atau beranda sesuai role (Masyarakat / Pengepul).
class _AuthGate extends StatelessWidget {
  const _AuthGate();

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();

    if (!auth.initialized) {
      return const Scaffold(
        backgroundColor: AppColors.forestDark,
        body: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.eco_rounded, color: AppColors.limeAccent, size: 54),
              SizedBox(height: 12),
              Text(
                'mulungin',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 24,
                  fontWeight: FontWeight.w800,
                ),
              ),
              SizedBox(height: 20),
              CircularProgressIndicator(color: AppColors.limeAccent),
            ],
          ),
        ),
      );
    }

    if (!auth.isAuthenticated || auth.user == null) {
      return const LoginScreen();
    }

    if (auth.user!.isCollector) {
      return const CollectorMainScreen();
    }

    return const CustomerMainScreen();
  }
}
