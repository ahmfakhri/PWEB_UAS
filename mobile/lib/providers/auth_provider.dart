// Provider autentikasi: mengelola sesi login/register, validasi token awal,
// pembaruan profil & password, serta penyimpanan URL Server REST API.
import 'package:flutter/foundation.dart';

import '../core/api_client.dart';
import '../models/user_model.dart';

class AuthProvider extends ChangeNotifier {
  final ApiClient apiClient;

  UserModel? _user;
  bool _initialized = false;
  bool _loading = false;
  String? _error;

  AuthProvider(this.apiClient);

  UserModel? get user => _user;
  bool get initialized => _initialized;
  bool get loading => _loading;
  String? get error => _error;
  bool get isAuthenticated => _user != null && apiClient.token != null;
  String get baseUrl => apiClient.baseUrl;

  /// Memuat pengaturan server & token tersimpan saat aplikasi dibuka, lalu memvalidasi ke /auth.php?action=me.
  Future<void> init() async {
    await apiClient.init();
    if (apiClient.token != null && apiClient.token!.isNotEmpty) {
      try {
        final res = await apiClient.get('auth.php', queryParams: {'action': 'me'});
        final data = res['data'] as Map<String, dynamic>?;
        final userJson = data?['user'] as Map<String, dynamic>?;
        if (userJson != null) {
          _user = UserModel.fromJson(userJson);
        }
      } catch (_) {
        await apiClient.setToken(null);
        _user = null;
      }
    }
    _initialized = true;
    notifyListeners();
  }

  Future<bool> login({required String email, required String password}) async {
    _loading = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.post(
        'auth.php',
        queryParams: {'action': 'login'},
        body: {'email': email.trim(), 'password': password},
      );
      final data = res['data'] as Map<String, dynamic>;
      final token = data['token'].toString();
      final userJson = data['user'] as Map<String, dynamic>;

      await apiClient.setToken(token);
      _user = UserModel.fromJson(userJson);
      _loading = false;
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      _error = e.message;
      _loading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = 'Gagal masuk: $e';
      _loading = false;
      notifyListeners();
      return false;
    }
  }

  Future<bool> register({
    required String name,
    required String email,
    required String phone,
    required String address,
    required String password,
    required String role,
  }) async {
    _loading = true;
    _error = null;
    notifyListeners();

    try {
      final res = await apiClient.post(
        'auth.php',
        queryParams: {'action': 'register'},
        body: {
          'name': name.trim(),
          'email': email.trim(),
          'phone': phone.trim(),
          'address': address.trim(),
          'password': password,
          'role': role,
        },
      );
      final data = res['data'] as Map<String, dynamic>;
      final token = data['token'].toString();
      final userJson = data['user'] as Map<String, dynamic>;

      await apiClient.setToken(token);
      _user = UserModel.fromJson(userJson);
      _loading = false;
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      _error = e.message;
      _loading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = 'Gagal mendaftar: $e';
      _loading = false;
      notifyListeners();
      return false;
    }
  }

  Future<Map<String, dynamic>?> fetchProfileStats() async {
    try {
      final res = await apiClient.get('profile.php');
      final data = res['data'] as Map<String, dynamic>?;
      final userJson = data?['user'] as Map<String, dynamic>?;
      if (userJson != null) {
        _user = UserModel.fromJson(userJson);
        notifyListeners();
      }
      return data?['stats'] as Map<String, dynamic>?;
    } catch (_) {
      return null;
    }
  }

  Future<bool> updateProfile({
    required String name,
    required String phone,
    required String address,
    String? currentPassword,
    String? newPassword,
  }) async {
    _loading = true;
    _error = null;
    notifyListeners();

    try {
      final body = <String, dynamic>{
        'name': name.trim(),
        'phone': phone.trim(),
        'address': address.trim(),
      };
      if (newPassword != null && newPassword.isNotEmpty) {
        body['current_password'] = currentPassword ?? '';
        body['new_password'] = newPassword;
      }

      final res = await apiClient.post('profile.php', body: body);
      final data = res['data'] as Map<String, dynamic>;
      final userJson = data['user'] as Map<String, dynamic>;
      _user = UserModel.fromJson(userJson);
      _loading = false;
      notifyListeners();
      return true;
    } on ApiException catch (e) {
      _error = e.message;
      _loading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = 'Gagal memperbarui profil: $e';
      _loading = false;
      notifyListeners();
      return false;
    }
  }

  Future<void> setBaseUrl(String url) async {
    await apiClient.setBaseUrl(url);
    notifyListeners();
  }

  Future<String> testServerUrl(String url) async {
    final res = await apiClient.testConnection(url);
    return (res['message'] ?? 'Koneksi berhasil!').toString();
  }

  /// Menghapus token lokal dan mengembalikan pengguna ke halaman login.
  Future<void> logout() async {
    await apiClient.setToken(null);
    _user = null;
    _error = null;
    notifyListeners();
  }

  void clearError() {
    _error = null;
    notifyListeners();
  }
}
