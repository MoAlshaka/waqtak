import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart' hide Category;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';
import 'models.dart';
import 'notifications.dart';
import 'push.dart';

/// One place that owns session, data and the offline cache. Screens listen to
/// this and never talk to the network themselves.
class AppState extends ChangeNotifier {
  AppState();

  static const _defaultBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://waqtak.wasmer.app',
  );

  final _secure = const FlutterSecureStorage();
  final _local = LocalReminders();
  late final ApiClient api = ApiClient(baseUrl: _defaultBaseUrl);
  late final PushService push = PushService(api);

  SharedPreferences? _prefs;

  AppUser? user;
  List<Category> categories = [];
  DayData? day;
  WeekData? week;
  List<Task> tasks = [];

  bool booting = true;
  bool loading = false;
  bool offline = false;
  String? error;
  String baseUrl = _defaultBaseUrl;

  bool get signedIn => user != null && api.token != null;
  String get locale => user?.locale ?? 'ar';
  bool get isArabic => locale == 'ar';

  Future<void> boot() async {
    _prefs = await SharedPreferences.getInstance();
    baseUrl = _prefs?.getString('base_url') ?? _defaultBaseUrl;
    api.baseUrl = baseUrl;

    final token = await _secure.read(key: 'token');
    final cachedUser = _prefs?.getString('user');

    if (token != null && cachedUser != null) {
      api.token = token;
      user = AppUser.fromJson(jsonDecode(cachedUser) as Map<String, dynamic>);
      _restoreCache();
      await _local.init(user!.timezone);
      unawaited(push.init());
    }

    booting = false;
    notifyListeners();

    if (signedIn) {
      await refreshAll();
    }
  }

  Future<void> setBaseUrl(String value) async {
    baseUrl = value.trim();
    api.baseUrl = baseUrl;
    await _prefs?.setString('base_url', baseUrl);
    notifyListeners();
  }

  Future<String?> login(String email, String password) async {
    loading = true;
    error = null;
    notifyListeners();

    try {
      final (user, token) = await api.login(email, password);
      await _storeSession(user, token);
      await refreshAll();
      return null;
    } on ApiException catch (e) {
      error = e.statusCode == 422 ? 'wrongCredentials' : e.message;
      return error;
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<String?> register(String name, String email, String password, String timezone) async {
    loading = true;
    error = null;
    notifyListeners();

    try {
      final (user, token) = await api.register(name, email, password, timezone);
      await _storeSession(user, token);
      await refreshAll();
      return null;
    } on ApiException catch (e) {
      error = e.message;
      return error;
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<void> logout() async {
    api.token = null;
    user = null;
    day = null;
    week = null;
    tasks = [];
    await _secure.delete(key: 'token');
    await _prefs?.remove('user');
    await _prefs?.remove('cache_day');
    await _prefs?.remove('cache_tasks');
    notifyListeners();
  }

  Future<void> _storeSession(AppUser appUser, String token) async {
    user = appUser;
    api.token = token;
    await _secure.write(key: 'token', value: token);
    await _prefs?.setString('user', jsonEncode(appUser.toJson()));
    await _local.init(appUser.timezone);
    await _local.requestPermissions();
    await push.init();
    await push.registerWithServer();
  }

  Future<void> refreshAll() async {
    if (!signedIn) return;
    loading = true;
    notifyListeners();

    try {
      categories = await api.categories();
      day = await api.day(todayDate());
      week = await api.week(startOfWeek(todayDate()));
      tasks = await api.tasks();
      offline = false;
      error = null;
      _saveCache();
      await _resyncLocalReminders();
    } on ApiException catch (e) {
      offline = true;
      error = e.message;
      _restoreCache();
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<void> loadDay(String date) async {
    loading = true;
    notifyListeners();
    try {
      day = await api.day(date);
      offline = false;
      _saveCache();
    } on ApiException {
      offline = true;
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<void> loadWeek(String start) async {
    loading = true;
    notifyListeners();
    try {
      week = await api.week(start);
      offline = false;
    } on ApiException {
      offline = true;
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  Future<String?> saveBlock(Map<String, dynamic> body, {int? id, String scope = 'single'}) async {
    try {
      if (id == null) {
        await api.createBlock(body);
      } else {
        await api.updateBlock(id, {...body, 'scope': scope});
      }
      await _afterWrite();
      return null;
    } on ApiException catch (e) {
      return e.message;
    }
  }

  Future<String?> deleteBlock(int id, {String scope = 'single'}) async {
    try {
      await api.deleteBlock(id, scope: scope);
      await _afterWrite();
      return null;
    } on ApiException catch (e) {
      return e.message;
    }
  }

  Future<String?> saveTask(Map<String, dynamic> body, {int? id, String scope = 'single'}) async {
    try {
      if (id == null) {
        await api.createTask(body);
      } else {
        await api.updateTask(id, {...body, 'scope': scope});
      }
      await _afterWrite();
      return null;
    } on ApiException catch (e) {
      return e.message;
    }
  }

  Future<String?> toggleTask(Task task, {String? note}) async {
    try {
      if (task.done) {
        await api.reopenTask(task.id);
      } else {
        await api.completeTask(task.id, note: note);
      }
      await _afterWrite();
      return null;
    } on ApiException catch (e) {
      return e.message;
    }
  }

  Future<String?> deleteTask(int id, {String scope = 'single'}) async {
    try {
      await api.deleteTask(id, scope: scope);
      await _afterWrite();
      return null;
    } on ApiException catch (e) {
      return e.message;
    }
  }

  Future<String?> updateProfile({String? name, String? timezone, String? locale}) async {
    try {
      final updated = await api.updateMe({
        if (name != null) 'name': name,
        if (timezone != null) 'timezone': timezone,
        if (locale != null) 'locale': locale,
      });
      user = updated;
      await _prefs?.setString('user', jsonEncode(updated.toJson()));
      if (timezone != null) await _local.setTimezone(timezone);
      await refreshAll();
      return null;
    } on ApiException catch (e) {
      return e.message;
    }
  }

  Future<void> _afterWrite() async {
    day = await api.day(day?.date ?? todayDate());
    week = await api.week(week?.start ?? startOfWeek(todayDate()));
    tasks = await api.tasks();
    offline = false;
    _saveCache();
    await _resyncLocalReminders();
    notifyListeners();
  }

  Future<void> _resyncLocalReminders() async {
    final today = todayDate();
    try {
      final blocks = await api.blocksRange(today, addDays(today, 3));
      final open = await api.tasks(from: today, to: addDays(today, 3));
      await _local.sync(blocks: blocks, tasks: open);
    } catch (_) {
      // Offline: keep whatever is already scheduled on the device.
    }
  }

  Future<void> enableNotifications() async {
    await _local.requestPermissions();
    await _resyncLocalReminders();
    notifyListeners();
  }

  void _saveCache() {
    if (day != null) _prefs?.setString('cache_day', jsonEncode(day!.toJson()));
    _prefs?.setString('cache_tasks', jsonEncode(tasks.map((e) => e.toJson()).toList()));
  }

  void _restoreCache() {
    final cachedDay = _prefs?.getString('cache_day');
    final cachedTasks = _prefs?.getString('cache_tasks');

    if (cachedDay != null && day == null) {
      try {
        day = DayData.fromJson(jsonDecode(cachedDay) as Map<String, dynamic>);
      } catch (_) {}
    }

    if (cachedTasks != null && tasks.isEmpty) {
      try {
        tasks = (jsonDecode(cachedTasks) as List)
            .map((e) => Task.fromJson(e as Map<String, dynamic>))
            .toList();
      } catch (_) {}
    }
  }

  // ---- date helpers (all local dates as yyyy-MM-dd) ----

  String todayDate() => formatDate(DateTime.now());

  static String formatDate(DateTime date) =>
      '${date.year.toString().padLeft(4, '0')}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';

  static String addDays(String date, int days) =>
      formatDate(DateTime.parse(date).add(Duration(days: days)));

  static String startOfWeek(String date) {
    final parsed = DateTime.parse(date);
    return formatDate(parsed.subtract(Duration(days: parsed.weekday % 7)));
  }
}
