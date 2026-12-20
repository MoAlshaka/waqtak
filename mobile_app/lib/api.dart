import 'dart:convert';

import 'package:http/http.dart' as http;

import 'models.dart';

class ApiException implements Exception {
  ApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

/// Thin wrapper over the Laravel API. Everything is JSON, the token is a Sanctum
/// bearer token, and every failure becomes an ApiException with a readable
/// message so the UI can say something useful instead of an empty screen.
class ApiClient {
  ApiClient({required this.baseUrl, this.token});

  String baseUrl;
  String? token;

  static const _timeout = Duration(seconds: 20);

  Uri _uri(String path, [Map<String, String>? query]) {
    final normalized = baseUrl.endsWith('/') ? baseUrl.substring(0, baseUrl.length - 1) : baseUrl;
    return Uri.parse('$normalized/api/v1$path').replace(queryParameters: query);
  }

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Future<Map<String, dynamic>> _send(
    String method,
    String path, {
    Map<String, dynamic>? body,
    Map<String, String>? query,
  }) async {
    late http.Response response;
    final uri = _uri(path, query);

    try {
      switch (method) {
        case 'GET':
          response = await http.get(uri, headers: _headers).timeout(_timeout);
        case 'POST':
          response = await http.post(uri, headers: _headers, body: jsonEncode(body ?? {})).timeout(_timeout);
        case 'PATCH':
          response = await http.patch(uri, headers: _headers, body: jsonEncode(body ?? {})).timeout(_timeout);
        case 'DELETE':
          response = await http.delete(uri, headers: _headers).timeout(_timeout);
        default:
          throw ApiException('Unsupported method $method');
      }
    } catch (error) {
      throw ApiException('network');
    }

    if (response.statusCode >= 200 && response.statusCode < 300) {
      if (response.body.isEmpty) return {};
      return jsonDecode(response.body) as Map<String, dynamic>;
    }

    String message = 'request failed';
    try {
      final decoded = jsonDecode(response.body) as Map<String, dynamic>;
      final errors = decoded['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        message = first is List && first.isNotEmpty ? first.first.toString() : first.toString();
      } else if (decoded['message'] != null) {
        message = decoded['message'].toString();
      }
    } catch (_) {
      message = 'request failed (${response.statusCode})';
    }

    throw ApiException(message, statusCode: response.statusCode);
  }

  Future<(AppUser, String)> login(String email, String password) async {
    final json = await _send('POST', '/auth/login', body: {
      'email': email,
      'password': password,
      'device_name': 'android',
    });
    return (AppUser.fromJson(json['user'] as Map<String, dynamic>), json['token'] as String);
  }

  Future<(AppUser, String)> register(String name, String email, String password, String timezone) async {
    final json = await _send('POST', '/auth/register', body: {
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': password,
      'timezone': timezone,
      'locale': 'ar',
      'device_name': 'android',
    });
    return (AppUser.fromJson(json['user'] as Map<String, dynamic>), json['token'] as String);
  }

  Future<AppUser> me() async {
    final json = await _send('GET', '/me');
    return AppUser.fromJson(json['user'] as Map<String, dynamic>);
  }

  Future<AppUser> updateMe(Map<String, dynamic> body) async {
    final json = await _send('PATCH', '/me', body: body);
    return AppUser.fromJson(json['user'] as Map<String, dynamic>);
  }

  Future<List<Category>> categories() async {
    final json = await _send('GET', '/categories');
    return ((json['categories'] ?? []) as List)
        .map((e) => Category.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Future<Category> createCategory(String name, String color) async {
    final json = await _send('POST', '/categories', body: {'name': name, 'color': color});
    return Category.fromJson(json['category'] as Map<String, dynamic>);
  }

  Future<DayData> day(String date) async {
    final json = await _send('GET', '/day', query: {'date': date});
    return DayData.fromJson(json);
  }

  Future<DayData> today() async {
    final json = await _send('GET', '/today');
    return DayData.fromJson(json);
  }

  Future<WeekData> week(String start) async {
    final json = await _send('GET', '/week', query: {'start': start});
    return WeekData.fromJson(json);
  }

  Future<List<TimeBlock>> blocksRange(String from, String to) async {
    final json = await _send('GET', '/blocks', query: {'from': from, 'to': to});
    return ((json['blocks'] ?? []) as List)
        .map((e) => TimeBlock.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Future<List<Task>> tasks({String status = 'open', String? from, String? to}) async {
    final json = await _send('GET', '/tasks', query: {
      'status': status,
      if (from != null) 'from': from,
      if (to != null) 'to': to,
      'limit': '200',
    });
    return ((json['tasks'] ?? []) as List)
        .map((e) => Task.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Future<TimeBlock> createBlock(Map<String, dynamic> body) async {
    final json = await _send('POST', '/blocks', body: body);
    return TimeBlock.fromJson(json['block'] as Map<String, dynamic>);
  }

  Future<TimeBlock> updateBlock(int id, Map<String, dynamic> body) async {
    final json = await _send('PATCH', '/blocks/$id', body: body);
    return TimeBlock.fromJson(json['block'] as Map<String, dynamic>);
  }

  Future<void> deleteBlock(int id, {String scope = 'single'}) =>
      _send('DELETE', '/blocks/$id', query: {'scope': scope});

  Future<Task> createTask(Map<String, dynamic> body) async {
    final json = await _send('POST', '/tasks', body: body);
    return Task.fromJson(json['task'] as Map<String, dynamic>);
  }

  Future<Task> updateTask(int id, Map<String, dynamic> body) async {
    final json = await _send('PATCH', '/tasks/$id', body: body);
    return Task.fromJson(json['task'] as Map<String, dynamic>);
  }

  Future<Task> completeTask(int id, {String? note}) async {
    final json = await _send('POST', '/tasks/$id/complete', body: {'note': note});
    return Task.fromJson(json['task'] as Map<String, dynamic>);
  }

  Future<Task> reopenTask(int id) async {
    final json = await _send('POST', '/tasks/$id/reopen');
    return Task.fromJson(json['task'] as Map<String, dynamic>);
  }

  Future<void> deleteTask(int id, {String scope = 'single'}) =>
      _send('DELETE', '/tasks/$id', query: {'scope': scope});

  Future<void> registerDevice(String fcmToken) async {
    await _send('POST', '/devices', body: {'token': fcmToken, 'platform': 'android'});
  }
}
