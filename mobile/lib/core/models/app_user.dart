class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.phone,
    required this.email,
    required this.role,
    required this.status,
  });

  final int id;
  final String name;
  final String phone;
  final String? email;
  final String role;
  final String status;

  bool get isAdmin => role == 'admin';

  factory AppUser.fromJson(Map<String, dynamic> json) {
    return AppUser(
      id: (json['id'] as num).toInt(),
      name: (json['name'] ?? '').toString(),
      phone: (json['phone'] ?? '').toString(),
      email: json['email'] as String?,
      role: (json['role'] ?? 'user').toString(),
      status: (json['status'] ?? 'active').toString(),
    );
  }
}
