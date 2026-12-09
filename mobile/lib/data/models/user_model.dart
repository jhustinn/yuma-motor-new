class UserModel {
  final int id;
  final String username;
  final String name;
  final String role;
  final String? email;
  final String? phone;
  final String? token;
  
  UserModel({
    required this.id,
    required this.username,
    required this.name,
    required this.role,
    this.email,
    this.phone,
    this.token,
  });
  
  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'] ?? 0,
      username: json['username'] ?? '',
      name: json['name'] ?? '',
      role: json['role'] ?? 'user',
      email: json['email'],
      phone: json['phone'],
      token: json['token'],
    );
  }
  
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'username': username,
      'name': name,
      'role': role,
      'email': email,
      'phone': phone,
      'token': token,
    };
  }
}
