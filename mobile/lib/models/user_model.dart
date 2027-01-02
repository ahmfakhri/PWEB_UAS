/// Model data akun pengguna (Masyarakat / Pengepul) hasil respons JSON REST API.
class UserModel {
  final int id;
  final String name;
  final String email;
  final String phone;
  final String address;
  final String role;
  final String roleLabel;
  final bool isActive;
  final String createdAt;

  const UserModel({
    required this.id,
    required this.name,
    required this.email,
    required this.phone,
    required this.address,
    required this.role,
    required this.roleLabel,
    required this.isActive,
    required this.createdAt,
  });

  bool get isCustomer => role == 'customer';
  bool get isCollector => role == 'collector';

  factory UserModel.fromJson(Map<String, dynamic> json) {
    final rawActive = json['is_active'];
    final active = rawActive == true || rawActive == 1 || rawActive == '1';
    final role = (json['role'] ?? 'customer').toString();

    return UserModel(
      id: _toInt(json['id']),
      name: (json['name'] ?? '').toString(),
      email: (json['email'] ?? '').toString(),
      phone: (json['phone'] ?? '-').toString(),
      address: (json['address'] ?? '').toString(),
      role: role,
      roleLabel: (json['role_label'] ?? (role == 'collector' ? 'Pengepul' : 'Masyarakat')).toString(),
      isActive: active,
      createdAt: (json['created_at'] ?? '').toString(),
    );
  }

  // Helper aman karena MySQL/PHP kadang mengirim angka sebagai int maupun String
  static int _toInt(dynamic value) {
    if (value is int) return value;
    if (value is num) return value.toInt();
    return int.tryParse(value?.toString() ?? '') ?? 0;
  }
}
