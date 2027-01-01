import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mulungin_mobile/core/api_client.dart';
import 'package:mulungin_mobile/core/formatters.dart';
import 'package:mulungin_mobile/models/batch_model.dart';
import 'package:mulungin_mobile/models/booking_model.dart';
import 'package:mulungin_mobile/models/user_model.dart';
import 'package:mulungin_mobile/providers/auth_provider.dart';
import 'package:mulungin_mobile/screens/auth/login_screen.dart';
import 'package:provider/provider.dart';

void main() {
  group('Formatters', () {
    test('formatRupiah formats Indonesian currency', () {
      expect(AppFormatters.formatRupiah(12600), 'Rp 12.600');
      expect(AppFormatters.formatRupiah(0), 'Rp 0');
    });

    test('formatWeight formats integer and decimal kg', () {
      expect(AppFormatters.formatWeight(3.0), '3 kg');
      expect(AppFormatters.formatWeight(3.5), '3.5 kg');
    });

    test('formatDistance displays meters below 1 km and km above', () {
      expect(AppFormatters.formatDistance(0.25), '250 m');
      expect(AppFormatters.formatDistance(1.75), '1.75 km');
    });
  });

  group('Model JSON Parsing', () {
    test('UserModel parses customer and collector roles cleanly', () {
      final customer = UserModel.fromJson({
        'id': '2',
        'name': 'Ahmad (Customer)',
        'email': 'ahmad.user@gmail.com',
        'phone': '089612345678',
        'address': 'Jl. Flamboyan Blok A No. 4',
        'role': 'customer',
        'role_label': 'Masyarakat',
        'is_active': 1,
      });
      expect(customer.id, 2);
      expect(customer.isCustomer, true);
      expect(customer.isCollector, false);
      expect(customer.isActive, true);
    });

    test('BookingModel handles numeric strings and nulls safely', () {
      final booking = BookingModel.fromJson({
        'id': 10,
        'booking_code': 'BK-20261212-TMO9',
        'estimated_weight': '3.50',
        'actual_weight': null,
        'price_per_kg': '3500',
        'estimated_price': 12250,
        'final_price': null,
        'address': 'Jl. Gatot Subroto No. 48',
        'latitude': '-7.7189',
        'longitude': '109.0132',
        'notes': 'Botol plastik',
        'status': 'pending',
        'status_label': 'Menunggu',
      });
      expect(booking.id, 10);
      expect(booking.estimatedWeight, 3.5);
      expect(booking.actualWeight, isNull);
      expect(booking.isPending, true);
      expect(booking.latitude, closeTo(-7.7189, 0.0001));
    });

    test('BatchModel computes progress correctly', () {
      final batch = BatchModel.fromJson({
        'id': 1,
        'batch_code': 'BATCH-20261212-001',
        'name': 'Rute Griya Sidanegara',
        'pickup_date': '2026-12-12',
        'status': 'on_progress',
        'total_stops': 4,
        'completed_stops': 1,
        'remaining_stops': 3,
        'total_route_km': 1.2,
        'total_estimated_weight': 15.0,
        'total_actual_weight': 3.6,
        'total_final_price': 12600,
        'stops': [],
      });
      expect(batch.isOnProgress, true);
      expect(batch.progress, 0.25);
    });
  });

  testWidgets('LoginScreen renders role notice and demo buttons', (tester) async {
    final client = ApiClient();
    await tester.pumpWidget(
      ChangeNotifierProvider(
        create: (_) => AuthProvider(client),
        child: const MaterialApp(home: LoginScreen()),
      ),
    );

    expect(find.text('Masuk Akun'), findsOneWidget);
    expect(find.text('Masyarakat (Ahmad)'), findsOneWidget);
    expect(find.text('Pengepul (Pak Budi)'), findsOneWidget);
    expect(find.text('Pengepul (Pak Slamet)'), findsOneWidget);
  });
}
