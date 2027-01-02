// Provider state untuk role Pengepul (collector):
// memuat dashboard, daftar batch, antrean pending sistem, fitur Auto-Batching,
// mulai rute, input berat aktual titik jemputan, dan penyelesaian rute batch.
import 'package:flutter/foundation.dart';

import '../core/api_client.dart';
import '../models/batch_model.dart';
import '../models/booking_model.dart';

class CollectorProvider extends ChangeNotifier {
  final ApiClient apiClient;

  bool _loadingDashboard = false;
  bool _loadingBatches = false;
  bool _loadingPendingPool = false;
  bool _loadingBatchDetail = false;
  bool _submitting = false;
  String? _error;

  Map<String, dynamic> _stats = const {};
  List<BatchModel> _activeBatches = const [];
  List<BatchModel> _completedBatches = const [];
  List<BookingModel> _pendingPool = const [];
  BatchModel? _selectedBatch;
  int _pendingPoolCount = 0;

  CollectorProvider(this.apiClient);

  bool get loadingDashboard => _loadingDashboard;
  bool get loadingBatches => _loadingBatches;
  bool get loadingPendingPool => _loadingPendingPool;
  bool get loadingBatchDetail => _loadingBatchDetail;
  bool get submitting => _submitting;
  String? get error => _error;

  Map<String, dynamic> get stats => _stats;
  List<BatchModel> get activeBatches => _activeBatches;
  List<BatchModel> get completedBatches => _completedBatches;
  List<BookingModel> get pendingPool => _pendingPool;
  BatchModel? get selectedBatch => _selectedBatch;

  int get pendingPoolCount => _stats.isNotEmpty
      ? _toInt(_stats['pending_pool_count'])
      : _pendingPoolCount;
  double get pendingPoolWeightKg => _toDouble(_stats['pending_pool_weight_kg']);
  int get activeBatchesCount => _toInt(_stats['active_batches_count']);
  int get completedBatchesCount => _toInt(_stats['completed_batches_count']);
  int get completedPickupsCount => _toInt(_stats['completed_pickups_count']);
  double get totalCollectedWeightKg => _toDouble(_stats['total_collected_weight_kg']);
  int get totalPayoutRp => _toInt(_stats['total_payout_rp']);

  Future<void> fetchDashboard() async {
    _loadingDashboard = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.get('dashboard.php');
      final data = res['data'] as Map<String, dynamic>;
      _stats = (data['stats'] as Map<String, dynamic>?) ?? {};
      _pendingPoolCount = _toInt(_stats['pending_pool_count']);

      final rawActive = (data['active_batches'] as List?) ?? [];
      _activeBatches = rawActive
          .whereType<Map<String, dynamic>>()
          .map(BatchModel.fromJson)
          .toList();
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = 'Gagal memuat dashboard pengepul: $e';
    } finally {
      _loadingDashboard = false;
      notifyListeners();
    }
  }

  Future<void> fetchBatches() async {
    _loadingBatches = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.get('batches.php');
      final data = res['data'] as Map<String, dynamic>;
      _pendingPoolCount = _toInt(data['pending_pool_count']);

      final rawList = (data['batches'] as List?) ?? [];
      final all = rawList
          .whereType<Map<String, dynamic>>()
          .map(BatchModel.fromJson)
          .toList();
      _activeBatches = all.where((b) => !b.isCompleted).toList();
      _completedBatches = all.where((b) => b.isCompleted).toList();
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = 'Gagal memuat daftar batch: $e';
    } finally {
      _loadingBatches = false;
      notifyListeners();
    }
  }

  Future<void> fetchPendingPool() async {
    _loadingPendingPool = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.get(
        'bookings.php',
        queryParams: {'pool': 'pending'},
      );
      final data = res['data'] as Map<String, dynamic>;
      final rawList = (data['bookings'] as List?) ?? [];
      _pendingPool = rawList
          .whereType<Map<String, dynamic>>()
          .map(BookingModel.fromJson)
          .toList();
      _pendingPoolCount = _pendingPool.length;
    } on ApiException catch (e) {
      _error = e.message;
    } catch (e) {
      _error = 'Gagal memuat antrean pesanan pending: $e';
    } finally {
      _loadingPendingPool = false;
      notifyListeners();
    }
  }

  Future<BatchModel?> fetchBatchDetail(int batchId) async {
    _loadingBatchDetail = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.get(
        'batches.php',
        queryParams: {'id': batchId.toString()},
      );
      final data = res['data'] as Map<String, dynamic>;
      final batch = BatchModel.fromJson(data['batch'] as Map<String, dynamic>);
      _selectedBatch = batch;
      return batch;
    } on ApiException catch (e) {
      _error = e.message;
      return null;
    } catch (e) {
      _error = 'Gagal memuat detail rute batch: $e';
      return null;
    } finally {
      _loadingBatchDetail = false;
      notifyListeners();
    }
  }

  /// Meminta backend mengelompokkan pesanan pending terdekat menjadi 1 batch baru.
  Future<BatchModel?> autoBatch({
    int maxStops = 5,
    double radiusKm = 3.0,
    String? name,
    double? collectorLat,
    double? collectorLng,
  }) async {
    _submitting = true;
    _error = null;
    notifyListeners();

    try {
      final body = <String, dynamic>{
        'max_stops': maxStops,
        'radius_km': radiusKm,
      };
      if (name != null && name.trim().isNotEmpty) {
        body['name'] = name.trim();
      }
      if (collectorLat != null && collectorLng != null) {
        body['collector_lat'] = collectorLat;
        body['collector_lng'] = collectorLng;
      }

      final res = await apiClient.post(
        'batches.php',
        queryParams: {'action': 'auto_batch'},
        body: body,
      );
      final data = res['data'] as Map<String, dynamic>;
      final batch = BatchModel.fromJson(data['batch'] as Map<String, dynamic>);
      _selectedBatch = batch;

      await Future.wait([fetchDashboard(), fetchBatches(), fetchPendingPool()]);
      return batch;
    } on ApiException catch (e) {
      _error = e.message;
      return null;
    } catch (e) {
      _error = 'Gagal membuat batch otomatis: $e';
      return null;
    } finally {
      _submitting = false;
      notifyListeners();
    }
  }

  /// Mengubah status batch dari 'open' menjadi 'on_progress' saat pengepul mulai berkeliling.
  Future<bool> startRoute(int batchId) async {
    _submitting = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.post(
        'batches.php',
        queryParams: {'action': 'start_route'},
        body: {'batch_id': batchId},
      );
      final data = res['data'] as Map<String, dynamic>;
      _selectedBatch = BatchModel.fromJson(data['batch'] as Map<String, dynamic>);
      await Future.wait([fetchDashboard(), fetchBatches()]);
      return true;
    } on ApiException catch (e) {
      _error = e.message;
      return false;
    } catch (e) {
      _error = 'Gagal memulai rute: $e';
      return false;
    } finally {
      _submitting = false;
      notifyListeners();
    }
  }

  /// Menyimpan berat aktual hasil timbang untuk 1 titik dan menandainya selesai.
  Future<Map<String, dynamic>?> completeStopPickup({
    required int batchId,
    required int bookingId,
    required double actualWeight,
    int? finalPrice,
    String? notes,
  }) async {
    _submitting = true;
    _error = null;
    notifyListeners();

    try {
      final body = <String, dynamic>{
        'booking_id': bookingId,
        'actual_weight': actualWeight,
      };
      if (finalPrice != null && finalPrice > 0) {
        body['final_price'] = finalPrice;
      }
      if (notes != null && notes.trim().isNotEmpty) {
        body['notes'] = notes.trim();
      }

      final res = await apiClient.post(
        'bookings.php',
        queryParams: {'action': 'complete_pickup'},
        body: body,
      );
      final data = res['data'] as Map<String, dynamic>;
      await Future.wait([fetchBatchDetail(batchId), fetchDashboard(), fetchBatches()]);
      return data;
    } on ApiException catch (e) {
      _error = e.message;
      return null;
    } catch (e) {
      _error = 'Gagal menyelesaikan titik jemputan: $e';
      return null;
    } finally {
      _submitting = false;
      notifyListeners();
    }
  }

  /// Menutup batch menjadi 'completed' setelah seluruh titik di dalamnya selesai dijemput.
  Future<bool> completeBatch(int batchId) async {
    _submitting = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.post(
        'batches.php',
        queryParams: {'action': 'complete_batch'},
        body: {'batch_id': batchId},
      );
      final data = res['data'] as Map<String, dynamic>;
      _selectedBatch = BatchModel.fromJson(data['batch'] as Map<String, dynamic>);
      await Future.wait([fetchDashboard(), fetchBatches()]);
      return true;
    } on ApiException catch (e) {
      _error = e.message;
      return false;
    } catch (e) {
      _error = 'Gagal menyelesaikan batch: $e';
      return false;
    } finally {
      _submitting = false;
      notifyListeners();
    }
  }

  void reset() {
    _stats = const {};
    _activeBatches = const [];
    _completedBatches = const [];
    _pendingPool = const [];
    _selectedBatch = null;
    _pendingPoolCount = 0;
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
