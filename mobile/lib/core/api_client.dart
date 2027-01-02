// Klien HTTP REST API untuk komunikasi Flutter dengan backend PHP Native (api/*.php).
// Menyimpan Base URL server dan token Bearer di SharedPreferences agar tetap tersimpan
// meskipun aplikasi ditutup.
import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

/// Exception khusus untuk membawa pesan error berbahasa Indonesia dari server/jaringan.
class ApiException implements Exception {
  final String message;
  final int statusCode;

  ApiException(this.message, {this.statusCode = 0});

  @override
  String toString() => message;
}

class ApiClient {
  // Gunakan key v2 agar cache URL lama otomatis berpindah ke URL Serveo default
  static const String _prefBaseUrl = 'mulungin_api_base_url_v2';
  static const String _prefToken = 'mulungin_auth_token';

  // URL server REST API bawaan (tunnel Serveo yang terhubung ke VPS kampus)
  static String get defaultBaseUrl {
    return 'https://mulungin.serveousercontent.com/api';
  }

  // Pilihan preset cepat pada menu Pengaturan Server REST API
  static const List<Map<String, String>> presets = [
    {
      'label': 'Serveo Tunnel (Online)',
      'url': 'https://mulungin.serveousercontent.com/api',
    },
    {
      'label': 'PHP Server (Web / Windows / Desktop)',
      'url': 'http://localhost:8000/api',
    },
  ];

  String _baseUrl = defaultBaseUrl;
  String? _token;

  String get baseUrl => _baseUrl;
  String? get token => _token;

  /// Membaca Base URL dan token login yang tersimpan di penyimpanan lokal perangkat.
  Future<void> init() async {
    final prefs = await SharedPreferences.getInstance();
    final savedUrl = prefs.getString(_prefBaseUrl);
    if (savedUrl != null && savedUrl.trim().isNotEmpty) {
      _baseUrl = _normalizeUrl(savedUrl);
    }
    final savedToken = prefs.getString(_prefToken);
    if (savedToken != null && savedToken.trim().isNotEmpty) {
      _token = savedToken;
    }
  }

  String _normalizeUrl(String url) {
    var trimmed = url.trim();
    while (trimmed.endsWith('/')) {
      trimmed = trimmed.substring(0, trimmed.length - 1);
    }
    return trimmed;
  }

  Future<void> setBaseUrl(String url) async {
    _baseUrl = _normalizeUrl(url);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_prefBaseUrl, _baseUrl);
  }

  Future<void> setToken(String? token) async {
    _token = token;
    final prefs = await SharedPreferences.getInstance();
    if (token == null || token.isEmpty) {
      await prefs.remove(_prefToken);
    } else {
      await prefs.setString(_prefToken, token);
    }
  }

  /// Menyusun header JSON dan melampirkan token di Authorization serta X-Auth-Token
  /// agar kompatibel dengan server Apache maupun PHP built-in server.
  Map<String, String> _headers() {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json; charset=utf-8',
    };
    if (_token != null && _token!.isNotEmpty) {
      headers['Authorization'] = 'Bearer $_token';
      headers['X-Auth-Token'] = _token!;
    }
    return headers;
  }

  Uri _buildUri(String endpoint, [Map<String, String>? queryParams, String? overrideBaseUrl]) {
    final base = _normalizeUrl(overrideBaseUrl ?? _baseUrl);
    final path = endpoint.startsWith('/') ? endpoint : '/$endpoint';
    final uri = Uri.parse('$base$path');
    if (queryParams != null && queryParams.isNotEmpty) {
      final merged = Map<String, String>.from(uri.queryParameters)..addAll(queryParams);
      return uri.replace(queryParameters: merged);
    }
    return uri;
  }

  Future<Map<String, dynamic>> get(
    String endpoint, {
    Map<String, String>? queryParams,
  }) async {
    final uri = _buildUri(endpoint, queryParams);
    return _send(() => http.get(uri, headers: _headers()));
  }

  Future<Map<String, dynamic>> post(
    String endpoint, {
    Map<String, dynamic>? body,
    Map<String, String>? queryParams,
  }) async {
    final uri = _buildUri(endpoint, queryParams);
    return _send(
      () => http.post(
        uri,
        headers: _headers(),
        body: jsonEncode(body ?? <String, dynamic>{}),
      ),
    );
  }

  Future<Map<String, dynamic>> testConnection(String candidateBaseUrl) async {
    final uri = _buildUri('index.php', null, candidateBaseUrl);
    return _send(
      () => http.get(uri, headers: {'Accept': 'application/json'}),
      timeoutSeconds: 6,
    );
  }

  /// Menjalankan request HTTP dengan timeout, parsing JSON aman,
  /// dan menerjemahkan error koneksi ke pesan bahasa Indonesia yang mudah dipahami.
  Future<Map<String, dynamic>> _send(
    Future<http.Response> Function() request, {
    int timeoutSeconds = 12,
  }) async {
    try {
      final response = await request().timeout(Duration(seconds: timeoutSeconds));
      Map<String, dynamic> decoded;
      try {
        final raw = jsonDecode(utf8.decode(response.bodyBytes));
        if (raw is Map<String, dynamic>) {
          decoded = raw;
        } else {
          throw const FormatException('Root bukan JSON object');
        }
      } catch (_) {
        throw ApiException(
          'Respons server bukan JSON yang valid (HTTP ${response.statusCode}). Periksa alamat API di Pengaturan Server.',
          statusCode: response.statusCode,
        );
      }

      final success = decoded['success'] == true;
      final message = (decoded['message'] ?? 'Terjadi kesalahan pada server.').toString();

      if (response.statusCode >= 200 && response.statusCode < 300 && success) {
        return decoded;
      }

      throw ApiException(message, statusCode: response.statusCode);
    } on ApiException {
      rethrow;
    } on TimeoutException {
      throw ApiException(
        'Koneksi ke server API ($_baseUrl) timeout. Pastikan start_api.bat / Laragon aktif dan periksa Pengaturan Server API.',
      );
    } on SocketException {
      throw ApiException(
        'Tidak dapat terhubung ke server API ($_baseUrl). Pastikan start_api.bat / Laragon sudah berjalan atau ubah URL lewat Pengaturan Server API.',
      );
    } catch (e) {
      throw ApiException('Gagal terhubung ke server: $e');
    }
  }
}
