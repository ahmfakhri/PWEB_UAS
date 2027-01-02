// Provider state untuk role Masyarakat (customer):
// memuat ringkasan beranda, katalog harga sampah, riwayat pesanan, buat pesanan baru, dan batalkan pesanan.
import 'package:flutter/foundation.dart';

import '../core/api_client.dart';
import '../models/booking_model.dart';
import '../models/waste_category_model.dart';

class CustomerProvider extends ChangeNotifier {
  final ApiClient apiClient;

  bool _loadingDashboard = false;
  bool _loadingBookings = false;
  bool _loadingCategories = false;
  bool _submitting = false;
  String? _error;

  Map<String, dynamic> _stats = const {};
  List<WasteCategory> _categories = const [];
  List<BookingModel> _recentBookings = const [];
  List<BookingModel> _bookings = const [];
  String _selectedStatus = '';

  CustomerProvider(this.apiClient);

  bool get loadingDashboard => _loadingDashboard;
  bool get loadingBookings => _loadingBookings;
  bool get loadingCategories => _loadingCategories;
  bool get submitting => _submitting;
  String? get error => _error;
  Map<String, dynamic> get stats => _stats;
  List<WasteCategory> get categories => _categories;
  List<BookingModel> get recentBookings => _recentBookings;
  List<BookingModel> get bookings => _bookings;
  String get selectedStatus => _selectedStatus;

  int get totalBookings => _toInt(_stats['total_bookings']);
  int get pendingBookings => _toInt(_stats['pending_bookings']);
  int get assignedBookings => _toInt(_stats['assigned_bookings']);
  int get completedBookings => _toInt(_stats['completed_bookings']);
  double get totalWeightKg => _toDouble(_stats['total_weight_kg']);
  int get totalEarningsRp => _toInt(_stats['total_earnings_rp']);

  Future<void> fetchDashboard() async {
    _loadingDashboard = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.get('dashboard.php');
      final data = res['data'] as Map<String, dynamic>;
      _stats = (data['stats'] as Map<String, dynamic>?) ?? {};

      final rawRecent = (data['recent_bookings'] as List?) ?? [];
      _recentBookings = rawRecent
          .whereType<Map<String, dynamic>>()
          .map(BookingModel.fromJson)
          .toList();

      final rawCats = (data['categories'] as List?) ?? [];
      _categories = rawCats
          .whereType<Map<String, dynamic>>()
          .map(WasteCategory.fromJson)
          .toList();
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = 'Gagal memuat dashboard: $e';
    } finally {
      _loadingDashboard = false;
      notifyListeners();
    }
  }

  Future<void> fetchCategories() async {
    _loadingCategories = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.get('categories.php');
      final data = res['data'] as Map<String, dynamic>;
      final rawCats = (data['categories'] as List?) ?? [];
      _categories = rawCats
          .whereType<Map<String, dynamic>>()
          .map(WasteCategory.fromJson)
          .toList();
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = 'Gagal memuat katalog: $e';
    } finally {
      _loadingCategories = false;
      notifyListeners();
    }
  }

  Future<void> fetchBookings({String? status}) async {
    if (status != null) {
      _selectedStatus = status;
    }
    _loadingBookings = true;
    _error = null;
    notifyListeners();

    try {
      final query = _selectedStatus.isNotEmpty
          ? {'status': _selectedStatus}
          : <String, String>{};
      final res = await apiClient.get('bookings.php', queryParams: query);
      final data = res['data'] as Map<String, dynamic>;
      final rawList = (data['bookings'] as List?) ?? [];
      _bookings = rawList
          .whereType<Map<String, dynamic>>()
          .map(BookingModel.fromJson)
          .toList();
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = 'Gagal memuat riwayat pesanan: $e';
    } finally {
      _loadingBookings = false;
      notifyListeners();
    }
  }

  /// Membuat pesanan penjemputan baru lalu menyegarkan data beranda dan riwayat.
  Future<BookingModel?> createBooking({
    required int categoryId,
    required double estimatedWeight,
    required String address,
    required double latitude,
    required double longitude,
    String notes = '',
  }) async {
    _submitting = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.post(
        'bookings.php',
        queryParams: {'action': 'create'},
        body: {
          'category_id': categoryId,
          'estimated_weight': estimatedWeight,
          'address': address.trim(),
          'latitude': latitude,
          'longitude': longitude,
          'notes': notes.trim(),
        },
      );
      final data = res['data'] as Map<String, dynamic>;
      final booking = BookingModel.fromJson(data['booking'] as Map<String, dynamic>);

      await Future.wait([fetchDashboard(), fetchBookings()]);
      return booking;
    } on ApiException catch (e) {
      _error = e.message;
      return null;
    } catch (e) {
      _error = 'Gagal membuat pesanan: $e';
      return null;
    } finally {
      _submitting = false;
      notifyListeners();
    }
  }

  /// Membatalkan pesanan yang masih berstatus 'pending'.
  Future<bool> cancelBooking(int bookingId) async {
    _submitting = true;
    _error = null;
    notifyListeners();

    try {
      await apiClient.post(
        'bookings.php',
        queryParams: {'action': 'cancel'},
        body: {'booking_id': bookingId},
      );
      await Future.wait([fetchDashboard(), fetchBookings()]);
      return true;
    } on ApiException catch (e) {
      _error = e.message;
      return false;
    } catch (e) {
      _error = 'Gagal membatalkan pesanan: $e';
      return false;
    } finally {
      _submitting = false;
      notifyListeners();
    }
  }

  void reset() {
    _stats = const {};
    _categories = const [];
    _recentBookings = const [];
    _bookings = const [];
    _selectedStatus = '';
    _error = null;
    notifyListeners();
  }

  static int _toInt(dynamic value) {
    if (value is int) return value;
    if (value is num) return value.toInt();
    return int.tryParse(value?.toString() ?? '') ?? 0;
  }

  static double _toDouble(dynamic value) {
    if (value is double) return value;
    if (value is num) return value.toDouble();
    return double.tryParse(value?.toString() ?? '') ?? 0.0;
  }
}
