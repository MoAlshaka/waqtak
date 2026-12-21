import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:timezone/data/latest_all.dart' as tzdata;
import 'package:timezone/timezone.dart' as tz;

import 'models.dart';

/// Local notifications are the offline path: the app schedules the next 48 hours
/// itself with exact alarms, so a reminder still arrives when the server or the
/// network is down. The server covers everything beyond that window over FCM.
class LocalReminders {
  LocalReminders();

  final FlutterLocalNotificationsPlugin _plugin = FlutterLocalNotificationsPlugin();
  bool _ready = false;
  String _timezone = 'Africa/Cairo';

  static const _channelId = 'waqtak_reminders';
  static const _channelName = 'Waqtak reminders';
  static const _channelDescription = 'Block and task reminders';

  Future<void> init(String timezone) async {
    _timezone = timezone;
    tzdata.initializeTimeZones();

    try {
      tz.setLocalLocation(tz.getLocation(_timezone));
    } catch (_) {
      tz.setLocalLocation(tz.getLocation('Africa/Cairo'));
    }

    const settings = InitializationSettings(
      android: AndroidInitializationSettings('@mipmap/ic_launcher'),
    );

    await _plugin.initialize(settings: settings);
    _ready = true;
  }

  Future<bool> requestPermissions() async {
    final android = _plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
    if (android == null) return false;

    final granted = await android.requestNotificationsPermission() ?? false;
    // Exact alarms are a separate permission from Android 12 onwards.
    await android.requestExactAlarmsPermission();
    return granted;
  }

  Future<void> setTimezone(String timezone) async {
    _timezone = timezone;
    try {
      tz.setLocalLocation(tz.getLocation(timezone));
    } catch (_) {
      // Keep the previous zone rather than crash on a bad name.
    }
  }

  /// Cancel everything and re-plan the next 48 hours from fresh data. Simple,
  /// idempotent, and immune to drifting ids.
  Future<void> sync({required List<TimeBlock> blocks, required List<Task> tasks}) async {
    if (!_ready) return;

    await _plugin.cancelAll();

    final now = DateTime.now().toUtc();
    final horizon = now.add(const Duration(hours: 48));
    var id = 1000;

    for (final block in blocks) {
      // -1 = no reminder, 0 = exactly at the item's own time.
      if (block.reminderLeadMinutes < 0) continue;
      final fireAt = block.startsAt.subtract(Duration(minutes: block.reminderLeadMinutes));
      if (fireAt.isBefore(now) || fireAt.isAfter(horizon)) continue;

      await _schedule(
        id: id++,
        at: fireAt,
        title: block.title,
        body: '${block.startTime}–${block.endTime}',
        payload: jsonEncode({'kind': 'block', 'id': block.id}),
      );
    }

    for (final task in tasks) {
      if (task.done || task.reminderLeadMinutes < 0) continue;
      final fireAt = task.dueAt.subtract(Duration(minutes: task.reminderLeadMinutes));
      if (fireAt.isBefore(now) || fireAt.isAfter(horizon)) continue;

      await _schedule(
        id: id++,
        at: fireAt,
        title: task.title,
        body: task.dueTime,
        payload: jsonEncode({'kind': 'task', 'id': task.id}),
      );
    }
  }

  Future<void> _schedule({
    required int id,
    required DateTime at,
    required String title,
    required String body,
    required String payload,
  }) async {
    final local = tz.TZDateTime.from(at, tz.local);

    const details = NotificationDetails(
      android: AndroidNotificationDetails(
        _channelId,
        _channelName,
        channelDescription: _channelDescription,
        importance: Importance.high,
        priority: Priority.high,
        styleInformation: BigTextStyleInformation(''),
        enableVibration: true,
      ),
    );

    try {
      await _plugin.zonedSchedule(
        id: id,
        title: title,
        body: body,
        scheduledDate: local,
        notificationDetails: details,
        androidScheduleMode: AndroidScheduleMode.exactAllowWhileIdle,
        payload: payload,
      );
    } on Exception catch (error) {
      debugPrint('could not schedule reminder $id: $error');
    }
  }
}
